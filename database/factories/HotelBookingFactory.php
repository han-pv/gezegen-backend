<?php

namespace Database\Factories;

use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Makes a row only (no availability check). Tests that care about free rooms use the HotelBookingService or the API.
 * The default stay: 2 nights, starting in 10 days, 1 room.
 *
 * @extends Factory<HotelBooking>
 */
class HotelBookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'GH-'.strtoupper(fake()->unique()->lexify('??????')),
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'hotel_id' => fn (array $attributes) => Room::query()->find($attributes['room_id'])->hotel_id,
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'nights' => 2,
            'rooms_count' => 1,
            'guests_count' => 2,
            'guest_name' => fake()->name(),
            'price_per_night' => 500,
            'total_price' => 1000,
            'status' => HotelBooking::STATUS_CONFIRMED,
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => HotelBooking::STATUS_PENDING,
            'paid_at' => null,
            'expires_at' => now()->addMinutes(HotelBooking::PAYMENT_TIMEOUT_MINUTES),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => HotelBooking::STATUS_CANCELLED,
            'cancel_reason' => HotelBooking::REASON_CUSTOMER,
            'cancelled_at' => now(),
        ]);
    }
}
