<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FlightResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'airline' => $this->airline,
            'flight_number' => $this->flight_number,
            'departs_at' => $this->departs_at,
            'arrives_at' => $this->arrives_at,
            'duration_minutes' => $this->durationMinutes(),
            'price' => (float) $this->price,          // for ONE passenger
            'seats_left' => $this->seats_left,
            'from' => new AirportResource($this->whenLoaded('fromAirport')),
            'to' => new AirportResource($this->whenLoaded('toAirport')),
        ];
    }
}
