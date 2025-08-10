<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\HotelBooking;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\DiscountCodeService;
use Illuminate\Support\Facades\Auth;

class DiscountCodeController extends Controller
{
    public function __construct(private readonly DiscountCodeService $discountCodeService) {}

    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'booking_type' => 'required|in:hotel,listing',
        ]);

        $result = $this->discountCodeService->validateCode(
            $validated['code'],
            $validated['amount'],
            $validated['booking_type'],
            Auth::user()
        );

        return response()->json($result);
    }

    public function applyToBooking(Request $request, string $bookingType, string $bookingId): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $booking = match ($bookingType) {
            'hotel' => HotelBooking::findOrFail($bookingId),
            'listing' => Booking::findOrFail($bookingId),
            default => abort(400, 'Invalid booking type'),
        };

        if ($booking->user_id !== Auth::id()) {
            return response()->json([
                'message' => 'Unauthorized to apply discount to this booking'
            ], 403);
        }

        $amount = $booking->total_price + ($booking->discount ?? 0);

        $validation = $this->discountCodeService->validateCode(
            $validated['code'],
            $amount,
            $bookingType,
            Auth::user()
        );

        if (!$validation['valid']) {
            return response()->json($validation, 400);
        }

        $usage = $this->discountCodeService->applyDiscount(
            $booking,
            $validation['discount_code'],
            $amount
        );

        return response()->json([
            'message' => 'Discount applied successfully',
            'discount_amount' => $usage->discount_amount,
            'total_price' => $booking->total_price,
        ]);
    }
}
