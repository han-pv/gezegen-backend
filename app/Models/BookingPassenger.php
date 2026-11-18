<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPassenger extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * "AB123456" -> "*****456". The API never shows the whole passport number.
     */
    public function maskedPassport(): string
    {
        $number = (string) $this->passport_number;

        return str_repeat('*', max(0, strlen($number) - 3)).substr($number, -3);
    }
}
