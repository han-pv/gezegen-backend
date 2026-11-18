<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AirportController extends Controller
{
    /**
     * GET /admin/airports
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Airport::query()->with('city')->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        return view('admin.airports.index', [
            'airports' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('admin.airports.form', [
            'airport' => new Airport(),
            'cities' => City::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => strtoupper((string) $request->input('code'))]);
        $request->validate($this->rules());

        $airport = new Airport();
        $this->fill($airport, $request);
        $airport->save();

        return redirect()->route('admin.airports.index')->with('success', 'Airport created.');
    }

    public function edit(Airport $airport)
    {
        return view('admin.airports.form', [
            'airport' => $airport,
            'cities' => City::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Airport $airport)
    {
        $request->merge(['code' => strtoupper((string) $request->input('code'))]);
        $request->validate($this->rules($airport));

        $this->fill($airport, $request);
        $airport->save();

        return redirect()->route('admin.airports.index')->with('success', 'Airport updated.');
    }

    /**
     * DELETE /admin/airports/{airport}
     * Puts the airport in the trash (soft delete). Blocked while a flight that has not left uses it.
     */
    public function destroy(Airport $airport)
    {
        if ($airport->hasUpcomingFlights()) {
            return redirect()->route('admin.airports.index')
                ->with('error', 'This airport has flights that have not left yet. Delete or finish those flights first.');
        }

        $airport->trashBy(Auth::guard('admin')->user());

        return redirect()->route('admin.airports.index')->with('success', 'Airport moved to the trash.');
    }

    private function rules(?Airport $airport = null): array
    {
        return [
            'city_id' => 'required|exists:cities,id',
            'name' => 'required|string|max:255',
            // unique also looks at the trash, so a restored airport can never clash with a new one
            'code' => ['required', 'regex:/^[A-Z]{3}$/', Rule::unique('airports', 'code')->ignore($airport?->id)],
        ];
    }

    private function fill(Airport $airport, Request $request): void
    {
        $airport->city_id = $request->input('city_id');
        $airport->name = $request->input('name');
        $airport->code = $request->input('code');
    }
}
