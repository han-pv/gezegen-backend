<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Database\Factories\FlightFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flight extends Model
{
    /** @use HasFactory<FlightFactory> */
    use HasFactory, Trashable;

    protected function casts(): array
    {
        return [
            'departs_at' => 'datetime',
            'arrives_at' => 'datetime',
            'price' => 'decimal:2',
            'seats_total' => 'integer',
            'seats_left' => 'integer',
        ];
    }

    // withTrashed(): an old booking must still show its airports when an airport is in the trash.
    public function fromAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'from_airport_id')->withTrashed();
    }

    public function toAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'to_airport_id')->withTrashed();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function hasDeparted(): bool
    {
        return $this->departs_at->isPast();
    }

    public function durationMinutes(): int
    {
        return (int) abs($this->departs_at->diffInMinutes($this->arrives_at));
    }

    public function bookedSeats(): int
    {
        return $this->seats_total - $this->seats_left;
    }

    /**
     * Does a pending or confirmed booking still hold seats on a flight that has not left?
     * Such a flight cannot be put in the trash.
     */
    public function hasActiveBookings(): bool
    {
        return ! $this->hasDeparted()
            && $this->bookings()->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])->exists();
    }

    /**
     * Is any booking (even one in the trash) tied to this flight? Then it cannot be deleted for good.
     */
    public function hasAnyBookings(): bool
    {
        return $this->bookings()->withTrashed()->exists();
    }
}
