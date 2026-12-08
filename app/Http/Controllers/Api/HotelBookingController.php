<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Resources\HotelBookingResource;
use App\Models\HotelBooking;
use App\Services\HotelBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class HotelBookingController extends Controller
{
    public function __construct(private HotelBookingService $bookings)
    {
    }

    /**
     * Date rules shared with the rooms list: check-in from today up to MAX_DAYS_AHEAD days,
     * check-out after check-in, at most MAX_NIGHTS nights.
     */
    public static function dateRules(bool $required = true): array
    {
        $need = $required ? 'required' : 'nullable|required_with:check_out';
        $needOut = $required ? 'required' : 'nullable|required_with:check_in';

        return [
            'check_in' => $need.'|date_format:Y-m-d|after_or_equal:today|before_or_equal:'.now()->addDays(HotelBooking::MAX_DAYS_AHEAD)->toDateString(),
            'check_out' => [
                ...explode('|', $needOut),
                'date_format:Y-m-d',
                'after:check_in',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $checkIn = request()->input('check_in');
                    if (! is_string($checkIn) || ! is_string($value) || strtotime($checkIn) === false || strtotime($value) === false) {
                        return;
                    }
                    $nights = (strtotime($value) - strtotime($checkIn)) / 86400;
                    if ($nights > HotelBooking::MAX_NIGHTS) {
                        $fail('A stay can be at most '.HotelBooking::MAX_NIGHTS.' nights.');
                    }
                },
            ],
        ];
    }

    /**
     * GET /api/hotel-bookings   (needs a token)
     * My hotel bookings, newest first, 10 per page.
     */
    public function index(Request $request)
    {
        $this->bookings->expireDue();

        $bookings = $request->user()->hotelBookings()
            ->with(['hotel.city', 'room'])
            ->latest('id')
            ->paginate(10);

        return HotelBookingResource::collection($bookings);
    }

    /**
     * GET /api/hotel-bookings/{code}   (needs a token, only the owner)
     */
    public function show(HotelBooking $booking)
    {
        Gate::authorize('view', $booking);
        $this->bookings->expireDue();

        return new HotelBookingResource($this->loaded($booking->refresh()));
    }

    /**
     * POST /api/hotel-bookings   (needs a token)
     * Book rooms. The rooms are held, the booking is "pending" and must be paid with /pay
     * within HotelBooking::PAYMENT_TIMEOUT_MINUTES minutes. The price is calculated here.
     */
    public function store(Request $request)
    {
        $request->validate(self::dateRules() + [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'rooms_count' => 'required|integer|between:1,'.HotelBooking::MAX_ROOMS,
            'guests_count' => 'required|integer|min:1|max:100',
            'guest_name' => 'required|string|max:255',
            'guest_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
        ]);

        try {
            $booking = $this->bookings->create($request->user(), [
                'room_id' => $request->integer('room_id'),
                'check_in' => $request->input('check_in'),
                'check_out' => $request->input('check_out'),
                'rooms_count' => $request->integer('rooms_count'),
                'guests_count' => $request->integer('guests_count'),
                'guest_name' => $request->input('guest_name'),
                'guest_phone' => $request->input('guest_phone'),
            ]);
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return (new HotelBookingResource($this->loaded($booking)))->response()->setStatusCode(201);
    }

    /**
     * POST /api/hotel-bookings/{code}/pay   (needs a token, only the owner)
     * Fake payment. Too late: 422 with code "payment_expired".
     */
    public function pay(HotelBooking $booking)
    {
        Gate::authorize('pay', $booking);

        try {
            $booking = $this->bookings->pay($booking);
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return new HotelBookingResource($this->loaded($booking));
    }

    /**
     * POST /api/hotel-bookings/{code}/cancel   (needs a token, only the owner)
     */
    public function cancel(HotelBooking $booking)
    {
        Gate::authorize('cancel', $booking);

        try {
            $booking = $this->bookings->cancel($booking);
        } catch (BookingException $e) {
            return $this->failed($e);
        }

        return new HotelBookingResource($this->loaded($booking));
    }

    private function loaded(HotelBooking $booking): HotelBooking
    {
        return $booking->load(['hotel.city', 'room']);
    }

    private function failed(BookingException $e)
    {
        return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode], 422);
    }
}
