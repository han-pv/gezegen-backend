<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Review::class, 'parent_id')->oldest();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ReviewImage::class);
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * Delete the review, its replies and their photo files, then refresh the hotel average.
     */
    public function deleteWithFiles(): void
    {
        $hotel = $this->hotel;

        $paths = ReviewImage::query()
            ->whereIn('review_id', Review::query()->where('id', $this->id)->orWhere('parent_id', $this->id)->select('id'))
            ->pluck('path')->all();

        $this->delete(); // replies and image rows go with it (cascade)

        Storage::disk('public')->delete($paths);

        $hotel->refreshRating();
    }
}
