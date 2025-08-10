<?php

namespace App\Services;

ini_set('memory_limit', '5120M');
ini_set('max_execution_time', 150);

use Carbon\Carbon;
use App\Models\User;
use App\Models\Hotel;
use App\Traits\Pager;
use App\Traits\ETGAPI;
use App\Models\Booking;
use App\Models\Listing;
use App\Traits\FileUtils;
use App\Traits\RoughHotel;
use MongoDB\BSON\ObjectId;
use App\Models\HotelReview;
use Illuminate\Support\Str;
use App\Enums\ListingPrices;
use App\Models\HotelBooking;
use App\Models\HotelSummary;
use Illuminate\Http\Request;
use MongoDB\BSON\UTCDateTime;
use GuzzleHttp\Promise\Create;
use App\Enums\HotelBookingStatus;
use App\Models\BookingStatusEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Payment\PaymentProviderEnum;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Events\ConfirmedHotelBooking;
use App\Http\Resources\HotelResource;
use Illuminate\Support\Facades\Cache;
use App\Http\Resources\BookingResource;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Requests\CreatePaymentRequest;
use App\Http\Requests\Hotels\PrebookRequest;
use Illuminate\Auth\AuthenticationException;
use App\Http\Requests\InitiateBookingRequest;
use App\Http\Requests\Hotels\HotelPageRequest;
use App\Http\Requests\Hotels\StartBookingRequest;
use App\Notifications\BookingPendingNotification;
use App\Http\Requests\Hotels\BeforePrebookRequest;
use App\Http\Requests\Hotels\CreateBookingRequest;
use App\Http\Requests\Hotels\HotelFavouriteRequest;
use App\Notifications\BookingConfirmedNotification;


class HotelService
{
    use Pager, FileUtils, ETGAPI, RoughHotel;

    public const INSTANT_BOOKING = 'instant booking';
    public const SECURITY_DEPOSIT = 'security deposit';
    public const TOTAL_PRICE = 'total price';
    public const RENT = 'rent';
    public const FEE = 'fee';

    private const TRANSIENT_ERRORS = ['timeout', 'unknown'];
    private const FINAL_ERRORS = [
        '3ds',
        'block',
        'book_limit',
        'booking_finish_did_not_succeed',
        'charge',
        'decoding_json',
        'endpoint_exceeded_limit',
        'endpoint_not_active',
        'endpoint_not_found',
        'incorrect_credentials',
        'invalid_auth_header',
        'invalid_params',
        'lock',
        'no_auth_header',
        'not_allowed',
        'not_allowed_host',
        'order_not_found',
        'overdue_debt',
        'provider',
        'soldout',
        'unexpected_method'
    ];

    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly RefundService $refundService,
    ) {
        // config(['database.default' => 'mongodb']);
    }


    public function fetchHotels(Request $request)
    {
        $perPage = (int) $request->query('perPage', 10);
        $page    = max((int) $request->query('page', 1), 1);
        $skip    = ($page - 1) * $perPage;

        $regionId   = $request->input('region_id');
        $regionName = $request->input('region_name');
        $hotelId    = $request->input('hotel_id');
        $hotelName  = $request->input('hotel_name');
        $hid        = $request->input('hid');
        $lat        = $request->input('lat');
        $lng        = $request->input('lng');

        // Prepare $match stage for non-geo filters
        $match = ['region.id' => ['$ne' => 0]];

        if ($regionId) {
            $match['region.id'] = (int) $regionId;
        }

        // Use text search for hotel name and region name
        $textSearchTerms = [];
        if ($hotelName) {
            $textSearchTerms[] = '"' . $hotelName . '"';  // treat as phrase
        }
        if ($regionName) {
            $textSearchTerms[] = '"' . $regionName . '"';  // treat as phrase
        }
        if (!empty($textSearchTerms)) {
            $match['$text'] = ['$search' => implode(' ', $textSearchTerms)];
        }

        if ($hotelId) {
            $match['id'] = $hotelId;
        }

        if ($hid) {
            $match['hid'] = (int) $hid;
        }

        // Build aggregation pipeline
        $pipeline = [];

        if ($lat && $lng) {
            // $geoNear must be the FIRST stage
            $geoNearStage = [
                '$geoNear' => [
                    'near' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $lng, (float) $lat],
                    ],
                    'distanceField' => 'distance',
                    'maxDistance' => 50000,
                    'spherical' => true
                ]
            ];
            $pipeline[] = $geoNearStage;

            // Apply other filters after $geoNear
            if (!empty($match)) {
                // Remove the location key if set (since $geoNear already covers that)
                unset($match['location']);
                $pipeline[] = ['$match' => $match];
            }
        } else {
            // No geo search — apply regular match
            $pipeline[] = ['$match' => $match];
        }

        // Pagination
        $pipeline[] = ['$skip' => $skip];
        $pipeline[] = ['$limit' => $perPage];

        // Calculate total count separately
        $total = Hotel::raw(fn($collection) => $collection->countDocuments($match));
        $lastPage = ceil($total / $perPage);

        $response = response()->stream(function () use ($pipeline, $perPage, $page, $total, $lastPage) {
            $jsonHeader = '{' . '"meta":' . json_encode([
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => $lastPage,
            ]) . ',"data":[';

            $outputBuffer = $jsonHeader;
            $first = true;

            Hotel::raw(function ($collection) use ($pipeline, &$outputBuffer, &$first) {
                $cursor = $collection->aggregate($pipeline, ['allowDiskUse' => true]);

                foreach ($cursor as $hotel) {
                    $transformed = HotelResource::makePropertyFromDoc($hotel);

                    if (!$first) {
                        $outputBuffer .= ',';
                    }
                    $outputBuffer .= json_encode($transformed);
                    $first = false;
                }
            });

            $outputBuffer .= ']}';

            // Compress and output
            echo gzencode($outputBuffer);
        }, 200, [
            'Content-Type' => 'application/json',
            'Content-Encoding' => 'gzip'
        ]);

        return $response;
    }

    public function searchHotels(Request $request)
    {
        $perPage = (int) 2;

        $lastScore = $request->input('lastScore');
        $lastId = $request->input('lastId');

        $lat = $request->input('lat');
        $lng = $request->input('lng');

        $hotels = [];
        $lastRaw = null;
        $start = microtime(true);

        Hotel::raw(function ($collection) use (
            $request,
            $lat,
            $lng,
            $perPage,
            $lastScore,
            $lastId,
            &$hotels,
            &$lastRaw
        ) {
            $pipeline = [];

            // === Atlas $search stage ===
            $searchStage = [
                '$search' => [
                    'index' => 'name_lucene_autocoplete',
                    // 'index' => 'name_atlas_index',
                    'compound' => []
                ]
            ];

            // Autocomplete only on 'name'
            if ($request->filled('hotel_name')) {
                $query = $request->input('hotel_name');

                $searchStage['$search']['compound']['should'][] = [
                    'autocomplete' => [
                        'query' => $query,
                        'path' => 'name'
                    ]
                ];

                $searchStage['$search']['compound']['minimumShouldMatch'] = 1;
            }

            // Geo filter
            if ($lat && $lng) {
                $searchStage['$search']['compound']['must'][] = [
                    'geoWithin' => [
                        'circle' => [
                            'center' => ['type' => 'Point', 'coordinates' => [(float)$lng, (float)$lat]],
                            'radius' => 50000
                        ],
                        'path' => 'location'
                    ]
                ];
            }

            $pipeline[] = $searchStage;

            // Add search score (for pagination, not sorting)
            $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'searchScore']]];

            // Pagination logic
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

            // No sorting
            $pipeline[] = ['$limit' => $perPage];

            $cursor = $collection->aggregate($pipeline, [
                'allowDiskUse' => true,
                'maxTimeMS' => 90000,
            ]);

            foreach ($cursor as $doc) {
                $lastRaw = $doc;
                $hotels[] = HotelResource::makePropertyFromSummary($doc);
            }
        });

        $duration = microtime(true) - $start;
        Log::debug('Atlas search query took ' . round($duration, 3) . ' seconds');

        return response()->json([
            'meta' => [
                'per_page'  => $perPage,
                'has_more'  => count($hotels) === $perPage,
                'lastScore' => $lastRaw['score'] ?? null,
                'lastId'    => isset($lastRaw['_id']) ? (string)$lastRaw['_id'] : null,
            ],
            'data' => $hotels,
        ]);
    }
    public function fetchHotel2(Request $request, $id)
    {
        $perPage = (int) $request->query('perPage', 10);
        $page = max((int) $request->query('page', 1), 1);

        $regionId = $request->input('region_id');
        $regionName = $request->input('region_name');
        $hotelId = $id;
        $hotelName = $request->input('hotel_name');
        $hid = $request->input('hid');
        $lat = $request->input('lat');
        $lng = $request->input('lng');

        $match = ['region.id' => ['$ne' => 0]];

        if ($regionId) {
            $match['region.id'] = (int) $regionId;
        }

        // Use text index search for hotel name and region name
        $textSearchTerms = [];
        if ($hotelName) {
            $textSearchTerms[] = '"' . $hotelName . '"';  // phrase search
        }
        if ($regionName) {
            $textSearchTerms[] = '"' . $regionName . '"';  // phrase search
        }
        if (!empty($textSearchTerms)) {
            $match['$text'] = [
                '$search' => implode(' ', $textSearchTerms),
                '$caseSensitive' => false,
                '$diacriticSensitive' => false,
            ];
        }

        if ($hotelId) {
            $match['id'] = $hotelId;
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

        // Build aggregation pipeline
        $pipeline = [['$match' => $match]];

        // Only add text score if text search is present
        if (isset($match['$text'])) {
            $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'textScore']]];
            $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];
        }

        $pipeline[] = ['$limit' => 1];

        $result = Hotel::raw(function ($collection) use ($pipeline) {
            return $collection->aggregate($pipeline, [
                'allowDiskUse' => true,
                'maxTimeMS' => 25000,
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
    public function fetchHotel(Request $request, $id)
    {
        try {
            $perPage = (int) $request->query('perPage', 10);
            $page = max((int) $request->query('page', 1), 1);

            $regionId = $request->input('region_id');
            $regionName = $request->input('region_name');
            $hotelId = $id;
            $hotelName = $request->input('hotel_name');
            $hid = $request->input('hid');
            $lat = $request->input('lat');
            $lng = $request->input('lng');

            $match = ['region.id' => ['$ne' => 0]];

            if ($regionId) {
                $match['region.id'] = (int) $regionId;
            }

            // Use text index search for hotel name and region name
            $textSearchTerms = [];
            if ($hotelName) {
                $textSearchTerms[] = '"' . $hotelName . '"';  // phrase search
            }
            if ($regionName) {
                $textSearchTerms[] = '"' . $regionName . '"';  // phrase search
            }
            if (!empty($textSearchTerms)) {
                $match['$text'] = [
                    '$search' => implode(' ', $textSearchTerms),
                    '$caseSensitive' => false,
                    '$diacriticSensitive' => false,
                ];
            }

            if ($hotelId) {
                $match['id'] = $hotelId;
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

            // Build aggregation pipeline
            $pipeline = [['$match' => $match]];

            // Only add text score if text search is present
            if (isset($match['$text'])) {
                $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'textScore']]];
                $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];
            }

            $pipeline[] = ['$limit' => 1];

            $result = Hotel::raw(function ($collection) use ($pipeline) {
                return $collection->aggregate($pipeline, [
                    'allowDiskUse' => true,
                    'maxTimeMS' => 25000,
                ]);
            });

            $hotel = collect($result)->first();

            if (!$hotel) {
                throw new \Exception('Hotel not found in MongoDB');
            }

            return [
                'data' => HotelResource::makeProperty($hotel)
            ];
        } catch (\Exception $e) {
            // Log the error
            Log::warning('MongoDB hotel fetch failed, falling back to API', [
                'error' => $e->getMessage(),
                'hotel_id' => $id,
                'hid' => $hid
            ]);

            // Fallback to ETG API
            try {
                // $body = [
                //     'hid' => $hid ?? $id,  // Use hid if available, otherwise try with id
                //     'language' => 'en'
                // ];
                $body = [
                    'hid' => $hid,  // Use hid if available, otherwise try with id
                    // 'id' => $hotelId,  // Use hid if available, otherwise try with id
                    'language' => 'en'
                ];

                $response = $this->post(config('egt.b2b.info_url'), $body);

                if (isset($response['status']) && $response['status'] === 'ok' && !empty($response['data'])) {
                    return [
                        'data' => HotelResource::makeProperty($response['data'])
                    ];
                }

                // If API call succeeds but no data
                return response()->json(['error' => 'Hotel not found'], 404);
            } catch (\Exception $apiError) {
                // Log API error
                Log::error('ETG API hotel fetch failed', [
                    'error' => $apiError->getMessage(),
                    'hotel_id' => $id,
                    'hid' => $hid
                ]);

                // Return error response
                return response()->json(['data' => 'Failed to fetch hotel information'], 200);
                // return response()->json(['error' => 'Failed to fetch hotel information'], 500);
            }
        }
    }
    public function nearbyTopRated(Request $request)
    {
        $lat = (float) $request->get('lat');
        $lng = (float) $request->get('lng');
        $radius = (float) $request->get('radius', 5); // in kilometers

        if (!$lat || !$lng) {
            return response()->json(['error' => 'lat and lng are required'], 400);
        }

        $radiusInRadians = $radius / 6378.1; // Earth radius in km

        $hotels = Hotel::where('location', 'geoWithin', [
            '$centerSphere' => [[$lng, $lat], $radiusInRadians]
        ])
            ->orderBy('star_rating', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => $hotels,
            'meta' => [
                'radius_km' => $radius,
                'center' => ['lat' => $lat, 'lng' => $lng]
            ]
        ]);
    }

    public function fetchRegions(Request $request)
    {
        $perPage = (int) $request->query('per_page', 20);
        $page = max((int) $request->query('page', 1), 1);
        $regionId = $request->query('region_id');
        $regionName = $request->query('region_name');

        $skip = ($page - 1) * $perPage;

        // Build Mongo filter
        $match = ['region.id' => ['$ne' => 0]];

        if (!is_null($regionId)) {
            $match['region.id'] = (int) $regionId;
        }

        // Use text index search for region name
        if (!is_null($regionName)) {
            $match['$text'] = [
                '$search' => '"' . $regionName . '"', // phrase search
                '$caseSensitive' => false,
                '$diacriticSensitive' => false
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

            // Add text score for relevance ranking if text search was used
            if (isset($match['$text'])) {
                $pipeline[] = ['$addFields' => ['score' => ['$meta' => 'textScore']]];
                $pipeline[] = ['$sort' => ['score' => -1, '_id' => 1]];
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


    public function search($request)
    {
        $body = [
            "checkin" => $request->checkInDate ?? "2025-04-25",
            "checkout" => $request->checkOutDate ?? "2025-04-26",
            "residency" => $request->residency ?? "gb",
            "language" => "en",
            "guests" => $request->guests ?? [
                [

                    "adults" => 2,
                    "children" => []
                ]
            ],
            "ids" => $request->ids ?? ["test_hotel_do_not_book"],
            "hid" => $request->hid ?? [],
            "currency" => $request->currency ?? "EUR"
        ];
        return $response = $this->post(config('egt.b2b.search_url'), $body);
    }
    public function searchRegions($request)
    {
        $body = [
            "checkin" => $request->checkInDate ?? "2025-04-25",
            "checkout" => $request->checkOutDate ?? "2025-04-26",
            "residency" => $request->residency ?? "gb",
            "language" => "en",
            "guests" => $request->guests ?? [
                [

                    "adults" => 2,
                    "children" => []
                ]
            ],
            "region_id" => $request->region_id,
            // "hid" => $request->hid ?? [6291619],
            "currency" => $request->currency ?? "EUR"
        ];
        $response = $this->post(config('egt.b2b.search_region_url'), $body);

        // Enrich each hotel item in the response
        $response['data']['hotels'] = collect($response['data']['hotels'] ?? [])
            ->map(function ($hotel) use ($request) {
                $hotel['hotel'] = $this->fetchHotel($request, $hotel['id']);
                return $hotel;
            })
            ->toArray();

        return $response;
    }

    public function geo($request)
    {
        // Validate pagination parameters
        $perPage = max(1, min(100, (int) ($request->only ?? 10))); // Limit per_page between 1-100
        $page = max(1, (int) ($request->page ?? 1));
        
        $cacheKey = $this->buildGeoCacheKey($request);
        $ttl = now()->addMinutes(30); // expire in 30 mins

        return Cache::remember($cacheKey, $ttl, function () use ($request, $perPage, $page) {
            try {
                $body = [
                    "checkin"   => $request->checkInDate ?? "2025-04-25",
                    "checkout"  => $request->checkOutDate ?? "2025-04-26",
                    "residency" => $request->residency ?? "ng",
                    "language"  => "en",
                    "guests"    => $request->guests ?? [["adults" => 2, "children" => []]],
                    "longitude" => $request->longitude ?? 13.38886,
                    "latitude"  => $request->latitude ?? 52.517036,
                    "radius"    => $request->radius ?? 5000,
                    "currency"  => $request->currency ?? "USD"
                ];

                $response = $this->post(config('egt.b2b.geo_url'), $body);
                
                // Apply pagination to the cached results
                if (isset($response['data']['hotels']) && is_array($response['data']['hotels'])) {
                    $totalHotels = count($response['data']['hotels']);
                    $skip = ($page - 1) * $perPage;
                    
                    // Get hotels for current page
                    $paginatedHotels = array_slice($response['data']['hotels'], $skip, $perPage);
                    
                    // Update response with pagination info
                    $response['data']['hotels'] = $paginatedHotels;
                    $response['data']['total_hotels'] = $totalHotels;
                    $response['data']['pagination'] = $this->generatePaginationMetadata($totalHotels, $perPage, $page);
                }

                return $response;
            } catch (\Exception $e) {
                // Log error and return empty response with error info
                $this->log("Geo API error: " . $e->getMessage());
                return [
                    'data' => [
                        'hotels' => [],
                        'total_hotels' => 0,
                        'pagination' => $this->generatePaginationMetadata(0, $perPage, $page),
                        'error' => 'Failed to fetch hotels from external API'
                    ]
                ];
            }
        });
    }

    protected function buildGeoCacheKey($request): string
    {
        $hashInput = [
            'checkin' => $request->checkInDate,
            'checkout' => $request->checkOutDate,
            'residency' => $request->residency,
            'guests' => $request->guests,
            'lat' => $request->latitude,
            'lng' => $request->longitude,
            'currency' => $request->currency,
            'radius' => $request->radius,
            'per_page' => $request->only ?? 10, // Include per_page in cache key
        ];

        return 'Geo_' . md5(json_encode($hashInput));
    }

    /**
     * Generate pagination metadata for hotel results
     */
    protected function generatePaginationMetadata(int $total, int $perPage, int $currentPage): array
    {
        $lastPage = (int) ceil($total / $perPage);
        $skip = ($currentPage - 1) * $perPage;
        
        return [
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'total' => $total,
            'from' => $total > 0 ? $skip + 1 : 0,
            'to' => min($skip + $perPage, $total),
            'has_more' => $currentPage < $lastPage,
            'has_previous' => $currentPage > 1,
            'next_page' => $currentPage < $lastPage ? $currentPage + 1 : null,
            'prev_page' => $currentPage > 1 ? $currentPage - 1 : null,
        ];
    }

    /**
     * Clear geo cache for specific parameters
     */
    public function clearGeoCache($request): bool
    {
        $cacheKey = $this->buildGeoCacheKey($request);
        return Cache::forget($cacheKey);
    }

    /**
     * Clear all geo caches
     */
    public function clearAllGeoCache(): bool
    {
        return Cache::flush();
    }

    /**
     * Get paginated results from existing cache without making new API calls
     * Useful for pagination navigation when data is already cached
     */
    public function getPaginatedFromCache($request, int $page, int $perPage = null)
    {
        $perPage = $perPage ?? (int) ($request->only ?? 10);
        $page = max(1, $page);
        
        $cacheKey = $this->buildGeoCacheKey($request);
        $cachedData = Cache::get($cacheKey);
        
        if (!$cachedData || !isset($cachedData['data']['hotels'])) {
            return null; // No cached data available
        }
        
        $allHotels = $cachedData['data']['hotels'];
        $totalHotels = count($allHotels);
        $skip = ($page - 1) * $perPage;
        
        // Get hotels for requested page
        $paginatedHotels = array_slice($allHotels, $skip, $perPage);
        
        return [
            'data' => [
                'hotels' => $paginatedHotels,
                'total_hotels' => $totalHotels,
                'pagination' => $this->generatePaginationMetadata($totalHotels, $perPage, $page),
                'from_cache' => true
            ]
        ];
    }

    /**
     * Check cache status and remaining TTL for geo data
     */
    public function getGeoCacheStatus($request): array
    {
        $cacheKey = $this->buildGeoCacheKey($request);
        $cachedData = Cache::get($cacheKey);
        
        if (!$cachedData) {
            return [
                'exists' => false,
                'ttl' => 0,
                'hotels_count' => 0
            ];
        }
        
        // Get TTL from cache store (this is approximate)
        $ttl = Cache::getTimeToLive($cacheKey);
        
        return [
            'exists' => true,
            'ttl' => $ttl ?? 0,
            'hotels_count' => count($cachedData['data']['hotels'] ?? []),
            'cache_key' => $cacheKey
        ];
    }

    public function filterCachedHotelsByProximity(array $hotels, float $lat, float $lng, float $radiusInMeters = 5000): array
    {
        $filtered = collect($hotels)->filter(function ($hotel) use ($lat, $lng, $radiusInMeters) {
            if (!isset($hotel['latitude'], $hotel['longitude'])) {
                return false;
            }

            $distance = $this->haversineDistance($lat, $lng, $hotel['latitude'], $hotel['longitude']);
            return $distance <= $radiusInMeters;
        });

        return $filtered->values()->all();
    }

    protected function haversineDistance($lat1, $lng1, $lat2, $lng2): float
    {
        $earthRadius = 6371000; // meters
        $lat1 = deg2rad($lat1);
        $lng1 = deg2rad($lng1);
        $lat2 = deg2rad($lat2);
        $lng2 = deg2rad($lng2);

        $latDiff = $lat2 - $lat1;
        $lngDiff = $lng2 - $lng1;

        $a = sin($latDiff / 2) ** 2 + cos($lat1) * cos($lat2) * sin($lngDiff / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }


    public function hotelPage(HotelPageRequest $request)
    {
        $hotelId = $request->id;

        // Prepare the match filter
        $match = ['region.id' => ['$ne' => 0], 'id' => $hotelId];

        // Fetch hotel from MongoDB using raw aggregation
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

        // Build the payload for hotel page API
        $body = [
            "checkin" => $request->checkInDate ?? "2025-04-25",
            "checkout" => $request->checkOutDate ?? "2025-04-26",
            "residency" => $request->residency ?? "gb",
            "language" => "en",
            "guests" => $request->guests ?? [
                [
                    "adults" => 1,
                    "children" => []
                ]
            ],
            "id" => $hotel['id'],
            "currency" => $request->currency ?? "EUR"
        ];

        // Call external B2B API
        $response = $this->post(config('egt.b2b.hotel_page_url'), $body);

        // Attach local hotel data to response
        foreach ($response['data']['hotels'] as &$ho) {
            $ho['hotel'] = $hotel;
        }
        return $response;
    }

    public function prebook(PrebookRequest $request)
    {
        $body = [
            "hash" => $request->hash ?? "h-154bd176-8db0-5fbd-b169-1df3b43d1fc0",
        ];
        if ($request->has('priceIncreasePercent')) {
            # code...
            $body["price_increase_percent"] = $request->priceIncreasePercent;
        }

        return $this->post(config('egt.b2b.hotel_page_prebook_url'), $body);
    }

    public function partnerId(BeforePrebookRequest $request)
    {
        $user = $this->getOrCreateUser($request->all(), $this->getGuest());
        $serviceChargePercent = config('app.service_charge');
        $serviceCharge = $request->total_price * $serviceChargePercent;

        $booking = HotelBooking::create(
            [
                // 'id',
                'user_id' => $user->id,
                'hid' => $request->hid,
                'hotel_id' => $request->hotel_id,
                'check_in_date' => $request->checkInDate,
                'check_out_date' => $request->checkOutDate,
                'total_price' => $request->total_price,
                // 'total_price' => $request->total_price + $serviceCharge,
                //
                'daily_rate' => $request->daily_price,
                'discount' => 0,
                'service_charge' => $serviceCharge,
                'status' => HotelBookingStatus::PREBOOKED->value,
                'total_guests' => $request->total_guests,
                'book_hash' => $request->book_hash,
                'pre_book_hash' => $request->pre_book_hash
                // 'pre_book_hash' => $request->hash
            ]
        );
        return $booking;
    }
    public function serpPrebook(PrebookRequest $request)
    {
        $body = [
            "hash" => $request->hash ?? "h-154bd176-8db0-5fbd-b169-1df3b43d1fc0",
        ];
        if ($request->has('priceIncreasePercent')) {
            # code...
            $body["price_increase_percent"] = $request->priceIncreasePercent;
        }
        return $this->post(config('egt.b2b.serp_prebook_url'), $body);
    }

    public function createBooking(CreateBookingRequest $request)
    {
        $body = [
            "partner_order_id" => $request->partner_order_id ?? "0b370500-5321-4046-92c5-5982f1a64fc6",
            "book_hash" => $request->book_hash ?? "h-b91ec066-8cb4-57bd-9a0f-2bf9cb87c773",
            "language" => "en",
            "user_ip" => $request->user_ip ?? $request->ip()
        ];

        $response = $this->post(config('egt.b2b.create_booking_url'), $body);

        if (
            isset($response['status']) &&
            $response['status'] === 'ok' &&
            (!isset($response['error']) || $response['error'] === null)
        ) {
            HotelBooking::where('id', $request->partner_order_id)
                ->update(['status' => 'CREATED']);
        }

        return $response;
    }

    public function createPayment(CreatePaymentRequest $request, HotelBooking $hotelBooking)
    {

        $user = $this->getGuest($request->email);

        try {
            DB::beginTransaction();
            $checkInDate = new Carbon($hotelBooking->check_in_date);
            $checkOutDate = new Carbon($hotelBooking->check_out_date);
            $numOfNights = $checkInDate->diffInDays($checkOutDate);

            // $nightsCheck = $listing->checkNumberOfNights($numOfNights);

            // if (!$nightsCheck['valid']) {
            //     throw new \Exception("
            //         Number of nights is not allowed.
            //         Minimum nights: {$nightsCheck['min']}, maximum nights: {$nightsCheck['max']}
            //         ", 422);
            // }


            $paymentInfo = $this->paymentService->createHotelPayment(
                $user,
                $hotelBooking,
                $numOfNights,
                $hotelBooking->total_price,
                PaymentProviderEnum::from($request->paymentProvider)
            );

            $payment = $paymentInfo['paymentLog'];

            $hotelBooking->payments()->attach($payment->id, ['paid_at' => now()]);

            DB::commit();

            $return = compact('hotelBooking', 'paymentInfo');

            return $return;
        } catch (\Exception $e) {
            logger($e->getMessage(), $e->getTrace());
            DB::rollBack();
            throw $e;
        }
    }

    // $paymentInfo = $this->paymentService->verifyPayment($reference);

    // if ($paymentInfo->status !== 'success') {
    //     throw new \Exception("Payment verification failed", 422);
    // }
    public function startBooking2(StartBookingRequest $request)
    {
        $booking = HotelBooking::find($request->partner['partner_order_id']);

        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }

        $validated = $request->validated();

        $body = [
            // 'arrival_datetime' => $validated['arrival_datetime'] ?? null,
            'language' => $validated['language'] ?? 'en',

            'partner' => [
                'partner_order_id' => $validated['partner']['partner_order_id'],
                'comment' => $validated['partner']['comment'] ?? null,
                // 'amount_sell_b2b2c' => $validated['partner']['amount_sell_b2b2c'] ?? null,
            ],


            'payment_type' => [
                'type' => $validated['payment_type']['type'],
                'amount' => $validated['payment_type']['amount'],
                'currency_code' => $validated['payment_type']['currency_code'],
                // 'init_uuid' => $validated['payment_type']['init_uuid'] ?? null,
                // 'pay_uuid' => $validated['payment_type']['pay_uuid'] ?? null,
            ],

            // 'upsell_data' => [
            //     'attributes' => $validated['upsell_data']['attributes'] ?? null,
            //     'name' => $validated['upsell_data']['name'] ?? null,
            //     'rule_id' => $validated['upsell_data']['rule_id'] ?? null,
            //     'uid' => $validated['upsell_data']['uid'] ?? null,
            // ],


            'return_path' => $validated['return_path'] ?? null,
            'rooms' => $validated['rooms'] ?? [],
            'user' => $validated['user'] ?? [],
            'supplier_data' => $validated['supplier_data'] ?? [],
            // 'upsell_data' => $validated['upsell_data'] ?? [],
        ];
        // if (array_key_exists('init_uuid', $validated['payment_type'])) {
        //     $body['partner']['amount_sell_b2b2c'] = $validated['paym']['amount_sell_b2b2c'];
        // }
        // if (array_key_exists('amount_sell_b2b2c', $validated['partner'])) {
        //     $body['partner']['amount_sell_b2b2c'] = $validated['partner']['amount_sell_b2b2c'];
        // }
        // if (array_key_exists('amount_sell_b2b2c', $validated['partner'])) {
        //     $body['partner']['amount_sell_b2b2c'] = $validated['partner']['amount_sell_b2b2c'];
        // }
        if (array_key_exists('upsell_data', $validated)) {
            # code..
            if (!blank($validated['upsell_data'])) {
                $body['upsell_data'] = $request->input('upsell_data');
                # code...
            }
        }
        if (array_key_exists('arrival_datetime', $validated)) {
            # code..
            $body['arrival_datetime'] = $request->input('arrival_datetime');
        }
        // return $body;

        // return $body;
        $tries = 1;
        $res = null;
        while ($tries <= 3) {
            $res = $this->post(config('egt.b2b.start_booking_url'), $body, 120);
            if (isset($res['status']) && $res['status'] === 'ok' && empty($res['error'])) {
                break;
            }
            $tries++;
        }

        if (isset($res['status']) && $res['status'] === 'ok' && empty($res['error'])) {
            $booking->status = HotelBookingStatus::STARTED->value;

            $booking->fill([
                'arrival_datetime' => array_key_exists('arrival_datetime', $body) ? $body['arrival_datetime'] : null,
                'language' => $body['language'],
                'partner' => $body['partner'],
                'payment_types' => $body['payment_type'],
                'upsell_data' => array_key_exists('upsell_data', $body) ? $body['upsell_data'] : [],
                'return_path' => $body['return_path'],
                'rooms' => $body['rooms'],
                'user_meta' => $body['user'],
                'supplier_data' => $body['supplier_data'],
            ])->save();
            ConfirmedHotelBooking::dispatch($booking);
        }
        // $booking->load('hotel', 'payments');

        $res['booking'] = $booking;
        return $res;
    }
    private function isTransientError($response): bool
    {
        // Check for 5xx status codes
        if (isset($response['status_code']) && $response['status_code'] >= 500) {
            return true;
        }

        // Check for specific error types
        if (isset($response['error']) && in_array($response['error'], self::TRANSIENT_ERRORS)) {
            return true;
        }

        return false;
    }

    private function isFinalError($response): bool
    {
        return isset($response['error']) && in_array($response['error'], self::FINAL_ERRORS);
    }

    private function checkBookingStatus(string $partnerId, int $maxAttempts = 60, int $interval = 5): array
    {
        $attempts = 0;

        while ($attempts < $maxAttempts) {
            try {
                $statusResponse = $this->post(config('egt.b2b.booking_status_url'), [
                    'partner_order_id' => $partnerId
                ]);

                // Log each polling attempt and response
                Log::info('Booking status poll attempt', [
                    'partner_id' => $partnerId,
                    'attempt' => $attempts + 1,
                    'response' => $statusResponse,
                    'status_field' => $statusResponse['status'] ?? null,
                    'data_status_field' => $statusResponse['data']['status'] ?? null
                ]);

                // If we get a successful response
                if (isset($statusResponse['status']) && $statusResponse['status'] === 'ok') {
                    return $statusResponse;
                }

                // If we get a final error, return immediately
                if ($this->isFinalError($statusResponse)) {
                    return $statusResponse;
                }

                // If we get a transient error or 'processing' status, continue retrying
                if (
                    $this->isTransientError($statusResponse) ||
                    (isset($statusResponse['status']) && $statusResponse['status'] === 'processing')
                ) {
                    $attempts++;
                    sleep($interval);
                    continue;
                }

                // For any other response, treat as final
                return $statusResponse;
            } catch (\Exception $e) {
                Log::warning('Error checking booking status', [
                    'partner_id' => $partnerId,
                    'attempt' => $attempts,
                    'error' => $e->getMessage()
                ]);
                $attempts++;
                sleep($interval);
            }
        }

        // If we've exhausted all attempts, return timeout error
        return [
            'status' => 'error',
            'error' => 'timeout',
            'message' => 'Maximum status check attempts exceeded'
        ];
    }

    private function finishBookingStatus(HotelBooking $booking, array $body, bool $success, bool $dispatchConfirmation = false, ?array $response = null): void
    {
        // Use $response for status/error if provided, else fallback to $body
        $statusValue = $response['status'] ?? $body['status'] ?? null;
        $errorValue = $response['error'] ?? $body['error'] ?? null;

        if ($statusValue === 'error' && !empty($errorValue)) {
            $status = 'ERROR:' . $errorValue;
        } elseif ($dispatchConfirmation) {
            $status = 'CONFIRMED';
        } elseif ($success) {
            $status = 'STARTED';
        } else {
            $status = $booking->status;
        }

        $booking->fill([
            'status' => $status,
            'arrival_datetime' => array_key_exists('arrival_datetime', $body) ? $body['arrival_datetime'] : null,
            'language' => $body['language'],
            'partner' => $body['partner'],
            'payment_types' => $body['payment_type'],
            'upsell_data' => array_key_exists('upsell_data', $body) ? $body['upsell_data'] : [],
            'return_path' => $body['return_path'],
            'rooms' => $body['rooms'],
            'user_meta' => $body['user'],
            'supplier_data' => $body['supplier_data'],
        ])->save();

        if ($dispatchConfirmation && $success) {
            ConfirmedHotelBooking::dispatch($booking);
        }
    }

    public function startBooking(StartBookingRequest $request)
    {
        $booking = HotelBooking::find($request->partner['partner_order_id']);

        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }

        $validated = $request->validated();

        $body = [
            'language' => $validated['language'] ?? 'en',
            'partner' => [
                'partner_order_id' => $validated['partner']['partner_order_id'],
                'comment' => $validated['partner']['comment'] ?? null,
            ],
            'payment_type' => [
                'type' => $validated['payment_type']['type'],
                'amount' => $validated['payment_type']['amount'],
                'currency_code' => $validated['payment_type']['currency_code'],
            ],
            'return_path' => $validated['return_path'] ?? null,
            'rooms' => $validated['rooms'] ?? [],
            'user' => $validated['user'] ?? [],
            'supplier_data' => $validated['supplier_data'] ?? [],
        ];

        // Add optional fields if present
        if (array_key_exists('upsell_data', $validated) && !blank($validated['upsell_data'])) {
            $body['upsell_data'] = $request->input('upsell_data');
        }
        if (array_key_exists('arrival_datetime', $validated)) {
            $body['arrival_datetime'] = $request->input('arrival_datetime');
        }

        // Initial booking attempt
        $res = $this->post(config('egt.b2b.start_booking_url'), $body, 120);

        // Save booking info regardless of outcome, do NOT dispatch confirmation yet
        $success = isset($res['status']) && $res['status'] === 'ok';
        $this->finishBookingStatus($booking, $body, $success, false, $res);

        Log::info('Initial booking attempt response', [
            'booking_id' => $booking->id,
            'initial_response' => $res
        ]);

        // If initial response is 'ok', poll for final status for up to 120s
        if ($success || $this->isTransientError($res)) {
            $finalStatus = $this->checkBookingStatus($booking->id, 24, 5); // 24 attempts * 5s = 120s

            if (isset($finalStatus['status']) && $finalStatus['status'] === 'ok') {
                $this->finishBookingStatus($booking, $body, true, true, $finalStatus); // dispatch confirmation now
                $finalStatus['booking'] = $booking;
                return $finalStatus;
            }

            if ($this->isFinalError($finalStatus)) {
                $this->finishBookingStatus($booking, $body, false, false, $finalStatus);
                $finalStatus['booking'] = $booking;
                return $finalStatus;
            }

            // If still not final, return processing and let scheduler handle
            return response()->json([
                'status' => 'processing',
                'message' => 'processing',
                'booking' => $booking
            ]);
        }

        // If initial response is not ok, return error or processing
        return response()->json([
            'status' => $res['status'] ?? 'error',
            'message' => $res['error'] ?? 'processing',
            'booking' => $booking
        ]);
    }

    public function cancelBooking(HotelBooking $booking)
    {
        $res = $this->post(config('egt.b2b.booking_cancel_url'), [
            "partner_order_id" => $booking->id
        ]);

        $data = ['status' => BookingStatusEnum::CANCELLED->value];
        $booking->update($data);

        $this->refundService->recordRefund($booking);
        return $booking;
    }

    public function updateBookingStatus($data)
    {
        $hotelBooking = HotelBooking::where('partner_order_id', $data['partner_order_id'])->firstOrFail();
        $hotelBooking->update($data);
        return $hotelBooking;
    }
    public function verify($apiKey, $token, $timestamp, $signature)
    {
        // check if the timestamp is fresh
        if (abs(time() - $timestamp) > 15) {
            return false;
        }
        // returns true if signature is valid
        return hash_hmac('sha256', $timestamp . $token, $apiKey) === $signature;
    }

    public function toggleFavourite(HotelFavouriteRequest $request)
    {
        // $hotel = $this->fetchHotel($request, $request->hotel_id);
        $user = $this->getGuest();
        $user->favouriteHotels()->toggle([$request->hotel_id]);
        // return ['message' => 'Favourite status updated'];
    }


    public function fetchFavourites(User $user, Request $request): array
    {
        $pagedFavourites = $user->favouriteHotels()
            ->with('media')
            ->withCount([
                'favouritedBy' => fn($query) => $query->where('user_id', $user->id)
            ])
            ->paginate(
                page: $request->get('page', 1),
                perPage: $request->get('perPage', 10)
            );

        return $this->pageResults($pagedFavourites, function (Listing $listing) {
            $listing->price = $listing->getPrice();
            $listing->images = $listing->media->map(function ($media) use ($listing) {
                return $this->getSignedUrl(
                    key: "property_image_{$listing->id}_{$media->id}",
                    filePath: $media->filepath,
                    durationInMins: 60
                );
            });
            return ListingResource::makeProperty($listing);
        });
    }
    public function bookRoom(Booking $booking, array $data)
    {
        $ids = [];
        foreach ($data as $room_id) {
            $ids[$room_id] = ['id' => Str::ulid()->toString()];
        }
        $booking->rooms()->sync($ids);
    }

    private function getOrCreateUser(array $data, ?User $user): User
    {
        if ($user) {
            return $user;
        }

        $userData = $data['user'] ?? $data;

        $user = User::where('email', $userData['email'] ?? $userData['user']['email'] ?? null)->first();
        if (!$user) {
            $user = User::create([
                'first_name' => $userData['firstName'] ?? $userData['user']['firstName'],
                'last_name' => $userData['lastName'] ?? $userData['user']['lastName'],
                'email' => $userData['email'] ?? $userData['user']['email'],
                'phone' => $userData['phone'] ?? $userData['user']['phone'],
                'password' => bcrypt(Str::random(8)),
            ]);
        }

        return $user;
    }

    protected function getGuest(?string $email = null): User|null
    {
        $user = Auth::guard('api')->user();

        if (!$user && $email) {
            $user = User::where('email', $email)->first();
        }

        return $user;
    }

    public function checkBookingsStatus(): void
    {
        // Define all intermediate/incomplete statuses
        $incompleteStatuses = [
            'PENDING',
            'PREBOOKED',
            'CREATED',
            'STARTED',
            'PROCESSING',
            'processing',
        ];

        HotelBooking::whereIn('status', $incompleteStatuses)
            ->chunk(50, function ($bookings) {
                foreach ($bookings as $booking) {
                    try {

                        $response = $this->post(config('egt.booking_status_url'), [
                            'partner_order_id' => $booking->id,
                        ]);

                        if (method_exists($response, 'failed') && $response->failed()) {
                            $this->log("Failed to check booking status for ID: {$booking->id}");
                            $this->log($response->json());
                            continue;
                        }

                        $data = $response->json();

                        if (
                            isset($data['status']) &&
                            $data['status'] === 'ok' &&
                            isset($data['data']['percent']) &&
                            $data['data']['percent'] === 100
                        ) {
                            // Save booking info and dispatch confirmation
                            $this->finishBookingStatus($booking, $booking->toArray(), true, true, $response);
                            $this->log("Booking {$booking->id} marked as COMPLETED and confirmed by scheduler.");
                        }
                    } catch (\Exception $e) {
                        $this->log("Error in scheduled booking status check for ID: {$booking->id}: {$e->getMessage()}");
                    }
                    sleep(1); // Shorter sleep for scheduler
                }
            });
    }

    public function viewLogs(Request $request)
    {
        $logFile = storage_path('logs/laravel.log');

        if (!File::exists($logFile)) {
            return response("Logs not found", 404)
                ->header('Content-Type', 'text/plain');
        }

        $lines = (int) ($request->lines ?? 50);
        $content = explode("\n", File::get($logFile));
        $content = array_filter($content); // remove empty lines
        $recent = array_slice($content, -$lines);

        $markdown = [];
        $markdown[] = "# Laravel Logs (Last {$lines} Entries)";
        $markdown[] = '';

        foreach ($recent as $line) {
            $markdown[] = $this->formatLineAsMarkdown($line);
        }

        $fullOutput = implode("\n\n", $markdown);

        return response($fullOutput, 200)
            ->header('Content-Type', 'text/markdown');
    }

    private function formatLineAsMarkdown(string $line): string
    {
        // Match lines like: [2024-06-12 12:00:00] local.ERROR: Something went wrong
        if (preg_match('/^\[(.*?)\]\s+(\w+)\.(\w+):\s+(.*)$/', $line, $matches)) {
            $timestamp = $matches[1];
            $channel = $matches[2];
            $level = strtoupper($matches[3]);
            $message = $matches[4];

            return <<<MD
    **{$timestamp}**
    `{$channel}.{$level}`
    > {$message}
    MD;
        }

        return "`{$line}`";
    }


    private function log(mixed $msg): void
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path('logs/hotel_bookings.log'),
        ])->info($msg);
    }

    private function checkAndUpdateBooking(HotelBooking $booking): void
    {
        $response = $this->post(config('egt.booking_status_url'), [
            'partner_order_id' => $booking->id,
        ]);

        if ($response->failed()) {
            $this->log("Failed to check booking status for ID: {$booking->id}");
            $this->log($response->json());
            return;
        }

        $data = $response->json();

        if (
            isset($data['status']) &&
            $data['status'] === 'ok' &&
            isset($data['data']['percent']) &&
            $data['data']['percent'] === 100
        ) {
            $booking->update(['status' => 'COMPLETED']);
            $this->log("Booking {$booking->id} marked as COMPLETED.");
        }
    }

    public function calculateDiscount(Listing $listing, array $data, ?User $guest): array
    {
        $discounts = $listing->activeDiscounts()->get();
        $checkInDate = new Carbon($data['checkInDate']);
        $checkOutDate = new Carbon($data['checkOutDate']);
        $numOfNights = $checkInDate->diffInDays($checkOutDate);

        $discountAmount = 0;
        foreach ($discounts as $discount) {
            $discountAmount += $discount->getDiscountAmount($listing, $numOfNights, $guest, $data['couponCode'] ?? null);
        }

        $totalPrice = $numOfNights * $listing->getPrice();
        $discountedPrice = $totalPrice - $discountAmount;

        $serviceChargePercent = config('app.service_charge');
        $serviceCharge = $totalPrice * $serviceChargePercent;

        $cautionDeposit = $listing->getSetting(ListingPrices::CAUTION_DEPOSIT->value)?->value ?? 0;

        return [
            'totalAmount' => $totalPrice,
            'discount' => $discountAmount,
            'discountedAmount' => $discountedPrice,
            'serviceCharge' => $serviceCharge,
            'cautionDeposit' => $cautionDeposit,
            'totalPayable' => $discountedPrice + $serviceCharge + $cautionDeposit,
        ];
    }

    public function fetchHotelReviews($hotelId)
    {
        // Debug: dump connection and database name
        $connection = (new \App\Models\HotelReview)->getConnection();
        Log::info([
            'hotelReview_connection_class' => get_class($connection),
            'hotelReview_database_name' => method_exists($connection, 'getDatabaseName') ? $connection->getDatabaseName() : null,
            'hotelReview_mongo_client' => method_exists($connection, 'getMongoClient') ? get_class($connection->getMongoClient()) : null,
        ]);

        $perPage = (int) request()->query('per_page', 10);
        $page = max((int) request()->query('page', 1), 1);
        $skip = ($page - 1) * $perPage;

        // Use raw MongoDB driver for the query
        $result = HotelReview::raw(function ($collection) use ($hotelId, $skip, $perPage) {
            $filter = ['hotel_id' => $hotelId];
            $options = [
                'sort' => ['rating' => -1],
                'skip' => (int) $skip,
                'limit' => (int) $perPage,
            ];
            $cursor = $collection->find($filter, $options);
            $total = $collection->countDocuments($filter);
            $reviews = iterator_to_array($cursor);
            return [
                'total' => $total,
                'reviews' => $reviews,
            ];
        });

        // Debug log for troubleshooting
        Log::info([
            'fetchHotelReviews_hotelId' => $hotelId,
            'fetchHotelReviews_total' => $result['total'],
        ]);

        if (empty($result['reviews'])) {
            return response()->json(['error' => 'No reviews found for this hotel'], 404);
        }

        return response()->json([
            'meta' => [
                'current_page' => $page,
                'per_page' => (int) $perPage,
                'total' => $result['total'],
                'last_page' => ceil($result['total'] / $perPage),
            ],
            'data' => $result['reviews']
        ]);
    }

    public function filterHotels(Request $request)
    {
        $geoResponse = $this->geo($request);
        $hotels = $geoResponse['data']['hotels'] ?? [];

        // Bulk fetch all hotel names for geo hotel ids
        $ids = collect($hotels)->pluck('id')->all();
        $hotelNames = \App\Models\Hotel::whereIn('id', $ids)->pluck('name', 'id')->toArray();

        $filtered = collect($hotels)->filter(function ($hotel) use ($request, $hotelNames) {
            // Name filter: check id and Hotel model name (from bulk lookup)
            if ($request->filled('name')) {
                $nameMatch = false;
                if (stripos($hotel['id'] ?? '', $request->name) !== false) {
                    $nameMatch = true;
                } else {
                    $name = $hotelNames[$hotel['id']] ?? null;
                    if ($name && stripos($name, $request->name) !== false) {
                        $nameMatch = true;
                    }
                }
                if (!$nameMatch) return false;
            }

            // Price filter: find min show_amount in all rates/payment_types
            $minPrice = null;
            foreach ($hotel['rates'] ?? [] as $rate) {
                foreach ($rate['payment_options']['payment_types'] ?? [] as $ptype) {
                    $showAmount = isset($ptype['show_amount']) ? (float)$ptype['show_amount'] : null;
                    if ($showAmount !== null) {
                        $minPrice = $minPrice === null ? $showAmount : min($minPrice, $showAmount);
                    }
                }
            }
            if ($request->filled('min_price') && ($minPrice === null || $minPrice < (float)$request->min_price)) {
                return false;
            }
            if ($request->filled('max_price') && ($minPrice === null || $minPrice > (float)$request->max_price)) {
                return false;
            }

            // Space type (from kind)
            if ($request->filled('space_type') && ($hotel['kind'] ?? null) !== $request->space_type) {
                return false;
            }

            // Property type (from hotel_chain)
            if ($request->filled('property_type') && ($hotel['hotel_chain'] ?? null) !== $request->property_type) {
                return false;
            }

            // Bedrooms (from room_groups or rates.rg_ext.bedrooms)
            if ($request->filled('bedrooms')) {
                $bedroomMatch = false;
                foreach ($hotel['room_groups'] ?? [] as $group) {
                    if (isset($group['bedrooms']) && $group['bedrooms'] == $request->bedrooms) {
                        $bedroomMatch = true;
                        break;
                    }
                }
                if (!$bedroomMatch) {
                    foreach ($hotel['rates'] ?? [] as $rate) {
                        if (isset($rate['rg_ext']['bedrooms']) && $rate['rg_ext']['bedrooms'] == $request->bedrooms) {
                            $bedroomMatch = true;
                            break;
                        }
                    }
                }
                if (!$bedroomMatch) return false;
            }

            // Bathrooms (from room_groups or rates.rg_ext.bathroom)
            if ($request->filled('bathrooms')) {
                $bathroomMatch = false;
                foreach ($hotel['room_groups'] ?? [] as $group) {
                    if (isset($group['rg_ext']['bathroom']) && $group['rg_ext']['bathroom'] == $request->bathrooms) {
                        $bathroomMatch = true;
                        break;
                    }
                }
                if (!$bathroomMatch) {
                    foreach ($hotel['rates'] ?? [] as $rate) {
                        if (isset($rate['rg_ext']['bathroom']) && $rate['rg_ext']['bathroom'] == $request->bathrooms) {
                            $bathroomMatch = true;
                            break;
                        }
                    }
                }
                if (!$bathroomMatch) return false;
            }

            // Amenities: flatten all amenities_data and serp_filters
            $amenities = collect($hotel['rates'] ?? [])->flatMap(function ($rate) {
                return array_merge($rate['amenities_data'] ?? [], $rate['serp_filters'] ?? []);
            })->unique()->all();
            if ($request->filled('amenities')) {
                foreach ($request->amenities as $amenity) {
                    if (!in_array($amenity, $amenities)) {
                        return false;
                    }
                }
            }

            // Fully refundable: any rate/payment_type with free_cancellation_before not null
            if ($request->boolean('fully_refundable')) {
                $isRefundable = false;
                foreach ($hotel['rates'] ?? [] as $rate) {
                    foreach ($rate['payment_options']['payment_types'] ?? [] as $ptype) {
                        $penalties = $ptype['cancellation_penalties']['free_cancellation_before'] ?? null;
                        if ($penalties !== null) {
                            $isRefundable = true;
                            break 2;
                        }
                    }
                }
                if (!$isRefundable) return false;
            }

            // Star rating
            if ($request->filled('star_rating') && ($hotel['star_rating'] ?? null) != $request->star_rating) {
                return false;
            }

            return true;
        })->values();

        // Pagination
        $perPage = (int) $request->query('per_page', 10);
        $page = max((int) $request->query('page', 1), 1);
        $total = $filtered->count();
        $results = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
            ],
            'data' => $results
        ]);
    }

    public function retrieveBookings(Request $request)
    {
        $query = HotelBooking::query()
            ->when($request->filled('email'), function ($q) use ($request) {
                $q->where(function ($subQ) use ($request) {
                    $subQ->where('user_meta->email', $request->email)
                        ->orWhere('supplier_data->email', $request->email);
                });
            })
            ->when(!$request->filled('email') && $request->filled('user_id'), function ($q) use ($request) {
                $q->where('user_id', $request->user_id);
            })
            ->when(!$request->filled('email') && !$request->filled('user_id') && $request->user(), function ($q) use ($request) {
                $q->where('user_id', $request->user()->id);
            })
            ->when($request->filled('hotel_id'), function ($q) use ($request) {
                $q->where('hotel_id', $request->hotel_id);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->whereRaw('UPPER(status) = ?', [strtoupper($request->status)]);
            });

        // Enforce only allowed statuses
        $query->where(function ($q) {
            $q->whereIn('status', ['STARTED', 'CONFIRMED', 'CANCELLED'])
                ->orWhere('status', 'LIKE', 'ERROR:%');
        });

        // Exclude bookings before 2025-07-18
        $query->whereDate('created_at', '>=', '2025-07-18');

        $query->orderByDesc('created_at');

        if ($request->filled('page') && $request->filled('per_page')) {
            $bookings = $query->paginate($request->integer('per_page'));
            return response()->json($bookings);
        } else {
            $bookings = $query->get();
            return response()->json(['data' => $bookings]);
        }
    }
}
