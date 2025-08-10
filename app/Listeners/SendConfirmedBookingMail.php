<?php

namespace App\Listeners;

use Exception;
use App\Events\ConfirmedBooking;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendConfirmedBookingMail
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
    public function handle(ConfirmedBooking $event): void
    {
        $response = Http::timeout(60)->post(
            config('email.urls.confirmed'),
            [
                "subject" => "Booking Confirmed for {$event->booking?->listing?->name}",
                "recipient_addresses" => [
                    $event->booking?->guest?->email
                    // "misscynthiaokejeh@gmail.com"
                ],
                'booking_id' => $event->booking?->id,
                // "recipient_ids": [],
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
