<?php

namespace App\Models;

use App\Enums\BookingRules;
use App\Enums\BookingSettingType;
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
use App\Enums\ListingSetting as ListingSettingEnum2;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Laravel\Scout\Searchable;

class Listing extends Model
{
    use HasUlids, HasFactory, SoftDeletes, Searchable;

    private const SETTINGS_FORMATTERS = [
        'basePrice' => 'floatval',
        'nightlyPrice' => 'boolval',
        'weekendPrice' => 'floatval',
        'weeklyPrice' => 'floatval',
        'monthlyPrice' => 'floatval',
        'cautionDeposit' => 'floatval',

        'advanceNotice' => 'intval',
        'allowSameDayRequests' => 'boolval',
        'sameDayBookingDeadline' => 'strval',
        'minNights' => 'intval',
        'maxNights' => 'intval',
        'maxGuests' => 'intval',

        'petsAllowed' => 'boolval',
        'eventsAllowed' => 'boolval',
        'smokingAllowed' => 'boolval',
        'quietHours' => 'boolval',
        'commercialFilmingAllowed' => 'boolval',
        
        'beachAccess' => 'boolval',
        'lakeAccess' => 'boolval',
        'privateEntrance' => 'boolval',
        'resortAccess' => 'boolval',
        'skiInSkiOut' => 'boolval',
        'waterfront' => 'boolval',

        'exteriorCameras' => 'boolval',
        'noiseMonitoring' => 'boolval',

        'guestsMustClimbStairs' => 'boolval',
        'potentialForNoise' => 'boolval',
        'petsOnProperty' => 'boolval',
        'noParkingOnProperty' => 'boolval',

        'shareLocation' => 'boolval',
        'addressPrivacy' => 'boolval',

        'notSafeForChildren' => 'boolval',
        'notSafeForInfants' => 'boolval',
        'noLockForPoolTub' => 'boolval',
        'nearbyWaterBody' => 'boolval',

        'bayView' => 'boolval',
        'canalView' => 'boolval',
        'courtyardView' => 'boolval',
        'gardenView' => 'boolval',
        'harbourView' => 'boolval',
        'marinaView' => 'boolval',
        'oceanView' => 'boolval',
        'poolView' => 'boolval',
        'riverView' => 'boolval',
        'valleyView' => 'boolval',
        'beachView' => 'boolval',
        'citySkylineView' => 'boolval',
        'desertView' => 'boolval',
        'golfCourseView' => 'boolval',
        'lakeView' => 'boolval',
        'mountainView' => 'boolval',
        'parkView' => 'boolval',
        'resortView' => 'boolval',
        'seaView' => 'boolval',
        'vineyardView' => 'boolval',
    ];

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        // 'id',
        'name',
        'propertyType',
        'spaceType',
        'description',
        'host_id',
        'host_name',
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

    protected $appends = [
        'rating',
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

    public function media()
    {
        return $this->hasMany(Media::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'listing_tags');
    }

    public function availability()
    {
        return $this->hasMany(Availability::class);
    }

    public function futureAvailability()
    {
        return $this->availability()->whereNowOrFuture('date')->orderBy('date', 'asc');
    }

    public function discounts()
    {
        return $this->belongsToMany(Discount::class, 'listing_discounts');
    }

    public function favouritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favourite_listings');
    }

    public function activeDiscounts()
    {
        return $this->discounts()->where('status', 'ACTIVE')
            ->whereNowOrPast('start_date')
            ->whereNowOrFuture('end_date');
    }

    public function settings()
    {
        return $this->hasMany(ListingSetting::class);
    }

    public function safety()
    {
        return $this->hasOne(Safety::class);
    }

    public function managers()
    {
        return $this->belongsToMany(User::class, 'listing_manager', 'listingId', 'managerId');
    }

    public function featuring()
    {
        return $this->hasMany(FeaturedListing::class);
    }

    public function activeFeaturing()
    {
        return $this->featuring()->where('featured_at', '<=', now())
            ->where('expires_at', '>=', now());
    }

    public function isAvailable(string $checkInDate, string $checkOutDate)
    {
        $isNotAvailable = $this->availability()
            ->whereBetween('date', [$checkInDate, $checkOutDate])
            ->where('available', false)
            ->exists();
        
        if ($isNotAvailable) {
            return false;
        }

        $isBooked = $this->bookings()
            ->where('check_in_date', '>=', $checkInDate)
            ->where('check_out_date', '<', $checkOutDate)
            ->whereIn('status', ['PENDING', 'AWAITING_CONFIRMATION', 'CONFIRMED', 'CHECKED_IN'])
            ->exists();

        if ($isBooked) {
            return false;
        }

        return true;
    }

    public function getPrice(): float
    {
        if ($this->calculatedPrice < 1) {
            $availability = $this->availability()->firstWhere([
                'date' => now()->format('Y-m-d'),
                'available' => true,
            ]);
            $this->calculatedPrice = $availability ? ($availability->price ?: 0) : ($this->price ?: 0);
        }
        
        return $this->calculatedPrice;
    }

    public function getCautionDeposit(): float
    {
        $setting = $this->getSetting(ListingPrices::CAUTION_DEPOSIT->value);
        return $setting ? (float) $setting->value : 0;
    }

    public function allowInstantBooking(): bool
    {
        $setting = $this->getSetting(BookingSettingType::INSTANT_BOOKING->value);
        return $setting && $setting->value === 'YES';
    }

    public function shouldVerifyWithOTP(): bool
    {
        $setting = $this->getSetting(ListingSettingEnum::SHOULD_VERIFY_IDENTITY->value);
        return $setting && $setting->value === 'OTP';
    }

    public function shouldVerifyWithPhotoId(): bool
    {
        $setting = $this->getSetting(ListingSettingEnum::SHOULD_VERIFY_IDENTITY->value);
        return $setting && $setting->value === 'Photo Id';
    }

    public function checkNumberOfNights(int $numOfNights): array
    {
        $settings = $this->getSettings([
            ListingSettingEnum::MIN_NIGHTS->value,
            ListingSettingEnum::MAX_NIGHTS->value,
        ]);
        $minNights = $settings[ListingSettingEnum::MIN_NIGHTS->value]->value 
            ?? ListingSetting::SETTING_DEFAULTS[ListingSettingEnum::MIN_NIGHTS->value];

        $maxNights = $settings[ListingSettingEnum::MAX_NIGHTS->value]->value 
            ?? ListingSetting::SETTING_DEFAULTS[ListingSettingEnum::MAX_NIGHTS->value];

        return [
            'min' => $minNights,
            'max' => $maxNights,
            'valid' => $numOfNights >= $minNights && $numOfNights <= $maxNights,
        ];
    }

    public function getSetting(string $name)
    {
        return $this->settings()->firstWhere('name', $name);
    }

    private function getSettings(array $names)
    {
        return $this->settings()->whereIn('name', $names)->get()->keyBy('name');
    }

    public function scopeFilter(Builder $query, Request $request)
    {
        return $query
                ->when($request->input('query'), function ($query, $search) {
                        $query->where('name', 'like', '%' . $search . '%')
                            ->orWhere('description', 'like', '%' . $search . '%');
                })
                ->when($request->input('propertyType'), fn ($query, $propertyType) => $query->where('propertyType', $propertyType))
                ->when($request->input('spaceType'), fn ($query, $spaceType) => $query->where('spaceType', $spaceType))
                ->when($request->input('city'), fn ($query, $city) => $query->where('city', $city))
                ->when($request->input('state'), fn ($query, $state) => $query->where('state', $state))
                ->when($request->input('country'), fn ($query, $country) => $query->where('country', $country))
                // ->when($request->input('minPrice'), fn ($query, $minPrice) => $query->where('price', '>=', $minPrice))
                // ->when($request->input('maxPrice'), fn ($query, $maxPrice) => $query->where('price', '<=', $maxPrice))
                // ->dd()
                ->when($request->input('facilities'), fn ($query, $facilities) => $query->whereHas('facilities', fn ($query) => $query->whereIn('id', $facilities)));
    }

    public function getIsFavouriteAttribute(): bool
    {
        return $this->favourited_by_count > 0;
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'revieweeId')
            ->where('status', 'published');
    }

    public function getRatingAttribute(): float
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function getReviewCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    public function loadSettings(array $keys): array
    {
        $settings = $this->settings()
            ->whereIn('name', $keys)
            ->get(['name', 'value'])
            ->toArray();
        
        if (empty($settings)) {
            return array_combine($keys, array_fill(0, count($keys), null));
        }

        return self::formatData($settings);
    }

    protected static function formatData(array $data): array
    {
        $formatted = [];
        foreach ($data as $item) {
            $key = $item['name'];

            if (!array_key_exists($key, self::SETTINGS_FORMATTERS)) {
                $formatted[$key] = $item['value'];
                continue;
            }
            $formatter = self::SETTINGS_FORMATTERS[$key];
            $formatted[$key] = $formatter($item['value']);
        }
        return $formatted;
    }

    
    public function toSearchableArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'propertyType' => $this->propertyType,
            'spaceType' => $this->spaceType,
            'description' => $this->description ?? '',
            'host_id' => $this->host_id,
            'propertyNumber' => $this->propertyNumber,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'postalCode' => $this->postalCode,
            'country' => $this->country,
            // 'latitude' => $this->latitude ?? 0.0,
            // 'longitude' => $this->longitude ?? 0.0,
            'status' => $this->status,
            'maxGuests' => $this->maxGuests ?? 0,
            'bedrooms' => $this->bedrooms ?? 0,
            'beds' => $this->beds ?? 1,
            'bathrooms' => $this->bathrooms ?? 1,
            'price' => (float)$this->price ?? 0.0,
            'year_built' => (int)$this->year_built ?? 0,
            'floor_count' => (int)$this->floor_count ?? 0,
            'floor_number' => (int)$this->floor_number ?? 0,
            'facilities' => $this->facilities()->pluck('name'),
            'tags' => $this->tags()->pluck('name'),
            'availability' => $this->futureAvailability()->get(['date', 'available'])->toArray(),
            'prices' => $this->loadSettings(ListingPrices::values()),
            'bookingRules' => $this->loadSettings(BookingRules::values()),
            'descriptions' => $this->loadSettings(DescriptionSettings::values()),
            'locationSharing' => $this->loadSettings(LocationSharing::values()),
            'locationFeatures' => $this->loadSettings(LocationFeatures::values()),
            'scenicViews' => $this->loadSettings(ScenicViews::values()),
            'houseRules' => $this->loadSettings(HouseRulesSettings::values()),
            'safetyConsiderations' => $this->loadSettings(SafetyConsiderations::values()),
            'safetyDevices' => $this->loadSettings(SafetyDevices::values()),
            'safetyPropertyInfo' => $this->loadSettings(SafetyPropertyInfo::values()),
            'locationSettings' => $this->loadSettings(LocationSettings::values()),
            'otherSettings' => $this->loadSettings(ListingSettingEnum2::values()),
            'rating' => $this->getRatingAttribute(),
            'created_at' => $this->created_at->timestamp,
        ];
    }
}
