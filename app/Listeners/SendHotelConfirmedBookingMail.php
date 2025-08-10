<?php

namespace App\Listeners;

use Exception;
use App\Events\ConfirmedBooking;
use Illuminate\Support\Facades\Http;
use App\Events\ConfirmedHotelBooking;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Services\HotelService;
use Illuminate\Http\Request;

class SendHotelConfirmedBookingMail
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ConfirmedHotelBooking $event): void
    {
        // Resolve HotelService from the container
        $hotelService = app(HotelService::class);
        $hotelId = $event->booking?->hotel_id;
        $hotelName = null;
        if ($hotelId) {
            // Create a synthetic Request (empty, as fetchHotel only needs id)
            $request = new Request();
            $result = $hotelService->fetchHotel($request, $hotelId);
            if (is_array($result) && isset($result['data']['name'])) {
                $hotelName = $result['data']['name'];
            }
        }
        // Fallback to listing name if not found
        $hotelName = $hotelName ?: $event->booking?->listing?->name;
        $response = Http::timeout(60)->post(
            config('email.urls.confirmed'),
            [
                "subject" => "Hotel Booking for {$hotelName}",
                "recipient_addresses" => [
                    $event->booking?->guest?->email
                ],
                // 'content' => $event->booking->toJson(),
                // "recipient_ids": [],
                'booking_id' => $event->booking?->id,
                "from" => "hello@stayfindar.com"
            ]
        );
        if ($response->failed()) {
            throw new Exception(
                $response->reason(),
                $response->getStatusCode()
            );
        }
    }
}
