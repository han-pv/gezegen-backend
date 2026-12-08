<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\HotelBooking;
use App\Services\HotelBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HotelBookingController extends Controller
{
    public function __construct(private HotelBookingService $bookings)
    {
    }

    /**
     * GET /admin/hotel-bookings
     * Every hotel booking. Filters: status, search (code, guest name, customer name or username, hotel name).
     */
    public function index(Request $request)
    {
        $this->bookings->expireDue();

        $status = in_array($request->input('status'), [HotelBooking::STATUS_PENDING, HotelBooking::STATUS_CONFIRMED, HotelBooking::STATUS_CANCELLED], true)
            ? $request->input('status')
            : null;
        $search = $request->input('search');

        $query = HotelBooking::query()->with(['user', 'hotel', 'room'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('code', '%'.$search.'%')
                    ->orWhereLike('guest_name', '%'.$search.'%')
                    ->orWhereHas('hotel', fn ($hotel) => $hotel->whereLike('name', '%'.$search.'%'))
                    ->orWhereHas('user', fn ($user) => $user->whereLike('name', '%'.$search.'%')->orWhereLike('username', '%'.$search.'%'));
            });
        }

        return view('admin.hotel-bookings.index', [
            'bookings' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/hotel-bookings/{booking}
     */
    public function show(HotelBooking $booking)
    {
        $this->bookings->expireDue();

        $booking->refresh()->load(['user', 'hotel.city', 'room', 'cancelledBy']);

        return view('admin.hotel-bookings.show', ['booking' => $booking]);
    }

    /**
     * POST /admin/hotel-bookings/{booking}/cancel
     * Staff cancels. The customer always gets everything back.
     */
    public function cancel(HotelBooking $booking)
    {
        try {
            $booking = $this->bookings->cancel($booking, Auth::guard('admin')->user());
        } catch (BookingException $e) {
            return redirect()->route('admin.hotel-bookings.show', $booking)->with('error', $e->getMessage());
        }

        $message = 'Hotel booking cancelled.';
        if ($booking->refund_amount !== null) {
            $message .= ' Refund recorded: '.number_format((float) $booking->refund_amount, 2).' TMT.';
        }

        return redirect()->route('admin.hotel-bookings.show', $booking)->with('success', $message);
    }

    /**
     * DELETE /admin/hotel-bookings/{booking}
     * Moves it to the trash. Only a cancelled booking, or a stay that is over.
     */
    public function destroy(HotelBooking $booking)
    {
        if (! $booking->isDeletable()) {
            return redirect()->route('admin.hotel-bookings.show', $booking)
                ->with('error', 'This booking is still active. Cancel it first, or wait until the stay is over.');
        }

        $booking->trashBy(Auth::guard('admin')->user());

        return redirect()->route('admin.hotel-bookings.index')->with('success', 'Hotel booking moved to the trash.');
    }
}
