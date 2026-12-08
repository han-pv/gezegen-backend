<?php

namespace App\Models;

use Database\Factories\HotelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Hotel extends Model
{
    /** @use HasFactory<HotelFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'stars' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'rating_avg' => 'float',
            'reviews_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(HotelImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function hotelBookings(): HasMany
    {
        return $this->hasMany(HotelBooking::class);
    }

    /** Has anybody ever booked this hotel (also in the trash)? Then it cannot be deleted, only hidden. */
    public function hasAnyBookings(): bool
    {
        return $this->hotelBookings()->withTrashed()->exists();
    }

    /**
     * Recount the average rating and the number of reviews.
     * Replies (parent_id is set) have no rating, so they are not counted.
     */
    public function refreshRating(): void
    {
        $main = $this->reviews()->whereNull('parent_id');

        $this->reviews_count = (clone $main)->count();
        $this->rating_avg = $this->reviews_count > 0 ? round((float) (clone $main)->avg('rating'), 2) : 0;
        $this->save();
    }

    /**
     * Delete the hotel and every file that belongs to it (cover, gallery, review photos).
     */
    public function deleteWithFiles(): void
    {
        $paths = $this->images()->pluck('path')->all();
        $paths = array_merge($paths, $this->rooms()->whereNotNull('image')->pluck('image')->all());

        if ($this->cover_image) {
            $paths[] = $this->cover_image;
        }

        $paths = array_merge($paths, ReviewImage::query()
            ->whereIn('review_id', $this->reviews()->select('id'))
            ->pluck('path')->all());

        $this->delete(); // the database removes the child rows (cascade)

        Storage::disk('public')->delete($paths);
    }
}
