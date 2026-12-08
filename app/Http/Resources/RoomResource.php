<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * One room type. When the list was asked for dates, the controller sets
     * rooms_left / nights / stay_price on the model and they are sent too.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'max_guests' => $this->max_guests,
            'beds' => $this->beds,
            'size_m2' => $this->size_m2,
            'price_per_night' => (float) $this->price_per_night,   // ONE room, ONE night
            'image_url' => $this->imageUrl(),
            // Only with check_in + check_out in the request:
            'rooms_left' => $this->when(isset($this->rooms_left), fn () => $this->rooms_left),
            'nights' => $this->when(isset($this->nights), fn () => $this->nights),
            'stay_price' => $this->when(isset($this->stay_price), fn () => $this->stay_price), // rooms x nights x price
        ];
    }
}
