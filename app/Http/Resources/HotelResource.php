<?php

namespace App\Http\Resources;

use App\Models\Hotel;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request);
    }

    // public static function makeProperty($hotel): array
    // {
    //     return [
    //         'id' => $hotel->_id,
    //         'hotelId' => $hotel->id,
    //         'hostId' => $hotel->hid,
    //         'name' => $hotel->name,
    //         'address' => $hotel->address,
    //         'facilities' => $hotel->amenity_groups,
    //         'images' => $hotel->images_by_category,
    //         'region' => $hotel->region,
    //         'propertyType' => $hotel->hotel_chain,
    //         'spaceType' => $hotel->kind,
    //         'rating' => $hotel->star_rating ?? 0,
    //         'description' => $hotel->description_struct,
    //         'checkInTime' => $hotel->check_in_time,
    //         'checkOutTime' => $hotel->check_out_time,
    //         'bedrooms' => $hotel->room_groups,
    //         'maxGuests' => 'Search to view',
    //         'bathrooms' => 'Search to view',
    //         'price' => 'Search to view',
    //         // 'beds' => $listing->beds,
    //         // 'city' => $listing->city,
    //         // 'state' => $listing->state,
    //         // 'postalCode' => $listing->postal_code,
    //         // 'country' => $listing->country,
    //         // 'settings' => $listing->settings,
    //         // 'tags' => $listing->tags,
    //         // 'isFavourite' => $listing->isFavourite,
    //         // 'startedHostingAt' => $listing->created_at->format('Y-m-d'),
    //     ];
    // }

    public static function makeProperty($hotel): array
    {
        return [
            'id' => $hotel->_id,
            'hotelId' => $hotel->id,
            'hostId' => $hotel->hid,
            'name' => $hotel->name,
            'address' => $hotel->address,
            'facilities' => $hotel->amenity_groups ?? [],
            'meta_policy_struct' => $hotel->metapolicy_struct ?? [],
            'meta_policy_extra_info' => $hotel->metapolicy_extra_info ?? "",
            'images' => $hotel->images_by_category ?? [],
            'region' => $hotel->region ?? null,
            'propertyType' => $hotel->hotel_chain ?? null,
            'spaceType' => $hotel->kind ?? null,
            'rating' => $hotel->star_rating ?? 0,
            'description' => $hotel->description_struct ?? null,
            'checkInTime' => $hotel->check_in_time ?? null,
            'checkOutTime' => $hotel->check_out_time ?? null,
            'bedrooms' => $hotel->room_groups ?? [],
            'maxGuests' => 'Search to view',
            'bathrooms' => 'Search to view',
            'price' => 'Search to view',
        ];
    }
    public static function makePropertyFromDoc($hotel): array
    {
        return [
            'id' => self::getValue($hotel, '_id'),
            'hotelId' => self::getValue($hotel, 'id'),
            'hostId' => self::getValue($hotel, 'hid'),
            'name' => self::getValue($hotel, 'name'),
            'address' => self::getValue($hotel, 'address'),
            'facilities' => self::getValue($hotel, 'amenity_groups', []),
            'images' => self::getValue($hotel, 'images_by_category', []),
            'region' => self::getValue($hotel, 'region'),
            'propertyType' => self::getValue($hotel, 'hotel_chain'),
            'spaceType' => self::getValue($hotel, 'kind'),
            'rating' => self::getValue($hotel, 'star_rating', 0),
            'description' => self::getValue($hotel, 'description_struct'),
            'checkInTime' => self::getValue($hotel, 'check_in_time'),
            'checkOutTime' => self::getValue($hotel, 'check_out_time'),
            'bedrooms' => self::getValue($hotel, 'room_groups', []),
            'maxGuests' => 'Search to view',
            'bathrooms' => 'Search to view',
            'price' => 'Search to view',
        ];
    }
    // public static function makePropertyFromSummary($summary): array
    // {
    //     return [
    //         'hotelId'    => self::getValue($summary, 'hotel_id'),
    //         'name'       => self::getValue($summary, 'hotel_name'),
    //         'images'     => self::getValue($summary, 'images', []),
    //         'region'     => [
    //             'id'           => self::getValue($summary, 'region_id'),
    //             'name'         => self::getValue($summary, 'region_name'),
    //             'country_code' => self::getValue($summary, 'country_code'),
    //         ],
    //     ];
    // }
    public static function makePropertyFromSummary($hotel): array
    {
        return [
            '_id' => self::getValue($hotel, '_id'),
            'score' => self::getValue($hotel, 'score'),
            'hotelId' => self::getValue($hotel, 'id'),
            // 'hostId' => self::getValue($hotel, 'hid'),
            'name' => self::getValue($hotel, 'name'),
            // 'address' => self::getValue($hotel, 'address'),
            // 'facilities' => self::getValue($hotel, 'amenity_groups', []),
            'images' => self::getValue($hotel, 'images_by_category', []),
            'region' => self::getValue($hotel, 'region'),
            'meta_policy_struct' => self::getValue($hotel, 'metapolicy_struct'),
            'meta_policy_extra_info' => self::getValue($hotel, 'metapolicy_extra_info'),
        ];
    }


    private static function getValue($data, $key, $default = null)
    {
        if (is_array($data)) {
            return $data[$key] ?? $default;
        }
        if (is_object($data)) {
            return $data->$key ?? $default;
        }
        return $default;
    }
}
