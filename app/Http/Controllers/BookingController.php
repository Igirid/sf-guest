<?php

namespace App\Http\Controllers;

use App\Models\Booking;

use App\Models\Listing;
use Illuminate\Http\Request;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\BookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Requests\BookingCancelRequest;
use App\Http\Requests\CalculateDiscountRequest;
use App\Http\Requests\InitiateBookingRequest;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{

    public function __construct(private readonly BookingService $bookingService) {}

    public function index(Request $request)
    {
        $bookings = $this->bookingService->fetchBookings(
            $request->query('page', 1),
            $request->query('perPage', 20)
        );
        return response()->json($bookings);
    }

    public function calculateDiscount(Listing $listing, CalculateDiscountRequest $request): JsonResponse
    {
        $result = $this->bookingService->calculateDiscount($listing, $request->validated(), Auth::user());
        return response()->json($result);
    }

    public function initiateBooking(Listing $listing, InitiateBookingRequest $request): JsonResponse
    {
        $result = $this->bookingService->initiateBooking($listing, $request, Auth::user());
        return response()->json($result, 200);
    }
    public function fetchBooking(Booking $booking): JsonResponse
    {
        $result = $this->bookingService->fetchBooking($booking);
        return response()->json($result, 200);
    }

    public function completeBooking(Booking $booking, string $reference): JsonResponse
    {
        $booking = $this->bookingService->completeBooking($booking, $reference);
        return response()->json(new BookingResource($booking), 200);
    }

    public function cancelBooking(Booking $booking, BookingCancelRequest $request): JsonResponse
    {
        $booking = $this->bookingService->cancelBooking($booking);
        return response()->json(new BookingResource($booking), 200);
    }
}
