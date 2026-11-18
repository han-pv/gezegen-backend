<?php

namespace Database\Factories;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Flight>
 */
class FlightFactory extends Factory
{
    public function definition(): array
    {
        $departs = now()->addDays(fake()->numberBetween(3, 20))->setTime(10, 0);

        return [
            'from_airport_id' => Airport::factory(),
            'to_airport_id' => Airport::factory(),
            'airline' => fake()->randomElement(['Turkmenistan Airlines', 'Turkish Airlines', 'Fly Gezegen']),
            'flight_number' => 'GZ'.fake()->numberBetween(100, 999),
            'departs_at' => $departs,
            'arrives_at' => $departs->copy()->addHours(3),
            'price' => 200,
            'seats_total' => 100,
            'seats_left' => 100,
        ];
    }

    /**
     * A flight that already left.
     */
    public function departed(): static
    {
        return $this->state(fn () => [
            'departs_at' => now()->subDay()->setTime(10, 0),
            'arrives_at' => now()->subDay()->setTime(13, 0),
        ]);
    }
}
