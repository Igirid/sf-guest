<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use Illuminate\Http\Request;
use App\Services\CheckInService;
use App\Http\Requests\CheckInRequest;

use App\Http\Requests\CheckOutRequest;
use App\Http\Requests\VerifyOTPRequest;
use App\Http\Requests\MediaUploadRequest;
use App\Services\IdentityVerificationService;

class CheckInController extends Controller
{
    //
    public function __construct(
        private readonly CheckInService $checkInService,
        private readonly IdentityVerificationService $identityVerificationService
    ) {}

    public function checkIn(CheckInRequest $checkInRequest)
    {
        $data = $checkInRequest->validated();

        $checkIn = $this->checkInService->checkIn($data);

        return response()->json($checkIn);
    }
    public function verifyCheckInOtp(VerifyOTPRequest $verifyOTPRequest, CheckIn $checkIn)
    {
        $data = $verifyOTPRequest->validated();

        $checkIn = $this->checkInService->verifyOtp($checkIn, $data);

        return response()->json($checkIn);
    }
    public function uploadCheckInPhotoVerification(MediaUploadRequest $mediaUploadRequest, CheckIn $checkIn)
    {
        $data = $mediaUploadRequest->validated();

        $checkIn = $this->identityVerificationService->uploadPhotoId($checkIn, $data);

        return response()->json($checkIn);
    }
    public function checkOut(CheckOutRequest $checkOutRequest)
    {
        $data = $checkOutRequest->validated();

        $checkOut = $this->checkInService->checkOut($data);

        return response()->json($checkOut);
    }

    public function initiateDepositRefund(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'guest_id' => 'required|exists:users,id',
        ]);

        $checkIn = CheckIn::where('booking_id', $request->booking_id)->first();

        if ($checkIn && $checkIn->checked_in) {
            return response()->json(['message' => 'Guest has already checked in.'], 400);
        }

        $checkIn = CheckIn::updateOrCreate(
            ['booking_id' => $request->booking_id],
            ['guest_id' => $request->guest_id, 'checked_in' => true]
        );

        return response()->json(['message' => 'Check-in confirmed!', 'data' => $checkIn]);
    }
}
