<?php

namespace Database\Seeders;

use App\Models\Hotel;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Two reviews for every active hotel (from two different users), one reply on the first.
     * Rating averages are recalculated at the end.
     */
    public function run(): void
    {
        $users = User::factory()->count(2)->create();

        foreach (Hotel::query()->where('is_active', true)->get() as $hotel) {
            $first = null;

            foreach ($users as $index => $user) {
                $review = new Review();
                $review->hotel_id = $hotel->id;
                $review->user_id = $user->id;
                $review->rating = fake()->numberBetween(3, 5);
                $review->body = fake()->sentence(14);
                $review->save();

                if ($index === 0) {
                    $first = $review;
                }
            }

            $reply = new Review();
            $reply->hotel_id = $hotel->id;
            $reply->user_id = $users[1]->id;
            $reply->parent_id = $first->id;
            $reply->body = 'I agree, we had the same experience.';
            $reply->save();

            $hotel->refreshRating();
        }
    }
}
