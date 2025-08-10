<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Models\Hotel;
use App\Http\Resources\HotelResource;

class CacheAllHotels extends Command
{
    protected $signature = 'hotels:cache-all';
    protected $description = 'Cache all hotel data in Redis for faster search';

    public function handle()
    {
        $perPage = 100;
        $page = 1;

        do {
            $skip = ($page - 1) * $perPage;

            $hotelsBatch = [];

            Hotel::raw(function ($collection) use ($skip, $perPage, &$hotelsBatch) {
                $cursor = $collection->aggregate([
                    ['$skip' => $skip],
                    ['$limit' => $perPage]
                ], ['allowDiskUse' => true]);

                foreach ($cursor as $hotel) {
                    $hotelsBatch[] = $hotel;
                }
            });

            if (empty($hotelsBatch)) {
                break;
            }

            // Cache each hotel separately or as a batch - example cache key by id
            foreach ($hotelsBatch as $hotel) {
                $key = 'hotel:id:' . $hotel['id'];
                Cache::tags(['hotels_search'])->put($key, HotelResource::makePropertyFromSummary($hotel), 3600);
            }

            $this->info("Cached page $page with " . count($hotelsBatch) . " hotels.");

            $page++;
        } while (count($hotelsBatch) == $perPage);

        $this->info("Finished caching all hotels.");
    }
}
