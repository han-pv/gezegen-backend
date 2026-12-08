<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Admin;
use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Everything that changes a hotel booking lives here (API, admin panel and the scheduled command use it).
 * The numbers (5 minutes, 24 hours, 40 percent, 5 rooms, 30 nights) are constants at the top of App\Models\HotelBooking.
 *
 * Free rooms are not stored: they are calculated from the bookings (Room::roomsLeft). To stop two buyers
 * from taking the last room together, the room row is locked while a booking is made.
 */
class HotelBookingService
{
    /**
     * Make a booking. It starts as "pending": the rooms are held, the customer has
     * HotelBooking::PAYMENT_TIMEOUT_MINUTES minutes to call /pay.
     *
     * @param  array{room_id: int, check_in: string, check_out: string, rooms_count: int, guests_count: int, guest_name: string, guest_phone?: ?string}  $data
     *
     * @throws BookingException
     */
    public function create(User $user, array $data): HotelBooking
    {
        $checkIn = CarbonImmutable::parse($data['check_in'])->startOfDay();
        $checkOut = CarbonImmutable::parse($data['check_out'])->startOfDay();
        $nights = (int) $checkIn->diffInDays($checkOut);
        $roomsCount = (int) $data['rooms_count'];
        $guestsCount = (int) $data['guests_count'];

        return DB::transaction(function () use ($user, $data, $checkIn, $checkOut, $nights, $roomsCount, $guestsCount) {
            // Lock the room row until this transaction ends: one booking at a time per room type.
            $room = Room::query()->with('hotel.city')->lockForUpdate()->find($data['room_id']);

            if ($room === null || ! $room->is_active || ! $room->hotel->is_active || ! $room->hotel->city->is_active) {
                throw new BookingException('This room is not available.', 'room_unavailable');
            }

            if ($guestsCount > $room->max_guests * $roomsCount) {
                throw new BookingException(
                    "Too many guests: one room takes up to {$room->max_guests} guests. Book more rooms.",
                    'too_many_guests'
                );
            }

            if ($room->roomsLeft($checkIn->toDateString(), $checkOut->toDateString()) < $roomsCount) {
                throw new BookingException('Not enough free rooms for these dates.', 'not_enough_rooms');
            }

            $pricePerNight = (float) $room->price_per_night;

            $booking = new HotelBooking();
            $booking->code = $this->newCode();
            $booking->user_id = $user->id;
            $booking->hotel_id = $room->hotel_id;
            $booking->room_id = $room->id;
            $booking->check_in = $checkIn->toDateString();
            $booking->check_out = $checkOut->toDateString();
            $booking->nights = $nights;
            $booking->rooms_count = $roomsCount;
            $booking->guests_count = $guestsCount;
            $booking->guest_name = $data['guest_name'];
            $booking->guest_phone = $data['guest_phone'] ?? null;
            $booking->price_per_night = $pricePerNight;              // a copy: the room price may change later
            $booking->total_price = round($pricePerNight * $nights * $roomsCount, 2);
            $booking->status = HotelBooking::STATUS_PENDING;
            $booking->expires_at = now()->addMinutes(HotelBooking::PAYMENT_TIMEOUT_MINUTES);
            $booking->save();

            return $booking;
        });
    }

    /**
     * The "Buy" button. Calling this is the payment.
     * Too late: the booking is cancelled (rooms are free again) and an exception is thrown.
     *
     * @throws BookingException
     */
    public function pay(HotelBooking $booking): HotelBooking
    {
        $timedOut = false;

        $booking = DB::transaction(function () use ($booking, &$timedOut) {
            $booking = HotelBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->isConfirmed()) {
                throw new BookingException('This booking is already paid.', 'already_paid');
            }

            if ($booking->isCancelled()) {
                if ($booking->cancel_reason === HotelBooking::REASON_PAYMENT_TIMEOUT) {
                    $timedOut = true;

                    return $booking;
                }

                throw new BookingException('This booking is cancelled.', 'booking_cancelled');
            }

            if ($booking->isPaymentExpired()) {
                $this->cancelLocked($booking, HotelBooking::REASON_PAYMENT_TIMEOUT);
                $timedOut = true;

                return $booking;
            }

            $booking->status = HotelBooking::STATUS_CONFIRMED;
            $booking->paid_at = now();
            $booking->expires_at = null;
            $booking->save();

            return $booking;
        });

        if ($timedOut) {
            throw new BookingException(
                'Time is up: the payment was not made within '.HotelBooking::PAYMENT_TIMEOUT_MINUTES.' minutes, so the booking was cancelled. Please make a new booking.',
                'payment_expired'
            );
        }

        return $booking;
    }

    /**
     * Cancel. $admin = the staff member who does it (null = the customer). Staff always gives everything back.
     *
     * @throws BookingException
     */
    public function cancel(HotelBooking $booking, ?Admin $admin = null): HotelBooking
    {
        return DB::transaction(function () use ($booking, $admin) {
            $booking = HotelBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->isCancelled()) {
                throw new BookingException('This booking is already cancelled.', 'already_cancelled');
            }

            $this->cancelLocked($booking, $admin ? HotelBooking::REASON_STAFF : HotelBooking::REASON_CUSTOMER, $admin);

            return $booking;
        });
    }

    /**
     * Cancel every pending hotel booking whose payment time is over. Returns how many were cancelled.
     */
    public function expireDue(): int
    {
        $ids = HotelBooking::query()
            ->where('status', HotelBooking::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->pluck('id');

        $cancelled = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$cancelled) {
                $booking = HotelBooking::query()->lockForUpdate()->find($id);

                if ($booking !== null && $booking->isPaymentExpired()) {
                    $this->cancelLocked($booking, HotelBooking::REASON_PAYMENT_TIMEOUT);
                    $cancelled++;
                }
            });
        }

        return $cancelled;
    }

    /**
     * Do the cancelling. The booking row must already be locked, inside a transaction.
     * No room counter to give back: a cancelled booking simply stops counting in Room::roomsLeft.
     */
    private function cancelLocked(HotelBooking $booking, string $reason, ?Admin $admin = null): void
    {
        $wasPaid = $booking->isConfirmed();

        $booking->status = HotelBooking::STATUS_CANCELLED;
        $booking->cancel_reason = $reason;
        $booking->cancelled_at = now();
        $booking->cancelled_by_admin_id = $admin?->id;
        $booking->expires_at = null;

        if ($wasPaid) {
            $money = $booking->refundIfCancelledNow(byStaff: $reason === HotelBooking::REASON_STAFF);

            $booking->cancellation_fee = $money['cancellation_fee'];
            $booking->refund_amount = $money['refund_amount'];
            $booking->refund_status = HotelBooking::REFUND_PAID;
        }

        $booking->save();
    }

    /**
     * A unique code like GH-7K3M9Q (H = hotel; flights use GZ-). No 0, O, 1, I: they are easy to mix up.
     */
    private function newCode(): string
    {
        do {
            $code = 'GH-'.collect(str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'))->random(6)->implode('');
        } while (HotelBooking::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
