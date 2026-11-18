<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AirportResource;
use App\Models\Airport;
use Illuminate\Http\Request;

class AirportController extends Controller
{
    /**
     * GET /api/airports   (open, no token)
     * All airports A to Z (no pagination: the list is short). Good for a "from / to" picker.
     *
     *   q=ist          part of the name, the code or the city name
     *   city=istanbul  city slug
     */
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:255',
        ]);

        $query = Airport::query()
            ->with('city')
            ->whereHas('city', fn ($city) => $city->where('is_active', true))
            ->orderBy('name');

        if ($request->filled('q')) {
            $q = $request->input('q');

            $query->where(function ($inner) use ($q) {
                $inner->where('name', 'like', '%'.$q.'%')
                    ->orWhere('code', 'like', '%'.$q.'%')
                    ->orWhereHas('city', fn ($city) => $city->where('name', 'like', '%'.$q.'%'));
            });
        }

        if ($request->filled('city')) {
            $query->whereHas('city', fn ($city) => $city->where('slug', $request->input('city')));
        }

        return AirportResource::collection($query->get());
    }
}
