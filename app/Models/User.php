<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Delete the user and everything that belongs to this user:
     * tokens, avatar file, reviews and replies (database cascade) and their photo files.
     * Replies of OTHER users under this user's reviews go too (they lose their parent).
     * The rating of every affected hotel is recalculated.
     */
    public function deleteWithFiles(): void
    {
        $ownReviewIds = $this->reviews()->pluck('id');

        // Own reviews + replies of other people under them
        $reviewIds = Review::query()
            ->whereIn('id', $ownReviewIds)
            ->orWhereIn('parent_id', $ownReviewIds)
            ->pluck('id');

        $paths = ReviewImage::query()->whereIn('review_id', $reviewIds)->pluck('path')->all();

        if ($this->avatar) {
            $paths[] = $this->avatar;
        }

        $hotelIds = Review::query()->whereIn('id', $reviewIds)->pluck('hotel_id')->unique();

        $this->tokens()->delete();  // no foreign key on this table, so we delete by hand
        $this->delete();            // reviews, replies and image rows go with it (cascade)

        Storage::disk('public')->delete($paths);

        Hotel::query()->whereIn('id', $hotelIds)->get()->each->refreshRating();
    }
}
