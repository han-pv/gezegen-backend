<?php

namespace App\Policies;

use App\Models\HotelBooking;
use App\Models\User;

/**
 * A customer sees and changes only their own hotel bookings.
 */
class HotelBookingPolicy
{
    public function view(User $user, HotelBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function pay(User $user, HotelBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function cancel(User $user, HotelBooking $booking): bool
    {
        return $booking->user_id === $user->id;
    }
}
