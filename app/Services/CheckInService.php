<?php

namespace App\Services;

use App\Events\ListingRules;
use App\Models\User;
use App\Models\Booking;
use App\Models\CheckIn;
use App\Models\Listing;
use App\Models\CheckOut;

use App\Notifications\IdentityVerificationOTP;
use App\Notifications\IdentityVerificationPhotoId;


class CheckInService extends IdentityVerificationService
{
    public function __construct(private readonly IdentityVerificationService $identityVerificationService) {}


    public function checkIn($data)
    {
        $checkIn = CheckIn::updateOrCreate(
            ['booking_id' => $data['booking_id']],
            ['user_id' => $data['guest_id']],
        );
        if ($checkIn?->booking?->listing?->shouldVerifyWithOTP()) {
            $otp = $this->identityVerificationService->sendOtp($checkIn);
            $checkIn->guest->notify(new IdentityVerificationOTP($otp));
        } elseif ($checkIn?->booking?->listing?->shouldVerifyWithID()) {
            $checkIn->guest->notify(new IdentityVerificationPhotoId());
            # code...
        } else {
            $checkIn->update(['verified' => true]);
            ListingRules::dispatch($checkIn->booking);
            return $checkIn;
        }
    }

    public function checkOut($data)
    {
        return CheckOut::updateOrCreate(
            ['booking_id' => $data['booking_id']],
            ['user_id' => $data['guest_id']]
        );
    }
}
