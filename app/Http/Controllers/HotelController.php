<?php

namespace App\Http\Controllers;


use App\Models\Hotel;
use App\Models\HotelBooking;
use Illuminate\Http\Request;
use App\Services\HotelService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\CreatePaymentRequest;
use App\Http\Requests\Hotels\PrebookRequest;
use App\Http\Requests\Hotels\HotelGeoRequest;
use App\Http\Requests\Hotels\HotelPageRequest;
use App\Http\Requests\Hotels\HotelRegionRequest;
use App\Http\Requests\Hotels\HotelSearchRequest;
use App\Http\Requests\Hotels\StartBookingRequest;
use App\Http\Requests\Hotels\BeforePrebookRequest;
use App\Http\Requests\Hotels\CreateBookingRequest;
use App\Http\Requests\Hotels\HotelFavouriteRequest;

class HotelController extends Controller
{

    public function __construct(private readonly HotelService $hotelService)
    {
        ini_set('max_execution_time', 3600);
        set_time_limit(3600);
    }

    public function index(Request $request)
    {
        return $this->hotelService->fetchHotels(
            $request
        );
    }
    public function searchHotels(Request $request)
    {
        return $this->hotelService->searchHotels(
            $request
        );
    }
    public function regions(Request $request)
    {
        return $this->hotelService->fetchRegions(
            $request
        );
    }
    public function fetchHotel(Request $request, $id)
    {
        return $this->hotelService->fetchHotel(
            $request,
            $id
        );
    }
    public function search(HotelSearchRequest $request)
    {
        return $this->hotelService->search(
            $request
        );
    }

    public function searchRegions(HotelRegionRequest $request)
    {
        return $this->hotelService->searchRegions(
            $request
        );
    }
    public function geo(HotelGeoRequest $request)
    {
        return $this->hotelService->geo(
            $request
        );
    }
    public function geoNearby(HotelGeoRequest $request)
    {
        return $this->hotelService->nearbyTopRated(
            $request
        );
    }
    public function filterCached(HotelGeoRequest $request)
    {
        $response = $this->geo($request);
        $hotels = $response['data']['hotels'] ?? [];
        return $this->hotelService->filterCachedHotelsByProximity($hotels, 52.517036, 13.38886, 3000);
    }

    public function hotelPage(HotelPageRequest $request)
    {
        return $this->hotelService->hotelPage($request);
    }
    public function prebook(PrebookRequest $request)
    {
        $available = $this->hotelService->prebook($request);
        return $available;
    }
    public function partnerId(BeforePrebookRequest $request)
    {
        $available = $this->hotelService->partnerId($request);
        return $available;
    }
    public function serpPrebook(PrebookRequest $request)
    {
        $available = $this->hotelService->serpPrebook($request);
        return $available;
    }
    public function createBooking(CreateBookingRequest $request)
    {
        $hotelBooking = $this->hotelService->createBooking($request);
        return $hotelBooking;
    }
    public function createPayment(CreatePaymentRequest $request, HotelBooking $hotelBooking)
    {
        $hotelBooking = $this->hotelService->createPayment($request, $hotelBooking);
        return $hotelBooking;
    }
    public function viewLogs(Request $request)
    {
        return $this->hotelService->viewLogs($request);
    }
    public function startBooking(StartBookingRequest $request, HotelBooking $hotelBooking)
    {
        return $this
            ->hotelService
            ->startBooking($request);
    }
    public function toggleFavourite(HotelFavouriteRequest $request)
    {
        $this->hotelService->toggleFavourite($request);
        return response()->json(['message' => 'Favourite status updated']);
    }

    public function fetchFavourites(Request $request)
    {
        return $this->hotelService->fetchFavourites(Auth::user(), $request);
    }
    public function cancelBooking(HotelBooking $hotelBooking)
    {
        return $this->hotelService->cancelBooking($hotelBooking);
    }
    public function checkBooking(Request $request, HotelBooking $hotelBooking)
    {
        return $hotelBooking;
    }
    public function bookingWebhook(Request $request)
    {
        $data = $request->data;
        $sign = $request->signature;
        if ($this->hotelService->verify(
            config('egt.b2b.api_key'),
            $sign['token'],
            $sign['timestamp'],
            $sign['signature']
        )) {
            $booking = $this->hotelService->updateBookingStatus($data);
            return $booking;
        }
        return response()->json('Unverified', 500);
        # code...
    }

    public function fetchHotelReviews(Request $request, $id)
    {
        return $this->hotelService->fetchHotelReviews($id);
    }

    public function retrieveBookings(Request $request)
    {
        return $this->hotelService->retrieveBookings($request);
    }

    public function filterHotels(Request $request)
    {
        return $this->hotelService->filterHotels($request);
    }
}
