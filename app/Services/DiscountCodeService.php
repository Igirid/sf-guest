<?php

namespace App\Services;

use App\Models\User;
use App\Models\Booking;
use App\Models\DiscountCode;
use App\Models\HotelBooking;
use App\Models\DiscountCodeUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class DiscountCodeService
{
    public function validateCode(string $code, float $amount, string $bookingType, ?User $user = null): array
    {
        $discountCode = DiscountCode::where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$discountCode) {
            return [
                'valid' => false,
                'message' => 'Invalid discount code',
            ];
        }

        if (!$discountCode->isValid()) {
            return [
                'valid' => false,
                'message' => 'Discount code has expired or reached maximum usage',
            ];
        }

        if ($discountCode->applicable_type !== 'all' && $discountCode->applicable_type !== $bookingType) {
            return [
                'valid' => false,
                'message' => 'Discount code not applicable for this booking type',
            ];
        }

        if ($discountCode->min_booking_amount > 0 && $amount < $discountCode->min_booking_amount) {
            return [
                'valid' => false,
                'message' => "Minimum booking amount of {$discountCode->min_booking_amount} required",
            ];
        }

        $discountAmount = $discountCode->calculateDiscount($amount);

        return [
            'valid' => true,
            'discount_amount' => $discountAmount,
            'discount_code' => $discountCode,
        ];
    }

    public function applyDiscount(Model $booking, DiscountCode $discountCode, float $amount): DiscountCodeUsage
    {
        return DB::transaction(function () use ($booking, $discountCode, $amount) {
            $discountAmount = $discountCode->calculateDiscount($amount);

            $usage = new DiscountCodeUsage([
                'discount_code_id' => $discountCode->id,
                'user_id' => $booking->user_id,
                'booking_type' => $booking instanceof HotelBooking ? 'hotel' : 'listing',
                'booking_id' => $booking->id,
                'amount_before_discount' => $amount,
                'discount_amount' => $discountAmount,
            ]);
            $usage->save();

            $discountCode->increment('times_used');

            if ($booking instanceof HotelBooking) {
                $booking->update([
                    'discount' => $discountAmount,
                    'total_price' => $amount - $discountAmount,
                ]);
            } else {
                $booking->update([
                    'discount' => $discountAmount,
                    'total_price' => $amount - $discountAmount,
                ]);
            }

            return $usage;
        });
    }
}
