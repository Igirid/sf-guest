<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
    }

    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('view bookings');
    }

    public function view(User $user, Booking $booking)
    {
        return $user->id === $booking->user_id;
    }

    public function cancel(User $user, Booking $booking)
    {
        return $user->id === $booking->user_id && $booking->check_in_date->isFuture();
    }
}
