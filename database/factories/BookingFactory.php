<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Makes a row only. It does NOT take seats from the flight and has no passengers
 * (the tests that care about seats call the BookingService or the API instead).
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'GZ-'.strtoupper(fake()->unique()->lexify('??????')),
            'user_id' => User::factory(),
            'flight_id' => Flight::factory(),
            'passengers_count' => 1,
            'price_per_passenger' => 200,
            'total_price' => 200,
            'status' => Booking::STATUS_CONFIRMED,
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_PENDING,
            'paid_at' => null,
            'expires_at' => now()->addMinutes(Booking::PAYMENT_TIMEOUT_MINUTES),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_CANCELLED,
            'cancel_reason' => Booking::REASON_CUSTOMER,
            'cancelled_at' => now(),
        ]);
    }
}
