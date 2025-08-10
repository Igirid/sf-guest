<?php

use App\Models\Booking;
use Illuminate\Support\Carbon;
use App\Jobs\ReleasePendingBookings;
use Illuminate\Foundation\Inspiring;
use App\Notifications\CheckInReminder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Notification;
use App\Jobs\RefundCautionDepositJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::call(function () {
    $upcomingBookings = Booking::whereDate('check_in_date', Carbon::tomorrow())->get();

    foreach ($upcomingBookings as $booking) {
        Notification::send($booking->guest, new CheckInReminder($booking));
        Notification::send($booking->host, new CheckInReminder($booking));
    }
})->dailyAt('01:00');
Schedule::call(function () {
    $upcomingBookings = Booking::whereDate('check_in_date', Carbon::now()->addHours(3))->get();

    foreach ($upcomingBookings as $booking) {
        Notification::send($booking->guest, new CheckInReminder($booking));
        Notification::send($booking->host, new CheckInReminder($booking));
    }
})->dailyAt('01:00');

Schedule::job(new ReleasePendingBookings)->everyTenMinutes();
Schedule::job(new RefundCautionDepositJob)->hourly();

Schedule::command('hotel:check-bookings-status')
    ->everyTenMinutes()
    ->withoutOverlapping();
