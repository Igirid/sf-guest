<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReleasePendingBookings implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Booking::where('status', BookingStatus::PENDING->value)
            ->where('created_at', '<', now()->subMinutes(30))
            ->chunk(function (Booking $booking) {
                $booking->status = BookingStatus::ABANDONED->value;
                $booking->save();
            });
    }
}
