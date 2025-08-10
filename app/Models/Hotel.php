<?php

namespace App\Models;

use App\Enums\BookingRules;
use App\Enums\DescriptionSettings;
use App\Enums\HouseRulesSettings;
use App\Enums\ListingPrices;
use App\Enums\LocationFeatures;
use App\Enums\LocationSettings;
use App\Enums\LocationSharing;
use App\Enums\SafetyConsiderations;
use App\Enums\SafetyDevices;
use App\Enums\SafetyPropertyInfo;
use App\Enums\ScenicViews;
use Illuminate\Database\Eloquent\Builder;
// use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Laravel\Scout\Searchable;
use MongoDB\Laravel\Eloquent\Model;

class Hotel extends Model
{
    use HasUlids, HasFactory, SoftDeletes, Searchable;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $connection = 'mongodb';

    protected $fillable = [
        // 'id',
        'name',
        'propertyType',
        'spaceType',
        'description',
        'host_id',
        'propertyNumber',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'latitude',
        'longitude',
        'status',
        'maxGuests',
        'bedrooms',
        'beds',
        'bathrooms',
        'price',
    ];

    private float $calculatedPrice = 0;

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'listing_facilities');
    }

    public function scopeFilter(Builder $query, Request $request)
    {
        return $query
            ->when($request->get('query'), function ($query, $search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            })
            ->when($request->get('propertyType'), fn($query, $propertyType) => $query->where('property_ype', $propertyType))
            ->when($request->get('spaceType'), fn($query, $spaceType) => $query->where('space_ype', $spaceType))
            ->when($request->get('city'), fn($query, $city) => $query->where('city', $city))
            ->when($request->get('state'), fn($query, $state) => $query->where('state', $state))
            ->when($request->get('country'), fn($query, $country) => $query->where('country', $country))
            ->when($request->get('minPrice'), fn($query, $minPrice) => $query->where('price', '>=', $minPrice))
            ->when($request->get('maxPrice'), fn($query, $maxPrice) => $query->where('price', '<=', $maxPrice))
            ->when($request->get('facilities'), fn($query, $facilities) => $query->whereHas('facilities', fn($query) => $query->whereIn('id', $facilities)));
    }

    public function getIsFavouriteAttribute(): bool
    {
        return $this->favourited_by_count > 0;
    }

    public function toSearchableArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'propertyType' => $this->propertyType,
            'spaceType' => $this->spaceType,
            'description' => $this->description,
            'host_id' => $this->host_id,
            'propertyNumber' => $this->propertyNumber,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'postalCode' => $this->postalCode,
            'country' => $this->country,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'maxGuests' => $this->maxGuests,
            'bedrooms' => $this->bedrooms,
            'beds' => $this->beds,
            'bathrooms' => $this->bathrooms,
            'price' => $this->price,
            'year_built' => $this->year_built,
            'floor_count' => $this->floor_count,
            'floor_number' => $this->floor_number,
            'facilities' => $this->facilities()->pluck('name'),
            'tags' => $this->tags()->pluck('name'),
            'prices' => $this->loadSettings(ListingPrices::values()),
            'bookingRules' => $this->loadSettings(BookingRules::values()),
            'descriptions' => $this->loadSettings(DescriptionSettings::values()),
            'locationSharing' => $this->loadSettings(LocationSharing::values()),
            'locationFeatures' => $this->loadSettings(LocationFeatures::values()),
            'scenicViews' => $this->loadSettings(ScenicViews::values()),
            'houseRules' => $this->loadSettings(HouseRulesSettings::values()),
            'safety' => [
                'considerations' => $this->loadSettings(SafetyConsiderations::values()),
                'devices' => $this->loadSettings(SafetyDevices::values()),
                'property' => $this->loadSettings(SafetyPropertyInfo::values()),
            ],
            'locationSettings' => $this->loadSettings(LocationSettings::values()),
            'otherSettings' => $this->loadSettings(ListingSetting::values()),
        ];
    }
}
