<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomResource;
use App\Models\Hotel;
use App\Models\HotelBooking;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * GET /api/hotels/{hotel:slug}/rooms   (open, no token)
     * The hotel's room types, cheapest first.
     *
     * With check_in + check_out every room also has rooms_left, nights and stay_price:
     *   check_in=2026-12-24  check_out=2026-12-27  (check_out night is not slept)
     *   rooms=2              default 1, used for stay_price
     */
    public function index(Request $request, Hotel $hotel)
    {
        if (! $hotel->is_active || ! $hotel->city->is_active) {
            abort(404);
        }

        $request->validate(HotelBookingController::dateRules(required: false) + [
            'rooms' => 'nullable|integer|between:1,'.HotelBooking::MAX_ROOMS,
        ]);

        $rooms = $hotel->rooms()->where('is_active', true)->orderBy('price_per_night')->orderBy('id')->get();

        if ($request->filled('check_in') && $request->filled('check_out')) {
            $checkIn = $request->input('check_in');
            $checkOut = $request->input('check_out');
            $nights = (int) CarbonImmutable::parse($checkIn)->diffInDays(CarbonImmutable::parse($checkOut));
            $roomsWanted = $request->integer('rooms', 1);

            foreach ($rooms as $room) {
                $room->rooms_left = $room->roomsLeft($checkIn, $checkOut);
                $room->nights = $nights;
                $room->stay_price = round((float) $room->price_per_night * $nights * $roomsWanted, 2);
            }
        }

        return RoomResource::collection($rooms);
    }
}
