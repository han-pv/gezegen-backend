<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Flight;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FlightController extends Controller
{
    /**
     * GET /admin/flights
     * when=upcoming (default) | past | all,  search in airline / flight number.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $when = in_array($request->input('when'), ['past', 'all'], true) ? $request->input('when') : 'upcoming';

        $query = Flight::query()->with(['fromAirport', 'toAirport']);

        if ($when === 'upcoming') {
            $query->where('departs_at', '>', now())->orderBy('departs_at');
        } elseif ($when === 'past') {
            $query->where('departs_at', '<=', now())->orderByDesc('departs_at');
        } else {
            $query->orderByDesc('departs_at');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('flight_number', 'like', '%'.$search.'%')->orWhere('airline', 'like', '%'.$search.'%');
            });
        }

        return view('admin.flights.index', [
            'flights' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'when' => $when,
        ]);
    }

    /**
     * GET /admin/flights/{flight}
     * Seats (limit, sold, left) and every booking of this flight (the passenger list).
     */
    public function show(Flight $flight, BookingService $bookings)
    {
        $bookings->expireDue();
        $flight->refresh()->load(['fromAirport.city', 'toAirport.city']);

        return view('admin.flights.show', [
            'flight' => $flight,
            'bookings' => $flight->bookings()->with(['user', 'passengers'])->latest('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.flights.form', [
            'flight' => new Flight(),
            'airports' => $this->airports(),
        ]);
    }

    public function store(Request $request)
    {
        // A NEW flight must leave in the future. (array_merge: the right side wins, "+" would keep the old rule.)
        $request->validate(array_merge($this->rules(), ['departs_at' => 'required|date|after:now']));

        $flight = new Flight();
        $this->fill($flight, $request);
        $flight->seats_total = $request->integer('seats_total');
        $flight->seats_left = $request->integer('seats_total');   // nobody has booked yet
        $flight->save();

        return redirect()->route('admin.flights.show', $flight)->with('success', 'Flight created.');
    }

    public function edit(Flight $flight)
    {
        return view('admin.flights.form', [
            'flight' => $flight,
            'airports' => $this->airports(),
        ]);
    }

    public function update(Request $request, Flight $flight)
    {
        $request->validate($this->rules());

        // Seats: the new limit cannot be smaller than the seats already sold.
        $sold = $flight->bookedSeats();
        $newTotal = $request->integer('seats_total');

        if ($newTotal < $sold) {
            throw ValidationException::withMessages([
                'seats_total' => "{$sold} seats are already sold on this flight, so the limit cannot be lower than {$sold}.",
            ]);
        }

        // Airports: not while people hold seats (pending or confirmed), they bought a different route.
        $airportsChanged = (int) $request->input('from_airport_id') !== $flight->from_airport_id
            || (int) $request->input('to_airport_id') !== $flight->to_airport_id;

        if ($airportsChanged && $flight->bookings()->holding()->exists()) {
            throw ValidationException::withMessages([
                'from_airport_id' => 'This flight has bookings, so the airports cannot be changed. Cancel the bookings first.',
            ]);
        }

        $this->fill($flight, $request);
        $flight->seats_total = $newTotal;
        $flight->seats_left = $newTotal - $sold;
        $flight->save();

        return redirect()->route('admin.flights.show', $flight)->with('success', 'Flight updated.');
    }

    /**
     * DELETE /admin/flights/{flight}
     * Puts the flight in the trash (soft delete). Blocked while pending or confirmed bookings still wait for it.
     */
    public function destroy(Flight $flight)
    {
        if ($flight->hasActiveBookings()) {
            return redirect()->route('admin.flights.show', $flight)
                ->with('error', 'This flight has active bookings. Cancel them first.');
        }

        $flight->trashBy(Auth::guard('admin')->user());

        return redirect()->route('admin.flights.index')->with('success', 'Flight moved to the trash.');
    }

    private function rules(): array
    {
        $airportExists = Rule::exists('airports', 'id')->whereNull('deleted_at');

        return [
            'from_airport_id' => ['required', 'integer', $airportExists],
            'to_airport_id' => ['required', 'integer', $airportExists, 'different:from_airport_id'],
            'airline' => 'required|string|max:255',
            'flight_number' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'departs_at' => 'required|date',
            'arrives_at' => 'required|date|after:departs_at',
            'price' => 'required|numeric|min:0|max:99999999',
            'seats_total' => 'required|integer|min:1|max:1000',
        ];
    }

    private function fill(Flight $flight, Request $request): void
    {
        $flight->from_airport_id = $request->input('from_airport_id');
        $flight->to_airport_id = $request->input('to_airport_id');
        $flight->airline = $request->input('airline');
        $flight->flight_number = strtoupper($request->input('flight_number'));
        $flight->departs_at = $request->input('departs_at');
        $flight->arrives_at = $request->input('arrives_at');
        $flight->price = $request->input('price');
    }

    private function airports()
    {
        return Airport::query()->with('city')->orderBy('name')->get();
    }
}
