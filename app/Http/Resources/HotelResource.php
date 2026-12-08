<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class HotelResource extends JsonResource
{
    /**
     * The JSON shape of one hotel. "city" and "images" are only sent when they were loaded.
     */
    public function toArray(Request $request): array
    {
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address' => $this->address,
            'stars' => $this->stars,
            'phone' => $this->phone,
            'email' => $this->email,
            'cover_url' => $this->cover_image ? $disk->url($this->cover_image) : null,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'rating_avg' => $this->rating_avg,
            'reviews_count' => $this->reviews_count,
            // Cheapest active room for one night (null = no rooms yet). Only when the controller asked for it (withMin).
            'price_from' => $this->when(
                array_key_exists('rooms_min_price_per_night', $this->getAttributes()),
                fn () => $this->rooms_min_price_per_night === null ? null : (float) $this->rooms_min_price_per_night
            ),
            'city' => new CityResource($this->whenLoaded('city')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $disk->url($image->path),
            ])),
        ];
    }
}
