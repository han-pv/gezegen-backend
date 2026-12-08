<?php

namespace App\Services;

use App\Models\City;
use App\Models\Hotel;

/**
 * The tools the AI chat bot may call. Every tool is READ ONLY.
 *
 * How it works: we tell the model which tools exist (definitions()).
 * When the model wants data it asks for a tool by name (with arguments),
 * we run it here (run()) and give the result back to the model.
 * Never trust the arguments: they come from the model, so we cast and cut every one.
 */
class ChatTools
{
    private const DEFAULT_LIMIT = 5;

    private const MAX_LIMIT = 10;

    private const MAX_TEXT = 100;

    /** The tool list in OpenAI / OpenRouter "tools" format. */
    public function definitions(): array
    {
        $cityProperty = ['type' => 'string', 'description' => 'Optional city name, for example "Istanbul".'];
        $limitProperty = ['type' => 'integer', 'description' => 'How many hotels to return (1-10, default 5).'];

        return [
            $this->tool(
                'best_hotels',
                'Hotels with the HIGHEST average review rating, best first. Use it for questions like "best hotels" or "top rated hotels in a city". Only hotels with at least 1 review are returned.',
                ['city' => $cityProperty, 'limit' => $limitProperty],
            ),
            $this->tool(
                'most_reviewed_hotels',
                'Hotels with the MOST reviews, most reviewed first. Use it for questions like "most popular" or "most reviewed hotels".',
                ['city' => $cityProperty, 'limit' => $limitProperty],
            ),
            $this->tool(
                'list_cities',
                'The names of all cities in the app. Use it when the user asks which cities exist.',
                [],
            ),
            $this->tool(
                'hotel_details',
                'Details of ONE hotel found by its name (partial name is fine): city, stars, average rating, number of reviews and the cheapest room price per night (TMT).',
                ['name' => ['type' => 'string', 'description' => 'Hotel name or part of it.']],
                ['name'],
            ),
        ];
    }

    /** Run one tool. Only the names in this list are allowed. */
    public function run(string $name, array $args): array
    {
        return match ($name) {
            'best_hotels' => $this->bestHotels($args),
            'most_reviewed_hotels' => $this->mostReviewedHotels($args),
            'list_cities' => $this->listCities(),
            'hotel_details' => $this->hotelDetails($args),
            default => ['error' => 'Unknown tool: '.mb_substr($name, 0, self::MAX_TEXT)],
        };
    }

    private function bestHotels(array $args): array
    {
        $query = $this->hotels($args)
            ->where('hotels.reviews_count', '>=', 1)
            ->orderByDesc('hotels.rating_avg')
            ->orderByDesc('hotels.reviews_count')
            ->orderBy('hotels.name');

        return ['hotels' => $this->format($query->limit($this->limit($args))->get())];
    }

    private function mostReviewedHotels(array $args): array
    {
        $query = $this->hotels($args)
            ->orderByDesc('hotels.reviews_count')
            ->orderByDesc('hotels.rating_avg')
            ->orderBy('hotels.name');

        return ['hotels' => $this->format($query->limit($this->limit($args))->get())];
    }

    private function listCities(): array
    {
        return ['cities' => City::query()->where('is_active', true)->orderBy('name')->pluck('name')->all()];
    }

    private function hotelDetails(array $args): array
    {
        $name = $this->text($args, 'name');

        if ($name === null) {
            return ['error' => 'Hotel name is required'];
        }

        $hotel = $this->hotels([])
            ->where('hotels.name', 'like', '%'.$this->escapeLike($name).'%')
            ->orderBy('hotels.name')
            ->first();

        if ($hotel === null) {
            return ['error' => 'Hotel not found'];
        }

        return ['hotel' => $this->format([$hotel])[0]];
    }

    /** Active hotels in active cities, with the optional city filter. */
    private function hotels(array $args)
    {
        $query = Hotel::query()
            ->with('city')
            ->join('cities', 'cities.id', '=', 'hotels.city_id')
            ->where('hotels.is_active', true)
            ->where('cities.is_active', true)
            ->select('hotels.*')
            ->withMin(['rooms' => fn ($room) => $room->where('is_active', true)], 'price_per_night');

        $city = $this->text($args, 'city');

        if ($city !== null) {
            // Exact name first. If no city has this exact name, try a partial match.
            $exact = City::query()->whereRaw('lower(name) = ?', [mb_strtolower($city)])->exists();

            $exact
                ? $query->whereRaw('lower(cities.name) = ?', [mb_strtolower($city)])
                : $query->where('cities.name', 'like', '%'.$this->escapeLike($city).'%');
        }

        return $query;
    }

    /** Small arrays for the model: only what it needs. */
    private function format(iterable $hotels): array
    {
        $rows = [];

        foreach ($hotels as $hotel) {
            $rows[] = [
                'name' => $hotel->name,
                'city' => $hotel->city?->name,
                'stars' => $hotel->stars,
                'average_rating' => round((float) $hotel->rating_avg, 1),
                'reviews_count' => (int) $hotel->reviews_count,
                // Cheapest active room for one night, in TMT (null = no rooms yet)
                'price_from_tmt' => $hotel->rooms_min_price_per_night === null ? null : (float) $hotel->rooms_min_price_per_night,
            ];
        }

        return $rows;
    }

    private function limit(array $args): int
    {
        $limit = $args['limit'] ?? self::DEFAULT_LIMIT;

        if (! is_numeric($limit)) {
            return self::DEFAULT_LIMIT;
        }

        return max(1, min(self::MAX_LIMIT, (int) $limit));
    }

    /** A trimmed string of at most 100 characters, or null when missing or not a string. */
    private function text(array $args, string $key): ?string
    {
        $value = $args[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = trim(mb_substr($value, 0, self::MAX_TEXT));

        return $value === '' ? null : $value;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    private function tool(string $name, string $description, array $properties, array $required = []): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => [
                    'type' => 'object',
                    'properties' => (object) $properties, // {} (not []) when there are no arguments
                    'required' => $required,
                ],
            ],
        ];
    }
}
