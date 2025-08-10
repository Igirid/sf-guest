<?php

namespace App\Http\Resources;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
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

    public static function makeProperty(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'name' => $listing->name,
            'hostName' => $listing->host_name,
            'propertyType' => $listing->propertyType,
            'spaceType' => $listing->spaceType,
            'maxGuests' => $listing->maxGuests,
            'bedrooms' => $listing->bedrooms,
            'beds' => $listing->beds,
            'bathrooms' => $listing->bathrooms,
            'price' => $listing->price,
            'rating' => $listing->rating,
            'briefDescription' => substr($listing->description, 0, 100),
            'thumbnail' => $listing->thumbnail,
            'city' => $listing->city,
            'state' => $listing->state,
            'postalCode' => $listing->postal_code,
            'country' => $listing->country,
            'images' => $listing->images,
            'settings' => $listing->settings,
            'tags' => $listing->tags,
            'facilities' => $listing->facilities,
            'isFavourite' => $listing->isFavourite,
            'startedHostingAt' => $listing->created_at->format('Y-m-d'),
        ];
    }

    public static function makePropertyDetails(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'name' => $listing->name,
            'hostName' => $listing->host_name,
            'propertyType' => $listing->propertyType,
            'spaceType' => $listing->spaceType,
            'maxGuests' => $listing->maxGuests,
            'bedrooms' => $listing->bedrooms,
            'beds' => $listing->beds,
            'bathrooms' => $listing->bathrooms,
            'price' => $listing->price,
            'serviceCharge' => $listing->serviceCharge,
            'cautionDeposit' => $listing->cautionDeposit,
            'rating' => $listing->rating,
            'description' => $listing->description,
            'address' => $listing->address,
            'city' => $listing->city,
            'state' => $listing->state,
            'postalCode' => $listing->postal_code,
            'country' => $listing->country,
            'images' => $listing->images,
            'tags' => $listing->tags,
            'facilities' => $listing->facilities,
            'host' => [
                'id' => $listing->host->id,
                'firstName' => $listing->host->first_name,
                'lastName' => $listing->host->last_name,
            ],
            'isFavourite' => $listing->isFavourite,
            'startedHostingAt' => $listing->created_at->format('Y-m-d'),
            'availability' => $listing->futureAvailability,
        ];
    }
}
