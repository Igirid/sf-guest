<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Discount extends Model
{
    /** @use HasFactory<\Database\Factories\DiscountFactory> */
    use HasFactory,SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'type',
        'value',
        'condition',
        'condition_value',
        'start_date',
        'end_date',
        'status',
        'host_id'
    ];

    public $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    public function getDiscountAmount(Listing $listing, int $numOfNights = 1, ?User $guest, ?string $couponCode = null): float
    {
        if ($this->status !== 'ACTIVE') {
            return 0;
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return 0;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return 0;
        }

        if (!$this->isUserEligible($listing, $numOfNights, $guest, $couponCode)) {
            return 0;
        }

        $amount = $numOfNights * $listing->getPrice();

        if ($this->type === DiscountTypeEnum::PERCENTAGE) {
            return $amount * $this->value / 100;
        }

        return $this->value;
    }

    private function isUserEligible(Listing $listing, int $numOfNights, ?User $guest, ?string $couponCode): bool
    {
        $condition = DiscountConditionEnum::from($this->condition);

        return match ($condition) {
            DiscountConditionEnum::NONE => true,
            DiscountConditionEnum::FIRST_BOOKINGS => $this->isFirstBooking($guest),
            DiscountConditionEnum::MINIMUM_NIGHTS => $this->isMinimumNights($numOfNights),
            DiscountConditionEnum::MINIMUM_BOOKING_AMOUNT => $this->isMinimumBookingAmount($numOfNights, $listing),
            DiscountConditionEnum::NTH_BOOKING => $this->isNthBooking($guest),
            DiscountConditionEnum::EVERY_N_BOOKINGS => $this->isEveryNBooking($guest),
            DiscountConditionEnum::FIRST_N_BOOKINGS => $this->isFirstNBookings($guest),
            DiscountConditionEnum::COUPON_CODE => $this->condition_value === $couponCode,
            default => false,
        };
    }

    private function isFirstBooking(?User $guest): bool
    {
        if (!$guest) {
            return false;
        }
        return $guest->bookings()->count() === 0;
    }

    private function isMinimumNights(int $numOfNights): bool
    {
        return $numOfNights >= $this->condition_value;
    }

    private function isMinimumBookingAmount(int $numOfNights, Listing $listing): bool
    {
        return $numOfNights * $listing->getPrice() >= $this->condition_value;
    }

    private function isNthBooking(?User $guest): bool
    {
        if (!$guest) {
            return false;
        }
        return $guest->bookings()->count() + 1 === $this->condition_value;
    }

    private function isEveryNBooking(?User $guest): bool
    {
        if (!$guest) {
            return false;
        }
        return ($guest->bookings()->count() + 1) % $this->condition_value === 0;
    }

    private function isFirstNBookings(?User $guest): bool
    {
        if (!$guest) {
            return false;
        }
        return $guest->bookings()->count() + 1 <= $this->condition_value;
    }
}
