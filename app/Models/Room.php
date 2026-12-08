<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A room TYPE of a hotel. "quantity" = how many of these rooms the hotel has.
 * Nothing is counted down when a booking is made: free rooms are calculated from the bookings
 * (see roomsLeft), so a cancelled or expired booking frees its rooms without extra work.
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'max_guests' => 'integer',
            'size_m2' => 'integer',
            'price_per_night' => 'decimal:2',
            'quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(HotelBooking::class);
    }

    /**
     * How many rooms of this type are free on EVERY night from $checkIn to $checkOut (Y-m-d, check-out not slept).
     * It looks night by night, so two short stays that do not touch each other do not block each other.
     */
    public function roomsLeft(string $checkIn, string $checkOut): int
    {
        $bookings = $this->bookings()
            ->holding()
            ->overlapping($checkIn, $checkOut)
            ->get(['check_in', 'check_out', 'rooms_count']);

        $busiestNight = 0;
        $night = CarbonImmutable::parse($checkIn);
        $end = CarbonImmutable::parse($checkOut);

        while ($night->lt($end)) {
            $taken = $bookings
                ->filter(fn (HotelBooking $b) => $b->check_in->lte($night) && $b->check_out->gt($night))
                ->sum('rooms_count');

            $busiestNight = max($busiestNight, $taken);
            $night = $night->addDay();
        }

        return max(0, $this->quantity - $busiestNight);
    }

    /** Has this room ever been booked (also in the trash)? Then it cannot be deleted, only hidden. */
    public function hasAnyBookings(): bool
    {
        return $this->bookings()->withTrashed()->exists();
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function deleteWithFile(): void
    {
        $path = $this->image;
        $this->delete();

        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
