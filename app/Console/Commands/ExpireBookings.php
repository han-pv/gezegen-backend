<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Cancel pending bookings that were not paid in time and give the seats back';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expireDue();

        $this->info("Cancelled {$count} unpaid booking(s).");

        return self::SUCCESS;
    }
}
