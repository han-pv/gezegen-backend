<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    /**
     * GET /admin/bookings
     * Every booking of every customer. Filters: status, search (code, customer name or username).
     */
    public function index(Request $request)
    {
        $this->bookings->expireDue(); // unpaid bookings whose time is over show as "cancelled", never as a stale "pending"

        $status = in_array($request->input('status'), [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED, Booking::STATUS_CANCELLED], true)
            ? $request->input('status')
            : null;
        $search = $request->input('search');

        $query = Booking::query()->with(['user', 'flight.fromAirport', 'flight.toAirport'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('username', 'like', '%'.$search.'%'));
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/bookings/{booking}
     */
    public function show(Booking $booking)
    {
        $this->bookings->expireDue();

        $booking->refresh()->load(['user', 'passengers', 'cancelledBy', 'flight.fromAirport.city', 'flight.toAirport.city']);

        return view('admin.bookings.show', ['booking' => $booking]);
    }

    /**
     * POST /admin/bookings/{booking}/cancel
     * Staff cancels. The customer always gets everything back (even a late cancellation).
     */
    public function cancel(Booking $booking)
    {
        try {
            $booking = $this->bookings->cancel($booking, Auth::guard('admin')->user());
        } catch (BookingException $e) {
            return redirect()->route('admin.bookings.show', $booking)->with('error', $e->getMessage());
        }

        $message = 'Booking cancelled.';
        if ($booking->refund_amount !== null) {
            $message .= ' Refund recorded: '.number_format((float) $booking->refund_amount, 2).'.';
        }

        return redirect()->route('admin.bookings.show', $booking)->with('success', $message);
    }

    /**
     * DELETE /admin/bookings/{booking}
     * Moves it to the trash. Only a cancelled booking, or a booking of a flight that already left.
     */
    public function destroy(Booking $booking)
    {
        if (! $booking->isDeletable()) {
            return redirect()->route('admin.bookings.show', $booking)
                ->with('error', 'This booking is still active. Cancel it first, or wait until the flight has left.');
        }

        $booking->trashBy(Auth::guard('admin')->user());

        return redirect()->route('admin.bookings.index')->with('success', 'Booking moved to the trash.');
    }
}
