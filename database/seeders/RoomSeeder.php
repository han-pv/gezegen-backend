<?php

namespace Database\Seeders;

use App\Models\Hotel;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Three room types for every hotel. The price grows with the hotel's stars (TMT per night).
     * No photos: upload them in the admin panel (Hotels -> Rooms).
     */
    public function run(): void
    {
        // [name, beds, max guests, size m2, price factor, how many rooms]
        $types = [
            ['Single room', '1 single bed', 1, 16, 1.0, 6],
            ['Double room', '1 double bed', 2, 24, 1.5, 10],
            ['Family suite', '1 double bed + 2 single beds', 4, 45, 2.6, 3],
        ];

        foreach (Hotel::query()->get() as $hotel) {
            $base = 250 * $hotel->stars;

            foreach ($types as [$name, $beds, $guests, $size, $factor, $quantity]) {
                $room = new Room();
                $room->hotel_id = $hotel->id;
                $room->name = $name;
                $room->description = "A clean, quiet {$name} at {$hotel->name}.";
                $room->beds = $beds;
                $room->max_guests = $guests;
                $room->size_m2 = $size;
                $room->price_per_night = round($base * $factor, -1);
                $room->quantity = $quantity;
                $room->is_active = true;
                $room->save();
            }
        }
    }
}
