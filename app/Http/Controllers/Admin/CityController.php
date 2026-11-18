<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    /**
     * GET /admin/cities
     * List of all cities (active and hidden), 15 per page.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = City::query()->orderBy('name');

        if ($search) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $cities = $query->paginate(15)->withQueryString();

        return view('admin.cities.index', [
            'cities' => $cities,
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/cities/create
     * Empty form.
     */
    public function create()
    {
        return view('admin.cities.form', [
            'city' => new City(),
        ]);
    }

    /**
     * POST /admin/cities
     * Save a new city.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:cities,name',
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
        ]);

        $city = new City();
        $city->name = $request->input('name');
        $city->slug = Str::slug($request->input('name')); // "New York" -> "new-york"
        $city->country = $request->input('country');
        $city->description = $request->input('description');
        $city->latitude = $request->input('latitude');
        $city->longitude = $request->input('longitude');
        $city->is_active = $request->boolean('is_active');
        $city->save();

        return redirect()
            ->route('admin.cities.index')
            ->with('success', 'City created.');
    }

    /**
     * GET /admin/cities/{city}/edit
     * The same form, filled with this city.
     */
    public function edit(City $city)
    {
        return view('admin.cities.form', [
            'city' => $city,
        ]);
    }

    /**
     * PUT /admin/cities/{city}
     * Save the changes.
     */
    public function update(Request $request, City $city)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('cities', 'name')->ignore($city->id)],
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
        ]);

        $city->name = $request->input('name');
        $city->slug = Str::slug($request->input('name'));
        $city->country = $request->input('country');
        $city->description = $request->input('description');
        $city->latitude = $request->input('latitude');
        $city->longitude = $request->input('longitude');
        $city->is_active = $request->boolean('is_active');
        $city->save();

        return redirect()
            ->route('admin.cities.index')
            ->with('success', 'City updated.');
    }

    /**
     * DELETE /admin/cities/{city}
     */
    public function destroy(City $city)
    {
        // Airports (even in the trash) keep their city: the database refuses to delete it.
        if ($city->airports()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.cities.index')
                ->with('error', 'This city has airports. Delete the airports first (also from the trash).');
        }

        $city->delete();

        return redirect()
            ->route('admin.cities.index')
            ->with('success', 'City deleted.');
    }
}
