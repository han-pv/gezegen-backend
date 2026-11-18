<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Flight;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    /**
     * GET /api/bookings   (needs a token)
     * My bookings, newest first, 10 per page.
     */
    public function index(Request $request)
    {
        $this->bookings->expireDue(); // cancel unpaid ones whose time is over, so the list is never stale

        $bookings = $request->user()->bookings()
            ->with(['flight.fromAirport.city', 'flight.toAirport.city'])
            ->latest('id')
            ->paginate(10);

        return BookingResource::collection($bookings);
    }

    /**
     * GET /api/bookings/{code}   (needs a token, only the owner)
     * One of my bookings with its passengers.
     */
    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        $this->bookings->expireDue();

        return new BookingResource($this->loaded($booking->refresh()));
    }

    /**
     * POST /api/bookings   (needs a token)
     * Book a flight. The seats are held, the booking is "pending" and must be paid with /pay
     * within Booking::PAYMENT_TIMEOUT_MINUTES minutes. The price is calculated here, never taken from the request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'flight_id' => ['required', 'integer', Rule::exists('flights', 'id')->whereNull('deleted_at')],
            'passengers' => 'required|array|min:1|max:'.Booking::MAX_PASSENGERS,
            'passengers.*.full_name' => 'required|string|max:255',
            'passengers.*.passport_number' => ['required', 'string', 'min:5', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'passengers.*.birth_date' => 'required|date_format:Y-m-d|before:today|after:1900-01-01',
        ]);

        try {
            $booking = $this->bookings->create($request->user(), $request->integer('flight_id'), $request->input('passengers'));
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return (new BookingResource($this->loaded($booking)))->response()->setStatusCode(201);
    }

    /**
     * POST /api/bookings/{code}/pay   (needs a token, only the owner)
     * The "Buy" button. No body. A fake payment: calling it is paying.
     * Too late: the booking is cancelled and the answer is 422 with code "payment_expired".
     */
    public function pay(Booking $booking)
    {
        Gate::authorize('pay', $booking);

        try {
            $booking = $this->bookings->pay($booking);
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return new BookingResource($this->loaded($booking));
    }

    /**
     * POST /api/bookings/{code}/cancel   (needs a token, only the owner)
     * Cancel. Money: see the rules at the top of App\Models\Booking.
     */
    public function cancel(Booking $booking)
    {
        Gate::authorize('cancel', $booking);

        try {
            $booking = $this->bookings->cancel($booking);
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return new BookingResource($this->loaded($booking));
    }

    private function loaded(Booking $booking): Booking
    {
        return $booking->load(['flight.fromAirport.city', 'flight.toAirport.city', 'passengers']);
    }

    private function failed(BookingException $e)
    {
        return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode], 422);
    }
}
