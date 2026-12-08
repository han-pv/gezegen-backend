<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HotelResource;
use App\Models\Hotel;
use Illuminate\Http\Request;

class HotelController extends Controller
{
    /**
     * GET /api/hotels   (open, no token)
     * Active hotels in active cities, 12 per page.
     *
     * Filters (all optional):
     *   city=istanbul   city slug
     *   stars=4         exact stars
     *   min_rating=4    rating_avg is at least this
     *   q=hilton        part of the name
     *   sort=name|rating|stars   (default name)
     *   per_page=20     max 50
     */
    public function index(Request $request)
    {
        $request->validate([
            'city' => 'nullable|string|max:255',
            'stars' => 'nullable|integer|between:1,5',
            'min_rating' => 'nullable|numeric|between:0,5',
            'q' => 'nullable|string|max:100',
            'sort' => 'nullable|in:name,rating,stars',
            'per_page' => 'nullable|integer|between:1,50',
        ]);

        $query = Hotel::query()
            ->with('city')
            ->withMin(['rooms' => fn ($room) => $room->where('is_active', true)], 'price_per_night')
            ->where('is_active', true)
            ->whereHas('city', fn ($city) => $city->where('is_active', true));

        if ($request->filled('city')) {
            $query->whereHas('city', fn ($city) => $city->where('slug', $request->input('city')));
        }

        if ($request->filled('stars')) {
            $query->where('stars', $request->integer('stars'));
        }

        if ($request->filled('min_rating')) {
            $query->where('rating_avg', '>=', $request->input('min_rating'));
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->input('q').'%');
        }

        match ($request->input('sort', 'name')) {
            'rating' => $query->orderByDesc('rating_avg')->orderBy('name'),
            'stars' => $query->orderByDesc('stars')->orderBy('name'),
            default => $query->orderBy('name'),
        };

        $hotels = $query->paginate($request->integer('per_page', 12))->withQueryString();

        return HotelResource::collection($hotels);
    }

    /**
     * GET /api/hotels/{hotel:slug}   (open, no token)
     * One hotel with its city and gallery.
     */
    public function show(Hotel $hotel)
    {
        $hotel->load(['city', 'images'])
            ->loadMin(['rooms' => fn ($room) => $room->where('is_active', true)], 'price_per_night');

        // A hidden hotel (or a hotel in a hidden city) looks like it does not exist.
        if (! $hotel->is_active || ! $hotel->city->is_active) {
            abort(404);
        }

        return new HotelResource($hotel);
    }
}
