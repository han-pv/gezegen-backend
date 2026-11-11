<?php

namespace Database\Factories;

use App\Models\Hotel;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'rating' => fake()->numberBetween(1, 5),
            'body' => fake()->sentence(12),
        ];
    }
}
