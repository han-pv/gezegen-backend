<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FlightResource;
use App\Models\Booking;
use App\Models\Flight;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FlightController extends Controller
{
    /**
     * GET /api/flights   (open, no token)
     * Search. Only flights that have not left yet and still have enough seats. One way, direct flights.
     *
     *   from=IST or istanbul   airport code OR city slug
     *   to=CDG or paris        airport code OR city slug
     *   date=2026-12-24        the day of departure
     *   passengers=2           default 1, flights with fewer free seats are left out
     *   sort=departure|price   default departure (earliest first, cheapest first)
     *   per_page=20            max 50
     */
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|string|max:100',
            'to' => 'nullable|string|max:100',
            'date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'passengers' => 'nullable|integer|between:1,'.Booking::MAX_PASSENGERS,
            'sort' => 'nullable|in:departure,price',
            'per_page' => 'nullable|integer|between:1,50',
        ]);

        $query = Flight::query()
            ->with(['fromAirport.city', 'toAirport.city'])
            ->where('departs_at', '>', now())
            ->where('seats_left', '>=', $request->integer('passengers', 1));

        if ($request->filled('from')) {
            $this->whereAirportMatches($query, 'fromAirport', $request->input('from'));
        }

        if ($request->filled('to')) {
            $this->whereAirportMatches($query, 'toAirport', $request->input('to'));
        }

        if ($request->filled('date')) {
            $day = Carbon::createFromFormat('Y-m-d', $request->input('date'))->startOfDay();
            $query->whereBetween('departs_at', [$day, $day->copy()->endOfDay()]);
        }

        if ($request->input('sort') === 'price') {
            $query->orderBy('price')->orderBy('departs_at');
        } else {
            $query->orderBy('departs_at')->orderBy('price');
        }

        return FlightResource::collection($query->paginate($request->integer('per_page', 12))->withQueryString());
    }

    /**
     * GET /api/flights/{flight}   (open, no token)
     * One flight. A flight that already left or is in the trash looks like it does not exist.
     */
    public function show(Flight $flight)
    {
        if ($flight->departs_at->isPast()) {
            abort(404);
        }

        $flight->load(['fromAirport.city', 'toAirport.city']);

        return new FlightResource($flight);
    }

    /**
     * The value is an airport code (IST) or a city slug (istanbul).
     */
    private function whereAirportMatches($query, string $relation, string $value): void
    {
        $query->whereHas($relation, function ($airport) use ($value) {
            $airport->where('code', strtoupper($value))
                ->orWhereHas('city', fn ($city) => $city->where('slug', strtolower($value)));
        });
    }
}
