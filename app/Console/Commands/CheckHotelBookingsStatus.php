<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\HotelService;

class CheckHotelBookingsStatus extends Command
{
    protected $signature = 'hotel:check-bookings-status';
    protected $description = 'Check HotelBookings with STARTED status and update them if percent is 100';


    public function __construct(private HotelService $hotelService)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->info('Checking HotelBookings status...');
        $this->hotelService->checkBookingsStatus();
        $this->info('Done.');
    }
}
