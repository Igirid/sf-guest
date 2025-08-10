<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\PropertiesController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\DiscountCodeController;
use App\Http\Middleware\OptionalAuth;


Route::group([
    'prefix' => 'bookings',
    'middleware' => [OptionalAuth::class]
], function () {
    Route::post('{listing}/calculate-discount', [BookingController::class, 'calculateDiscount']);
    Route::post('{listing}/initiate', [BookingController::class, 'initiateBooking']);
});

Route::group([
    'prefix' => 'bookings',
    'middleware' => 'auth:api',

], function () {
    Route::get('/', [BookingController::class, 'index']);
    Route::post('{booking}/{reference}', [BookingController::class, 'completeBooking']);
    Route::put('/{booking}/cancel', [BookingController::class, 'cancelBooking']);
    Route::put('/hotel/{booking}/cancel', [BookingController::class, 'hotelBookingCancel']);
    Route::get('/{booking}', [BookingController::class, 'fetchBooking']);
});

Route::group([
    'prefix' => 'properties',
], function () {
    Route::get('/', [PropertiesController::class, 'index']);
    Route::get('search', [PropertiesController::class, 'search']);

    Route::group([
        'middleware' => 'auth:api',
    ], function () {
        Route::put('/{listing}/favourite', [PropertiesController::class, 'toggleFavourite']);
        Route::get('/favourites', [PropertiesController::class, 'fetchFavourites']);
    });

    Route::get('/{listing}', [PropertiesController::class, 'show']);
    Route::get('/{host}/same-host', [PropertiesController::class, 'hostProperties']);
});
Route::get('view-logs', [HotelController::class, 'ViewLogs']);
Route::group([
    'prefix' => 'hotels',
], function () {
    Route::get('/', [HotelController::class, 'index']);
    Route::get('/summary-search', [HotelController::class, 'searchHotels']);
    Route::get('/regions', [HotelController::class, 'regions']);
    Route::post('/search', [HotelController::class, 'search']);
    Route::get('/geo-nearby', [HotelController::class, 'geoNearby']);
    Route::post('/geo', [HotelController::class, 'geo']);
    Route::post('/regions', [HotelController::class, 'searchRegions']);
    Route::post('/rates', [HotelController::class, 'hotelPage']);
    Route::get('{id}', [HotelController::class, 'fetchHotel']);
    Route::get('{id}/reviews', [HotelController::class, 'fetchHotelReviews']);
    Route::post('/filter', [HotelController::class, 'filterHotels']);


    Route::group([
        'prefix' => 'favourites',
    ], function () {
        Route::post('/toggle', [HotelController::class, 'toggleFavourite']);
    });

    Route::group([
        'middleware' => [OptionalAuth::class]
    ], function () {
        Route::post('prebook', [HotelController::class, 'prebook']);
        Route::post('partner/id', [HotelController::class, 'partnerId']);
        Route::post('geo/prebook', [HotelController::class, 'serpPrebook']);
        Route::group([
            'prefix' => 'bookings',
        ], function () {
            Route::post('create', [HotelController::class, 'createBooking']);
            Route::post('{hotelBooking}/payment', [HotelController::class, 'createPayment']);
            Route::get('{hotelBooking}/check', [HotelController::class, 'checkBooking']);
            Route::post('start', [HotelController::class, 'startBooking']);
            Route::get('{hotelBooking}/cancel', [HotelController::class, 'cancelBooking']);
            Route::post('webhook', [HotelController::class, 'bookingWebhook']);
            Route::get('retrieve', [HotelController::class, 'retrieveBookings']);
        });
    });
});
Route::group([
    'prefix' => 'damages',
    'middleware' => 'auth:api',

], function () {
    Route::get('/', [DamageReportController::class, 'inde']);
    Route::post('/{damage}', [DamageReportController::class, 'report']);
});
Route::group([
    'prefix' => 'check-ins',
    'middleware' => 'auth:api',

], function () {
    Route::post('/', [CheckInController::class, 'checkIn']);
    Route::post('/{checkIn}/otp/verify', [CheckInController::class, 'verifyCheckInOtp']);
    Route::post('/{checkIn}/photo/verify', [CheckInController::class, 'uploadCheckInPhotoVerification']);
});
Route::group([
    'prefix' => 'check-outs',
    'middleware' => 'auth:api',

], function () {
    Route::post('/', [CheckInController::class, 'checkOut']);
});

Route::group([
    'prefix' => 'cities',
], function () {
    Route::get('/', [PropertiesController::class, 'fetchCities']);
});

Route::group([
    'prefix' => 'discounts',
    'middleware' => 'auth:api',
], function () {
    Route::post('/validate', [DiscountCodeController::class, 'validateCode']);
    Route::post('/{bookingType}/{bookingId}/apply', [DiscountCodeController::class, 'applyToBooking'])
        ->where('bookingType', 'hotel|listing');
});
