<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use App\Services\HotelBookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Cancel flight and hotel bookings that were not paid in time (seats and rooms become free again)';

    public function handle(BookingService $bookings, HotelBookingService $hotelBookings): int
    {
        $count = $bookings->expireDue();
        $this->info("Cancelled {$count} unpaid booking(s).");

        $hotelCount = $hotelBookings->expireDue();
        $this->info("Cancelled {$hotelCount} unpaid hotel booking(s).");

        return self::SUCCESS;
    }
}
