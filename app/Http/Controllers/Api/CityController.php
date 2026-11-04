<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CityResource;
use App\Models\City;

class CityController extends Controller
{
    /**
     * GET /api/cities   (needs a token)
     * All active cities, A to Z.
     */
    public function index()
    {
        $cities = City::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return CityResource::collection($cities);
    }

    /**
     * GET /api/cities/{city:slug}   (needs a token)
     * One city. Laravel finds it by slug for us (route model binding).
     */
    public function show(City $city)
    {
        // A hidden city should look like it does not exist.
        if (! $city->is_active) {
            abort(404);
        }

        return new CityResource($city);
    }
}
