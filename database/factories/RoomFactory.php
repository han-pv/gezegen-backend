<?php

namespace Database\Factories;

use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            'name' => fake()->randomElement(['Single room', 'Double room', 'Twin room', 'Family room', 'Suite']),
            'description' => fake()->sentence(10),
            'max_guests' => 2,
            'beds' => '1 double bed',
            'size_m2' => 22,
            'price_per_night' => 500,
            'quantity' => 5,
            'is_active' => true,
        ];
    }
}
