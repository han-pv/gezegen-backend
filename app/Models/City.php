<?php

namespace App\Models;

use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    // No $fillable here: we always set fields one by one ($city->name = ...),
    // so we never use City::create($request->all()).

    /**
     * Turn database values into the right PHP types.
     */
    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public function airports(): HasMany
    {
        return $this->hasMany(Airport::class);
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
