<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Database\Factories\AirportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Airport extends Model
{
    /** @use HasFactory<AirportFactory> */
    use HasFactory, Trashable;

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Is there a flight (not in the trash) that has not left yet and uses this airport?
     * Such an airport cannot be put in the trash.
     */
    public function hasUpcomingFlights(): bool
    {
        return Flight::query()
            ->where('departs_at', '>', now())
            ->where(fn ($q) => $q->where('from_airport_id', $this->id)->orWhere('to_airport_id', $this->id))
            ->exists();
    }

    /**
     * Is any flight (even one in the trash) tied to this airport? Then it cannot be deleted for good.
     */
    public function hasAnyFlights(): bool
    {
        return Flight::withTrashed()
            ->where(fn ($q) => $q->where('from_airport_id', $this->id)->orWhere('to_airport_id', $this->id))
            ->exists();
    }
}
