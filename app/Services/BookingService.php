<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\Flight;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everything that changes a booking or the seats of a flight lives here, so the API, the admin panel
 * and the scheduled command all follow the same rules. The numbers (5 minutes, 24 hours, 40 percent)
 * are constants at the top of App\Models\Booking.
 *
 * Seats: flights.seats_left goes down when a booking is made and up again when it is cancelled.
 * Every change runs in a transaction and locks the flight row, so two buyers cannot take the last seat together.
 */
class BookingService
{
    /**
     * Make a booking for $user. It starts as "pending": the seats are held, the customer has
     * Booking::PAYMENT_TIMEOUT_MINUTES minutes to call /pay.
     *
     * @param  array<int, array{full_name: string, passport_number: string, birth_date: string}>  $passengers
     *
     * @throws BookingException
     */
    public function create(User $user, int $flightId, array $passengers): Booking
    {
        return DB::transaction(function () use ($user, $flightId, $passengers) {
            // Lock the flight row until this transaction ends (a flight in the trash is not found).
            $flight = Flight::query()->lockForUpdate()->find($flightId);

            if ($flight === null || $flight->departs_at->isPast()) {
                throw new BookingException('This flight is not available.', 'flight_unavailable');
            }

            $count = count($passengers);

            if ($flight->seats_left < $count) {
                throw new BookingException('Not enough seats left on this flight.', 'not_enough_seats');
            }

            $flight->seats_left -= $count;
            $flight->save();

            $pricePerPassenger = (float) $flight->price;

            $booking = new Booking();
            $booking->code = $this->newCode();
            $booking->user_id = $user->id;
            $booking->flight_id = $flight->id;
            $booking->passengers_count = $count;
            $booking->price_per_passenger = $pricePerPassenger;   // a copy: the flight price may change later
            $booking->total_price = round($pricePerPassenger * $count, 2);
            $booking->status = Booking::STATUS_PENDING;
            $booking->expires_at = now()->addMinutes(Booking::PAYMENT_TIMEOUT_MINUTES);
            $booking->save();

            foreach ($passengers as $row) {
                $passenger = new BookingPassenger();
                $passenger->booking_id = $booking->id;
                $passenger->full_name = $row['full_name'];
                $passenger->passport_number = strtoupper($row['passport_number']);
                $passenger->birth_date = $row['birth_date'];
                $passenger->save();
            }

            return $booking;
        });
    }

    /**
     * The "Buy" button. There is no real payment: calling this is the payment.
     * Too late (the payment time is over): the booking is cancelled, the seats go back, and an exception is thrown.
     *
     * @throws BookingException
     */
    public function pay(Booking $booking): Booking
    {
        $timedOut = false;

        $booking = DB::transaction(function () use ($booking, &$timedOut) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->isConfirmed()) {
                throw new BookingException('This booking is already paid.', 'already_paid');
            }

            // Cancelled by the scheduler a moment ago (or by the customer / staff earlier)
            if ($booking->isCancelled()) {
                if ($booking->cancel_reason === Booking::REASON_PAYMENT_TIMEOUT) {
                    $timedOut = true;

                    return $booking;
                }

                throw new BookingException('This booking is cancelled.', 'booking_cancelled');
            }

            // Pending, but the time is over and the scheduler did not come yet: cancel it now
            if ($booking->isPaymentExpired()) {
                $this->cancelLocked($booking, Booking::REASON_PAYMENT_TIMEOUT);
                $timedOut = true;

                return $booking;
            }

            $booking->status = Booking::STATUS_CONFIRMED;
            $booking->paid_at = now();
            $booking->expires_at = null;
            $booking->save();

            return $booking;
        });

        if ($timedOut) {
            throw new BookingException(
                'Time is up: the payment was not made within '.Booking::PAYMENT_TIMEOUT_MINUTES.' minutes, so the booking was cancelled. Please make a new booking.',
                'payment_expired'
            );
        }

        return $booking;
    }

    /**
     * Cancel a booking. $admin = the staff member who does it (null = the customer).
     * Money: see Booking::refundIfCancelledNow(). Staff always gives everything back.
     *
     * @throws BookingException
     */
    public function cancel(Booking $booking, ?Admin $admin = null): Booking
    {
        return DB::transaction(function () use ($booking, $admin) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->isCancelled()) {
                throw new BookingException('This booking is already cancelled.', 'already_cancelled');
            }

            $this->cancelLocked($booking, $admin ? Booking::REASON_STAFF : Booking::REASON_CUSTOMER, $admin);

            return $booking;
        });
    }

    /**
     * Cancel every pending booking whose payment time is over. Returns how many were cancelled.
     * Runs every minute (scheduler) and also right before the admin lists and the customer's list are shown.
     */
    public function expireDue(): int
    {
        $ids = Booking::query()
            ->where('status', Booking::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->pluck('id');

        $cancelled = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$cancelled) {
                $booking = Booking::query()->lockForUpdate()->find($id);

                if ($booking !== null && $booking->isPaymentExpired()) {
                    $this->cancelLocked($booking, Booking::REASON_PAYMENT_TIMEOUT);
                    $cancelled++;
                }
            });
        }

        return $cancelled;
    }

    /**
     * Do the cancelling. The booking row must already be locked, inside a transaction.
     */
    private function cancelLocked(Booking $booking, string $reason, ?Admin $admin = null): void
    {
        $flight = Flight::withTrashed()->lockForUpdate()->find($booking->flight_id);
        $booking->setRelation('flight', $flight);

        $wasPaid = $booking->isConfirmed();

        $booking->status = Booking::STATUS_CANCELLED;
        $booking->cancel_reason = $reason;
        $booking->cancelled_at = now();
        $booking->cancelled_by_admin_id = $admin?->id;
        $booking->expires_at = null;

        // Money only moves for a booking that was paid. Nothing was paid for a pending one.
        if ($wasPaid) {
            $money = $booking->refundIfCancelledNow(byStaff: $reason === Booking::REASON_STAFF);

            $booking->cancellation_fee = $money['cancellation_fee'];
            $booking->refund_amount = $money['refund_amount'];
            $booking->refund_status = Booking::REFUND_PAID;
        }

        $booking->save();

        // The seats go back, but only when the flight has not left yet.
        if ($flight !== null && $flight->departs_at->isFuture()) {
            $flight->seats_left = min($flight->seats_total, $flight->seats_left + $booking->passengers_count);
            $flight->save();
        }
    }

    /**
     * A unique booking code like GZ-7K3M9Q (no 0, O, 1, I: they are easy to mix up).
     */
    private function newCode(): string
    {
        do {
            $code = 'GZ-'.collect(str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'))->random(6)->implode('');
        } while (Booking::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
