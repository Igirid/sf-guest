<?php

namespace App\Listeners;

use Exception;
use App\Events\ListingRules;
use Illuminate\Support\Facades\Http;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendListingRulesMail implements ShouldQueue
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
    public function handle(ListingRules $event): void
    {
        $response = Http::timeout(60)->post(
            config('email.urls.rules'),
            [
                "subject" => "House Rules for {$event->booking?->listing?->name}",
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
