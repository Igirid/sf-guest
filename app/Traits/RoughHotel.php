<?php

namespace App\Traits;

use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\HotelResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

trait RoughHotel
{

    public function geo2($request)
    {
        $body = [
            "checkin" => $request->checkInDate ?? "2025-04-25",
            "checkout" => $request->checkOutDate ?? "2025-04-26",
            "residency" => $request->residency ?? "ng",
            "language" => "en",
            "guests" => $request->guests ?? [
                [

                    "adults" => 2,
                    "children" => []
                ]
            ],
            // "ids" => $request->ids ?? ["test_hotel_do_not_book"],
            // "hid" => $request->hid ?? [6291619],
            "longitude" => $request->longitude ?? 13.38886,
            "latitude" => $request->latitude ?? 52.517036,
            "radius" => 5000, //$request->radius ?? 150,
            "currency" => $request->currency ?? "USD"
        ];
        $response = $this->post(config('egt.b2b.geo_url'), $body);
        // $response['data']['hotels'] = collect($response['data']['hotels'] ?? [])
        //     ->map(function ($hotel) use ($request) {
        //         $hotel['hotel'] = $this->fetchHotel($request, $hotel['id']);
        //         return $hotel;
        //     })
        //     ->toArray();
        //
        return $response;
    }
    public function geo3($request)
    {
        $body = [
            "checkin" => $request->checkInDate ?? "2025-04-25",
            "checkout" => $request->checkOutDate ?? "2025-04-26",
            "residency" => $request->residency ?? "ng",
            "language" => "en",
            "guests" => $request->guests ?? [
                [

                    "adults" => 2,
                    "children" => []
                ]
            ],
            // "ids" => $request->ids ?? ["test_hotel_do_not_book"],
            // "hid" => $request->hid ?? [6291619],
            "longitude" => $request->longitude ?? 13.38886,
            "latitude" => $request->latitude ?? 52.517036,
            "radius" => $request->radius ?? 150,
            // "residency" => $request->currency ?? "EUR"
        ];
        $response = $this->post(config('egt.b2b.geo_url'), $body);
        $hotels = [];

        foreach ($response['data']['hotels'] as $key => $hotel) {
            // $info = Hotel::where(['id' => $hotel['id']/*,'hid' => $hotel['hid']*/])->firstOr(
            //     fn() => ($this->post(config('egt.b2b.info_url'), [
            //         "hid" => $hotel["hid"],
            //         "language" => "en"
            //     ]))["data"]
            // );

            $info = Hotel::where('id', $hotel['id'])->first();

            if (!$info) {
                $response = $this->post(config('egt.b2b.info_url'), [
                    "hid" => $hotel["hid"],
                    "language" => "en"
                ]);

                $info = $response['data'];
                // $hotel =  HotelResource::makeProperty($hotel);
                // array_push($hotels, $hotel);
            }
            $hotel['hotel'] =  $info;
            $hotels[] = $hotel;
        }
        $response['data']['hotels'] = $hotels;
        return $response;
    }
    public function searchHotels3(Request $request)
    {
        $perPage = (int) $request->query('perPage', 5);
        $bucketsCount = 5; // number of dynamic buckets to split data by

        $lastScore = $request->input('lastScore'); // float|null
        $lastId = $request->input('lastId');       // string|null

        $lat = $request->input('lat');
        $lng = $request->input('lng');

        // Base filter: only region.id != 0 hotels
        $baseMatch = ['region.id' => ['$ne' => 0]];

        // Prepare $text search safely, no quotes, split by words
        $searchString = null;
        if ($request->filled('hotel_name')) {
            $hotelName = trim($request->input('hotel_name'));
            $words = array_filter(preg_split('/\s+/', $hotelName));
            $searchString = implode(' ', $words);
        }

        // 1) Run $bucketAuto aggregation to get region.id buckets with roughly equal doc counts
        $buckets = [];
        Hotel::raw(function ($collection) use ($baseMatch, $bucketsCount, &$buckets) {
            $pipeline = [
                ['$match' => $baseMatch],
                [
                    '$bucketAuto' => [
                        'groupBy' => '$region.id',
                        'buckets' => $bucketsCount,
                        'output' => [
                            'minRegionId' => ['$min' => '$region.id'],
                            'maxRegionId' => ['$max' => '$region.id'],
                            'count' => ['$sum' => 1],
                        ],
                    ],
                ],
            ];

            $cursor = $collection->aggregate($pipeline, ['allowDiskUse' => true, 'maxTimeMS' => 20000]);
            foreach ($cursor as $bucket) {
                $buckets[] = $bucket;
            }
        });

        if (empty($buckets)) {
            return response()->json([
                'meta' => [
                    'per_page' => $perPage,
                    'has_more' => false,
                    'lastScore' => null,
                    'lastId' => null,
                ],
                'data' => [],
            ]);
        }

        $hotels = [];
        $start = microtime(true);

        // 2) Run parallel queries per bucket, then merge & paginate results

        Hotel::raw(function ($collection) use (
            $lat,
            $lng,
            $searchString,
            $lastScore,
            $lastId,
            $perPage,
            $buckets,
            &$hotels
        ) {
            $allResults = [];

            foreach ($buckets as $bucket) {
                $minId = $bucket->minRegionId;
                $maxId = $bucket->maxRegionId;

                $match = [
                    'region.id' => ['$gte' => $minId, '$lte' => $maxId]
                ];

                if ($searchString) {
                    $match['$text'] = [
                        '$search' => $searchString,
                        '$caseSensitive' => false,
                        '$diacriticSensitive' => false,
                    ];
                }

                // Pagination cursor when text search applied
                if (isset($match['$text']) && $lastScore !== null && $lastId !== null) {
                    $match['$or'] = [
                        ['score' => ['$lt' => (float) $lastScore]],
                        [
                            'score' => (float) $lastScore,
                            '_id' => ['$gt' => new \MongoDB\BSON\ObjectId($lastId)],
                        ],
                    ];
                }

                $pipeline = [];

                if ($lat !== null && $lng !== null) {
                    $pipeline[] = [
                        '$geoNear' => [
                            'near' => [
                                'type' => 'Point',
                                'coordinates' => [(float)$lng, (float)$lat],
                            ],
                            'distanceField' => 'distance',
                            'maxDistance' => 50000,
                            'spherical' => true,
                        ],
                    ];
                }

                // Add $match stage after geoNear (or as first stage if no geoNear)
                $pipeline[] = ['$match' => $match];

                if (isset($match['$text'])) {
                    $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'textScore']]];
                    $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];
                } else if ($lat !== null && $lng !== null) {
                    $pipeline[] = ['$sort' => ['distance' => 1, '_id' => 1]];
                } else {
                    $pipeline[] = ['$sort' => ['_id' => 1]];
                }

                $pipeline[] = ['$limit' => $perPage];

                $cursor = $collection->aggregate($pipeline, [
                    'allowDiskUse' => true,
                    'maxTimeMS' => 20000,
                ]);

                foreach ($cursor as $hotel) {
                    $allResults[] = $hotel;
                }
            }

            // Sort combined results by score desc (if text), else by distance or _id asc
            usort($allResults, function ($a, $b) {
                $aScore = $a['score'] ?? null;
                $bScore = $b['score'] ?? null;

                if ($aScore !== null && $bScore !== null) {
                    if ($aScore === $bScore) {
                        // tie-break by _id ascending
                        return strcmp((string)$a['_id'], (string)$b['_id']);
                    }
                    return ($aScore > $bScore) ? -1 : 1;
                }

                // If no scores, try distance
                $aDist = $a['distance'] ?? null;
                $bDist = $b['distance'] ?? null;
                if ($aDist !== null && $bDist !== null) {
                    if ($aDist === $bDist) {
                        return strcmp((string)$a['_id'], (string)$b['_id']);
                    }
                    return ($aDist < $bDist) ? -1 : 1;
                }

                // Otherwise sort by _id ascending
                return strcmp((string)$a['_id'], (string)$b['_id']);
            });

            // Paginate combined results by perPage
            $hotels = array_slice($allResults, 0, $perPage);
        });

        $duration = microtime(true) - $start;
        Log::debug('Sharded chunk query took ' . round($duration, 3) . ' seconds');

        $last = end($hotels);
        $nextLastScore = $last['score'] ?? null;
        $nextLastId = $last['_id'] ?? null;

        return response()->json([
            'meta' => [
                'per_page' => $perPage,
                'has_more' => count($hotels) === $perPage,
                'lastScore' => $nextLastScore,
                'lastId' => $nextLastId ? (string)$nextLastId : null,
            ],
            'data' => array_map(function ($h) {
                return HotelResource::makePropertyFromSummary($h);
            }, $hotels),
        ]);
    }


    public function searchHotels6(Request $request)
    {
        $perPage = (int) 2; //|| $request->query('perPage', 5);

        $lastScore = $request->input('lastScore'); // float
        $lastId = $request->input('lastId');       // string

        $lat = $request->input('lat');
        $lng = $request->input('lng');

        $hotels = [];
        $start = microtime(true);

        Hotel::raw(function ($collection) use (
            $request,
            $lat,
            $lng,
            $perPage,
            $lastScore,
            $lastId,
            &$hotels
        ) {
            $pipeline = [];

            // === Atlas $search ===
            $searchStage = [
                '$search' => [
                    'index' => 'name_atlas_index', // Replace with your Atlas Search index name
                    'compound' => [
                        'must' => []
                    ]
                ]
            ];

            // Add search terms
            $textSearchTerms = [];
            if ($request->filled('hotel_name')) {
                $textSearchTerms[] = $request->input('hotel_name');
            }
            if ($request->filled('region_name')) {
                $textSearchTerms[] = $request->input('region_name');
            }

            if (!empty($textSearchTerms)) {
                $searchStage['$search']['compound']['must'][] = [
                    'text' => [
                        'query' => implode(' ', $textSearchTerms),
                        'path' => ['name', 'region.name']
                    ]
                ];
            }

            // Add geo search if lat/lng provided
            if ($lat && $lng) {
                $searchStage['$search']['compound']['must'][] = [
                    'geoWithin' => [
                        'circle' => [
                            'center' => ['type' => 'Point', 'coordinates' => [(float)$lng, (float)$lat]],
                            'radius' => 50000 // in meters
                        ],
                        'path' => 'location'
                    ]
                ];
            }

            $pipeline[] = $searchStage;

            // Pagination using score and _id
            if ($lastScore !== null && $lastId !== null) {
                $pipeline[] = [
                    '$match' => [
                        '$or' => [
                            ['score' => ['$lt' => (float)$lastScore]],
                            [
                                'score' => (float)$lastScore,
                                '_id' => ['$gt' => new \MongoDB\BSON\ObjectId($lastId)]
                            ]
                        ]
                    ]
                ];
            }

            // Add fields
            $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'searchScore']]];

            // Sort
            $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];

            // Limit
            $pipeline[] = ['$limit' => $perPage];

            // Execute aggregation
            $cursor = $collection->aggregate($pipeline, [
                'allowDiskUse' => true,
                'maxTimeMS' => 25000,
            ]);

            foreach ($cursor as $hotel) {
                $hotels[] = HotelResource::makePropertyFromSummary($hotel);
            }
        });

        $duration = microtime(true) - $start;
        Log::debug('Atlas search query took ' . round($duration, 3) . ' seconds');

        $last = end($hotels);
        $nextLastScore = $last['score'] ?? null;
        $nextLastId = $last['_id'] ?? null;

        return response()->json([
            'meta' => [
                'per_page'  => $perPage,
                'has_more'  => count($hotels) === $perPage,
                'lastScore' => $nextLastScore,
                'lastId'    => $nextLastId ? (string)$nextLastId : null,
            ],
            'data' => $hotels,
        ]);
    }

    public function searchHotels5(Request $request)
    {
        $perPage = (int) $request->query('perPage', 5);

        $lastScore = $request->input('lastScore'); // float
        $lastId = $request->input('lastId');       // string

        $lat = $request->input('lat');
        $lng = $request->input('lng');

        $match = ['region.id' => ['$ne' => 0]];

        // Prepare $text search
        $textSearchTerms = [];
        if ($request->filled('hotel_name')) {
            $textSearchTerms[] = '"' . $request->input('hotel_name') . '"';
        }
        if ($request->filled('region_name')) {
            $textSearchTerms[] = '"' . $request->input('region_name') . '"';
        }
        if (!empty($textSearchTerms)) {
            $match['$text'] = [
                '$search' => implode(' ', $textSearchTerms),
                '$caseSensitive' => false,
                '$diacriticSensitive' => false,
            ];
        }

        // Pagination by lastScore & lastId
        if ($lastScore !== null && $lastId !== null) {
            $match['$or'] = [
                ['score' => ['$lt' => (float) $lastScore]],
                [
                    'score' => (float) $lastScore,
                    '_id' => ['$gt' => new \MongoDB\BSON\ObjectId($lastId)],
                ],
            ];
        }

        $hotels = [];
        $start = microtime(true);

        Hotel::raw(function ($collection) use ($lat, $lng, $match, $perPage, &$hotels) {
            $pipeline = [];

            if ($lat && $lng) {
                // Add $geoNear stage as the FIRST stage
                $geoNearStage = [
                    '$geoNear' => [
                        'near' => [
                            'type' => 'Point',
                            'coordinates' => [(float) $lng, (float) $lat],
                        ],
                        'distanceField' => 'distance',
                        'maxDistance' => 50000,
                        'spherical' => true,
                    ],
                ];
                $pipeline[] = $geoNearStage;
            }

            // Add $match (for region.id, $text search, and lastScore/lastId)
            if (!empty($match)) {
                // Remove 'location' from $match if $geoNear is already applied
                unset($match['location']);
                $pipeline[] = ['$match' => $match];
            }

            // If text search was applied, add textScore
            if (!empty($textSearchTerms)) {
                $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'textScore']]];
                $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];
            } else if ($lat && $lng) {
                $pipeline[] = ['$sort' => ['distance' => 1, '_id' => 1]];
            } else {
                $pipeline[] = ['$sort' => ['_id' => 1]];
            }

            $pipeline[] = ['$limit' => $perPage];

            $cursor = $collection->aggregate($pipeline, [
                'allowDiskUse' => true,
                'maxTimeMS' => 25000,
            ]);

            foreach ($cursor as $hotel) {
                $hotels[] = HotelResource::makePropertyFromSummary($hotel);
            }
        });

        $duration = microtime(true) - $start;
        Log::debug('Chunk query took ' . round($duration, 3) . ' seconds');

        $last = end($hotels);
        $nextLastScore = $last['score'] ?? null;
        $nextLastId = $last['_id'] ?? null;

        return response()->json([
            'meta' => [
                'per_page'  => $perPage,
                'has_more'  => count($hotels) === $perPage,
                'lastScore' => $nextLastScore,
                'lastId'    => $nextLastId ? (string)$nextLastId : null,
            ],
            'data' => $hotels,
        ]);
    }




    public function searchHotels4(Request $request)
    {
        $perPage = (int) $request->query('perPage', 10);
        $session = session();

        $filters = [
            'region_id'   => $request->input('region_id'),
            'region_name' => $request->input('region_name'),
            'hotel_id'    => $request->input('hotel_id'),
            'hotel_name'  => $request->input('hotel_name'),
            'hid'         => $request->input('hid'),
            'lat'         => $request->input('lat'),
            'lng'         => $request->input('lng'),
        ];

        $filterKey = md5(json_encode($filters));
        $offsetKey = "hotels_search_offset_{$filterKey}";
        $totalKey  = "hotels_search_total_{$filterKey}";

        $offset = $session->get($offsetKey, 0);

        $match = ['region.id' => ['$ne' => 0]];

        // Filter by region_id
        if ($request->filled('region_id')) {
            $match['region.id'] = (int) $request->input('region_id');
        }

        // Filter by hotel_id
        if ($request->filled('hotel_id')) {
            $match['id'] = $request->input('hotel_id');
        }

        // Filter by hid
        if ($request->filled('hid')) {
            $match['hid'] = (int) $request->input('hid');
        }

        // Geo-filtering
        if ($request->filled('lat') && $request->filled('lng')) {
            $match['location'] = [
                '$near' => [
                    '$geometry' => [
                        'type' => 'Point',
                        'coordinates' => [
                            (float) $request->input('lng'),
                            (float) $request->input('lat'),
                        ],
                    ],
                    '$maxDistance' => 50000,
                ],
            ];
        }

        // Combine hotel_name and region_name into a $text search
        $textSearchTerms = [];
        if ($request->filled('hotel_name')) {
            $textSearchTerms[] = $request->input('hotel_name');
        }
        if ($request->filled('region_name')) {
            $textSearchTerms[] = $request->input('region_name');
        }

        if (!empty($textSearchTerms)) {
            $match['$text'] = [
                '$search' => implode(' ', $textSearchTerms),
                '$caseSensitive' => false,
                '$diacriticSensitive' => false,
            ];
        }

        Log::debug('MongoDB match:', $match);

        // Get total count (same filters)
        $total = $session->get($totalKey);
        if ($total === null) {
            $total = Hotel::raw(function ($collection) use ($match) {
                return $collection->countDocuments($match);
            });
            $session->put($totalKey, $total);
        }

        $hotels = [];
        $start = microtime(true);

        Hotel::raw(function ($collection) use ($match, $offset, $perPage, &$hotels) {
            $pipeline = [
                ['$match' => $match],
                ['$addFields' => ['score' => ['$meta' => 'textScore']]],
                ['$sort' => ['score' => -1, '_id' => 1]],
                ['$skip' => $offset],
                ['$limit' => $perPage],
            ];

            $cursor = $collection->aggregate($pipeline, [
                'allowDiskUse' => true,
                'maxTimeMS' => 3000,
            ]);

            foreach ($cursor as $hotel) {
                $hotels[] = HotelResource::makePropertyFromSummary($hotel);
            }
        });

        $duration = microtime(true) - $start;
        Log::debug('Chunk query took ' . round($duration, 3) . ' seconds');

        // Update offset
        $newOffset = $offset + count($hotels);

        if ($newOffset >= $total) {
            $session->forget($offsetKey);
            $session->forget($totalKey);
        } else {
            $session->put($offsetKey, $newOffset);
        }

        return response()->json([
            'meta' => [
                'current_offset' => $offset,
                'per_page'       => $perPage,
                'total'          => $total,
                'has_more'       => $newOffset < $total,
            ],
            'data' => $hotels,
        ]);
    }


    public function searchHotels2(Request $request)
    {
        $perPage = (int) $request->query('perPage', 10);
        $page = max((int) $request->query('page', 1), 1);

        $regionId = $request->input('region_id', '');
        $regionName = $request->input('region_name', '');
        $hotelId = $request->input('hotel_id', '');
        $hotelName = $request->input('hotel_name', '');
        $hid = $request->input('hid', '');
        $lat = $request->input('lat', '');
        $lng = $request->input('lng', '');

        // Cache key based on all search params + pagination
        $cacheKey = 'hotels:search:' . md5(json_encode([
            'regionId' => $regionId,
            'regionName' => $regionName,
            'hotelId' => $hotelId,
            'hotelName' => $hotelName,
            'hid' => $hid,
            'lat' => $lat,
            'lng' => $lng,
            'page' => $page,
            'perPage' => $perPage,
        ]));

        // Try to get cached gzipped response (string)
        $cachedGzip = Cache::tags(['hotels_search'])->get($cacheKey);

        if ($cachedGzip) {
            // Stream cached gzipped response directly
            return response()->stream(function () use ($cachedGzip) {
                echo $cachedGzip;
            }, 200, [
                'Content-Type' => 'application/json',
                'Content-Encoding' => 'gzip',
            ]);
        }

        // Build Mongo match query
        $match = ['region.id' => ['$ne' => 0]];
        if ($regionId) {
            $match['region.id'] = (int) $regionId;
        }
        if ($regionName) {
            $match['region.name'] = ['$regex' => $regionName, '$options' => 'i'];
        }
        if ($hotelId) {
            $match['id'] = $hotelId;
        }
        if ($hotelName) {
            $match['name'] = ['$regex' => $hotelName, '$options' => 'i'];
        }
        if ($hid) {
            $match['hid'] = (int) $hid;
        }
        if ($lat && $lng) {
            $match['location'] = [
                '$near' => [
                    '$geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float)$lng, (float)$lat],
                    ],
                    '$maxDistance' => 50000,
                ],
            ];
        }

        $skip = ($page - 1) * $perPage;

        // Count total matching documents
        $total = Hotel::raw(fn($collection) => $collection->countDocuments($match));
        $lastPage = (int) ceil($total / $perPage);

        // Collect hotels for this page
        $hotels = [];
        Hotel::raw(function ($collection) use ($match, $skip, $perPage, &$hotels) {
            $cursor = $collection->aggregate([
                ['$match' => $match],
                ['$skip' => $skip],
                ['$limit' => $perPage],
            ], ['allowDiskUse' => true]);

            foreach ($cursor as $hotel) {
                $hotels[] = HotelResource::makePropertyFromSummary($hotel);
            }
        });

        // Build full JSON string (uncompressed)
        $responseData = [
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
            'data' => $hotels,
        ];

        $jsonString = json_encode($responseData);

        // Gzip compress
        $gzipped = gzencode($jsonString);

        // Cache gzipped JSON string for 10 minutes (adjust TTL as needed)
        Cache::tags(['hotels_search'])->put($cacheKey, $gzipped, 600);

        // Stream gzipped response directly
        return response()->stream(function () use ($gzipped) {
            echo $gzipped;
        }, 200, [
            'Content-Type' => 'application/json',
            'Content-Encoding' => 'gzip',
        ]);
    }

    public function fetchHotelsOld(Request $request)
    {
        $perPage    = (int) $request->query('perPage', 10);
        $page       = max((int) $request->query('page', 1), 1);
        $skip       = ($page - 1) * $perPage;

        $regionId   = $request->input('region_id');
        $regionName = $request->input('region_name');
        $hotelId    = $request->input('hotel_id');
        $hotelName  = $request->input('hotel_name');
        $hid        = $request->input('hid');
        $lat        = $request->input('lat');
        $lng        = $request->input('lng');

        $match = ['region.id' => ['$ne' => 0]];

        if ($regionId) {
            $match['region.id'] = (int) $regionId;
        }

        if ($regionName) {
            $match['region.name'] = [
                '$regex' => $regionName,
                '$options' => 'i'
            ];
        }

        if ($hotelId) {
            $match['id'] = $hotelId;
        }

        if ($hotelName) {
            $match['name'] = [
                '$regex' => $hotelName,
                '$options' => 'i'
            ];
        }

        if ($hid) {
            $match['hid'] = (int) $hid;
        }

        if ($lat && $lng) {
            $match['location'] = [
                '$near' => [
                    '$geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $lng, (float) $lat],
                    ],
                    '$maxDistance' => 50000,
                ]
            ];
        }

        $total = Hotel::raw(fn($collection) => $collection->countDocuments($match));

        // Fetch paginated results
        $results = Hotel::raw(function ($collection) use ($match, $skip, $perPage) {
            return $collection->aggregate([
                ['$match' => $match],
                ['$skip' => $skip],
                ['$limit' => $perPage]
            ]);
        });

        $hotels = collect($results)->map(fn($hotel) => HotelResource::makeProperty($hotel));

        return [
            'data' => $hotels->values(),
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => ceil($total / $perPage),
            ]
        ];
    }
    public function fetchHotel2(Request $request, $id)
    {
        $perPage    = (int) $request->query('perPage', 10);
        $page       = max((int) $request->query('page', 1), 1);
        // $skip       = ($page - 1) * $perPage;

        $regionId   = $request->input('region_id');
        $regionName = $request->input('region_name');
        $hotelId    = $id;
        $hotelName  = $request->input('hotel_name');
        $hid        = $request->input('hid');
        $lat        = $request->input('lat');
        $lng        = $request->input('lng');

        $match = ['region.id' => ['$ne' => 0]];

        if ($regionId) {
            $match['region.id'] = (int) $regionId;
        }

        if ($regionName) {
            $match['region.name'] = [
                '$regex' => $regionName,
                '$options' => 'i'
            ];
        }

        if ($hotelId) {
            $match['id'] = $hotelId;
        }

        if ($hotelName) {
            $match['name'] = [
                '$regex' => $hotelName,
                '$options' => 'i'
            ];
        }

        if ($hid) {
            $match['hid'] = (int) $hid;
        }

        if ($lat && $lng) {
            $match['location'] = [
                '$near' => [
                    '$geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $lng, (float) $lat],
                    ],
                    '$maxDistance' => 50000,
                ]
            ];
        }
        // Fetch the hotel using a raw aggregation query
        $result = Hotel::raw(function ($collection) use ($match) {
            return $collection->aggregate([
                ['$match' => $match],
                ['$limit' => 1]
            ]);
        });

        $hotel = collect($result)->first();
        if (!$hotel) {
            return response()->json(['error' => 'Hotel not found'], 404);
        }
        return [
            'data' => HotelResource::makeProperty($hotel)
        ];
    }


    public function fetchRegions3(Request $request)
    {
        $perPage    = (int) $request->query('per_page', 20);
        $page       = max((int) $request->query('page', 1), 1);
        $regionId   = $request->query('region_id');
        $regionName = $request->query('region_name');

        $skip = ($page - 1) * $perPage;

        // Build Mongo filter
        $match = ['region.id' => ['$ne' => 0]];

        if (!is_null($regionId)) {
            $match['region.id'] = (int) $regionId;
        }

        if (!is_null($regionName)) {
            $match['region.name'] = [
                '$regex' => $regionName,
                '$options' => 'i' // case-insensitive partial match
            ];
        }

        // Count total distinct region.id values (expensive, so cache if needed)
        $total = Hotel::raw(function ($collection) use ($match) {
            $pipeline = [];

            if (!empty($match)) {
                $pipeline[] = ['$match' => $match];
            }

            $pipeline[] = [
                '$group' => [
                    '_id' => '$region.id'
                ]
            ];

            $pipeline[] = [
                '$count' => 'total'
            ];

            $res = $collection->aggregate($pipeline)->toArray();
            return $res[0]['total'] ?? 0;
        });

        // Fetch distinct regions
        $results = Hotel::raw(function ($collection) use ($match, $skip, $perPage) {
            $pipeline = [];

            if (!empty($match)) {
                $pipeline[] = ['$match' => $match];
            }

            $pipeline[] = [
                '$group' => [
                    '_id' => '$region.id',
                    'region' => ['$first' => '$region']
                ]
            ];

            $pipeline[] = ['$replaceRoot' => ['newRoot' => '$region']];
            $pipeline[] = ['$skip' => $skip];
            $pipeline[] = ['$limit' => $perPage];

            return $collection->aggregate($pipeline, ['allowDiskUse' => true]);
        });

        return [
            'data' => collect($results)->values(),
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => ceil($total / $perPage),
            ],
        ];
    }
    public function fetchRegions2(Request $request)
    {
        $perPage    = (int) $request->query('per_page', 20);
        $page       = max((int) $request->query('page', 1), 1);
        $regionId   = $request->query('region_id');
        $regionName = $request->query('region_name');

        $skip = ($page - 1) * $perPage;

        // Build Mongo filter
        $filter = ['region.id' => ['$ne' => 0]];

        if (!is_null($regionId)) {
            $filter['region.id'] = (int) $regionId;
        }

        if (!is_null($regionName)) {
            $filter['region.name'] = $regionName;
        }

        // Count total documents (optional for full pagination metadata)
        $total = Hotel::raw(fn($collection) => $collection->countDocuments($filter));

        // Use aggregation for paginated region extraction
        $results = Hotel::raw(function ($collection) use ($filter, $skip, $perPage) {
            return $collection->aggregate([
                ['$match' => $filter],
                ['$project' => ['region' => 1]],
                ['$skip' => $skip],
                ['$limit' => $perPage]
            ]);
        });

        return [
            'data' => collect($results)->pluck('region')->values(),
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => ceil($total / $perPage),
            ],
        ];
    }

    public function fetchHotels2(int $page = 1, int $perPage = 10)
    {
        $perPage = request('per_page', 50);
        $page = request('page', 1);

        // Build the query
        $query = Hotel::query();

        // Filters
        if ($regionId = request('region_id')) {
            $query->where('region.id', (int) $regionId);
        }
        if ($hotelId = request('hotel_id')) {
            $query->where('id', $hotelId);
        }
        if ($hotelName = request('hotel_name')) {
            $query->where('name', 'like', '%' . $hotelName . '%');
        }
        if ($hid = request('hid')) {
            $query->where('hid', (int) $hid);
        }

        // Distance filter
        if ($lat = request('lat') and $lng = request('lng')) {
            $query->whereRaw([
                'location' => [
                    '$near' => [
                        '$geometry' => [
                            'type' => 'Point',
                            'coordinates' => [(float) $lng, (float) $lat],
                        ],
                        '$maxDistance' => 50000, // optional
                    ]
                ]
            ]);
        }

        $pagedHotels = $query->simplePaginate(perPage: $perPage, page: $page);

        return $this->simplePageResults($pagedHotels, fn(Hotel $hotel) => HotelResource::makeProperty($hotel));
    }
}
