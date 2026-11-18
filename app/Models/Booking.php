<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, Trashable;

    // ======================================================================
    //  RULES - change the numbers here, nowhere else.
    // ======================================================================

    /** A new booking must be paid within this many minutes, or it is cancelled and the seats go back. */
    public const PAYMENT_TIMEOUT_MINUTES = 5;

    /** Cancelled MORE than this many hours before departure: the customer gets all the money back. */
    public const FULL_REFUND_HOURS_BEFORE_DEPARTURE = 24;

    /** Cancelled this many hours before departure or later: the company keeps this percent of the price. */
    public const LATE_CANCELLATION_FEE_PERCENT = 40;

    /** Most passengers in one booking. */
    public const MAX_PASSENGERS = 9;

    // ======================================================================

    public const STATUS_PENDING = 'pending';       // made, seats are held, waiting for /pay
    public const STATUS_CONFIRMED = 'confirmed';   // paid
    public const STATUS_CANCELLED = 'cancelled';

    public const REASON_CUSTOMER = 'customer';
    public const REASON_STAFF = 'staff';
    public const REASON_PAYMENT_TIMEOUT = 'payment_timeout';

    public const REFUND_PAID = 'paid';             // only a record: no real money moves

    protected function casts(): array
    {
        return [
            'passengers_count' => 'integer',
            'price_per_passenger' => 'decimal:2',
            'total_price' => 'decimal:2',
            'cancellation_fee' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // withTrashed(): a booking must still show its flight when the flight is in the trash.
    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class)->withTrashed();
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    /**
     * Bookings that hold seats: pending or confirmed.
     */
    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED]);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Pending and the payment time is over (the scheduler has not cancelled it yet).
     */
    public function isPaymentExpired(): bool
    {
        return $this->isPending() && $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function canBePaid(): bool
    {
        return $this->isPending() && ! $this->isPaymentExpired();
    }

    /**
     * Only a cancelled booking, or a booking of a flight that already left, may be put in the trash.
     * A living booking (pending or confirmed, flight still ahead) must be cancelled first.
     */
    public function isDeletable(): bool
    {
        return $this->isCancelled() || $this->flight->hasDeparted();
    }

    /**
     * What would happen to the money if this booking were cancelled right now?
     *
     * - Cancelled by STAFF: always everything back.
     * - Cancelled by the customer more than FULL_REFUND_HOURS_BEFORE_DEPARTURE hours before departure: everything back.
     * - Later (or after departure): the company keeps LATE_CANCELLATION_FEE_PERCENT percent.
     *
     * @return array{cancellation_fee: float, refund_amount: float}
     */
    public function refundIfCancelledNow(bool $byStaff = false): array
    {
        $total = (float) $this->total_price;
        $secondsLeft = $this->flight->departs_at->getTimestamp() - now()->getTimestamp();

        $free = $byStaff || $secondsLeft > self::FULL_REFUND_HOURS_BEFORE_DEPARTURE * 3600;
        $fee = $free ? 0.0 : round($total * self::LATE_CANCELLATION_FEE_PERCENT / 100, 2);

        return [
            'cancellation_fee' => $fee,
            'refund_amount' => round($total - $fee, 2),
        ];
    }
}
