<?php

namespace App\Services;

use App\Enums\CancellationPolicy;
use App\Enums\ListingSetting;
use App\Enums\RefundReasons;
use App\Models\Booking;
use App\Models\Contracts\Refundable;
use App\Models\Refund;

class RefundService
{
    public function recordRefund(Refundable $booking)
    {
        $booking->load('payments', 'guest', 'listing');
        $listing = $booking->listing;
        $cancellationPolicy = $listing->getSetting(ListingSetting::CANCELLATION_POLICY->value);
        $refundAmount = $this->calculateRefund($booking, $cancellationPolicy);

        Refund::create([
            'booking_id' => $booking->id,
            'amount' => $refundAmount,
            'currency' => 'NGN',
            'reason' => RefundReasons::GUEST_CANCELLED->value,
        ]);
    }

    private function calculateRefund(Booking $booking, CancellationPolicy $cancellationPolicy): float
    {
        return match ($cancellationPolicy) {
            CancellationPolicy::FLEXIBLE => $this->calculateFlexibleRefund($booking),
            CancellationPolicy::MODERATE => $this->calculateModerateRefund($booking),
            CancellationPolicy::STRICT => $this->calculateStrictRefund($booking),
            default => 0,
        };
    }

    private function calculateFlexibleRefund(Booking $booking): float
    {
        $hoursBeforeCheckIn = $booking->check_in_date->diffInHours(now());
        $amountToDeduct = $booking->service_charge;
        if ($hoursBeforeCheckIn < 24) {
            $bookingPrice = $booking->listing->getPrice();
            $amountToDeduct = $amountToDeduct + $bookingPrice;
        }
        return $booking->total_price - $amountToDeduct;
    }

    private function calculateModerateRefund(Booking $booking): float
    {
        $daysBeforeCheckIn = $booking->check_in_date->diffInDays(now());
        $amountToDeduct = 0;
        if ($daysBeforeCheckIn >= 5) {
            $amountToDeduct = $booking->service_charge;
            return $booking->total_price - $amountToDeduct;
        }

        if ($daysBeforeCheckIn < 5 && $daysBeforeCheckIn > 2) {
            $bookingCost = $booking->total_price - ($booking->service_charge + ($booking->caution_deposit ?? 0));
            $halfBookingCost = $bookingCost / 2;
            $amountToDeduct = $booking->service_charge + $halfBookingCost;
            return $booking->total_price - $amountToDeduct;
        }

        return $booking->caution_deposit ?? 0;
    }

    private function calculateStrictRefund(Booking $booking): float
    {
        $daysBeforeCheckIn = $booking->check_in_date->diffInDays(now());
        $amountToDeduct = 0;

        $hoursAfterBooking = $booking->created_at->diffInHours(now());

        if ($daysBeforeCheckIn >= 7 && $hoursAfterBooking <= 24) {
            $amountToDeduct = $booking->service_charge;
            return $booking->total_price - $amountToDeduct;
        }

        if ($daysBeforeCheckIn < 7 && $hoursAfterBooking <= 24) {
            $bookingCost = $booking->total_price - ($booking->service_charge + ($booking->caution_deposit ?? 0));
            $halfBookingCost = $bookingCost / 2;
            $amountToDeduct = $booking->service_charge + $halfBookingCost;
            return $booking->total_price - $amountToDeduct;
        }

        return $booking->caution_deposit ?? 0;
    }
}
