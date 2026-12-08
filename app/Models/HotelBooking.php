<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Carbon\CarbonImmutable;
use Database\Factories\HotelBookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelBooking extends Model
{
    /** @use HasFactory<HotelBookingFactory> */
    use HasFactory, Trashable;

    // ======================================================================
    //  RULES - change the numbers here, nowhere else.
    // ======================================================================

    /** A new booking must be paid within this many minutes, or it is cancelled and the rooms are free again. */
    public const PAYMENT_TIMEOUT_MINUTES = 5;

    /** Cancelled MORE than this many hours before check-in: the customer gets all the money back. */
    public const FULL_REFUND_HOURS_BEFORE_CHECK_IN = 24;

    /** Cancelled this many hours before check-in or later: the company keeps this percent of the price. */
    public const LATE_CANCELLATION_FEE_PERCENT = 40;

    /** Most rooms in one booking. */
    public const MAX_ROOMS = 5;

    /** Longest stay. */
    public const MAX_NIGHTS = 30;

    /** How far ahead check-in may be. */
    public const MAX_DAYS_AHEAD = 365;

    /** Hotel times (app timezone). Check-in time is used for the refund rule. */
    public const CHECK_IN_TIME = '14:00';

    public const CHECK_OUT_TIME = '12:00';

    // ======================================================================

    public const STATUS_PENDING = 'pending';       // made, rooms are held, waiting for /pay
    public const STATUS_CONFIRMED = 'confirmed';   // paid
    public const STATUS_CANCELLED = 'cancelled';

    public const REASON_CUSTOMER = 'customer';
    public const REASON_STAFF = 'staff';
    public const REASON_PAYMENT_TIMEOUT = 'payment_timeout';

    public const REFUND_PAID = 'paid';             // only a record: no real money moves

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'nights' => 'integer',
            'rooms_count' => 'integer',
            'guests_count' => 'integer',
            'price_per_night' => 'decimal:2',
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

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    /**
     * Bookings that hold rooms: pending or confirmed.
     */
    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED]);
    }

    /**
     * Stays that share at least one night with [$checkIn, $checkOut). The check-out day is not a night.
     */
    public function scopeOverlapping(Builder $query, string $checkIn, string $checkOut): Builder
    {
        return $query->where('check_in', '<', $checkOut)->where('check_out', '>', $checkIn);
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

    public function isPaymentExpired(): bool
    {
        return $this->isPending() && $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function canBePaid(): bool
    {
        return $this->isPending() && ! $this->isPaymentExpired();
    }

    /** The moment the guest may arrive: check_in date at CHECK_IN_TIME. */
    public function checkInAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->check_in->toDateString().' '.self::CHECK_IN_TIME);
    }

    public function checkOutAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->check_out->toDateString().' '.self::CHECK_OUT_TIME);
    }

    /** The stay is over. */
    public function hasEnded(): bool
    {
        return $this->checkOutAt()->isPast();
    }

    /**
     * Only a cancelled booking, or a stay that is over, may be put in the trash.
     */
    public function isDeletable(): bool
    {
        return $this->isCancelled() || $this->hasEnded();
    }

    /**
     * What would happen to the money if this booking were cancelled right now?
     * Staff: everything back. Customer more than FULL_REFUND_HOURS_BEFORE_CHECK_IN hours before check-in: everything back.
     * Later: the company keeps LATE_CANCELLATION_FEE_PERCENT percent.
     *
     * @return array{cancellation_fee: float, refund_amount: float}
     */
    public function refundIfCancelledNow(bool $byStaff = false): array
    {
        $total = (float) $this->total_price;
        $secondsLeft = $this->checkInAt()->getTimestamp() - now()->getTimestamp();

        $free = $byStaff || $secondsLeft > self::FULL_REFUND_HOURS_BEFORE_CHECK_IN * 3600;
        $fee = $free ? 0.0 : round($total * self::LATE_CANCELLATION_FEE_PERCENT / 100, 2);

        return [
            'cancellation_fee' => $fee,
            'refund_amount' => round($total - $fee, 2),
        ];
    }
}
