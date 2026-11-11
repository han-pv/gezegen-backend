<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Hotel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HotelSeeder extends Seeder
{
    /**
     * A few hotels per city (no photos: upload them in the admin panel).
     * The last one is hidden, so you can see is_active working.
     */
    public function run(): void
    {
        $hotels = [
            ['ashgabat', 'Yyldyz Hotel', 5, 'Tall tower hotel in the centre.', true],
            ['ashgabat', 'Marble Garden Hotel', 3, 'Quiet hotel near the parks.', true],
            ['istanbul', 'Bosphorus View Hotel', 5, 'Rooms with a view of the water.', true],
            ['istanbul', 'Old City Inn', 3, 'Small hotel a short walk from the old town.', true],
            ['paris', 'Eiffel Corner Hotel', 4, 'Ten minutes from the tower.', true],
            ['tokyo', 'Shibuya Capsule Hotel', 2, 'Cheap and clean, very Tokyo.', true],
            ['dubai', 'Desert Pearl Hotel', 5, 'Pool, spa and a sea view.', true],
            ['dubai', 'Closed For Repairs Hotel', 3, 'Hidden for now (is_active = false).', false],
        ];

        foreach ($hotels as $row) {
            $city = City::query()->where('slug', $row[0])->first();

            if ($city === null) {
                continue;
            }

            $hotel = new Hotel();
            $hotel->city_id = $city->id;
            $hotel->name = $row[1];
            $hotel->slug = Str::slug($row[1]);
            $hotel->stars = $row[2];
            $hotel->description = $row[3];
            $hotel->address = 'Main street 1, '.$city->name;
            $hotel->phone = '+99312000000';
            $hotel->email = Str::slug($row[1]).'@example.com';
            $hotel->latitude = $city->latitude;
            $hotel->longitude = $city->longitude;
            $hotel->is_active = $row[4];
            $hotel->save();
        }
    }
}
