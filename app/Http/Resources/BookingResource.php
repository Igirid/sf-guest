<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);
     
        return [
            'id' => $this->id,
            'listingId' => $this->listing->id,
            'listingName' => $this->listing->name,
            'checkIn' => $this->check_in_date->toDateString(),
            'checkOut' => $this->check_out_date->toDateString(),
            'status' => $this->status,
            'adults' => $this->adult_count,
            'children' => $this->child_count,
            'infants' => $this->infant_count,
            'pets' => $this->pet_count,
            'amount' => $this->payments->sum('amount'),
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}
