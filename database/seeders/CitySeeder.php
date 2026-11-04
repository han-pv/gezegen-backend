<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CitySeeder extends Seeder
{
    /**
     * A few real cities. The last one is hidden, so you can see is_active working.
     */
    public function run(): void
    {
        $cities = [
            ['Ashgabat', 'Turkmenistan', 37.9600766, 58.3260629, true, 'The white marble capital of Turkmenistan.'],
            ['Istanbul', 'Turkey', 41.0082376, 28.9783589, true, 'Two continents, one city, endless tea.'],
            ['Paris', 'France', 48.8566140, 2.3522219, true, 'The Eiffel Tower, museums and croissants.'],
            ['Tokyo', 'Japan', 35.6761919, 139.6503106, true, 'Neon streets, quiet temples and sushi.'],
            ['Dubai', 'United Arab Emirates', 25.2048493, 55.2707828, true, 'Desert, beaches and very tall buildings.'],
            ['Samarkand', 'Uzbekistan', 39.6270120, 66.9749731, false, 'Silk Road city. Hidden for now (is_active = false).'],
        ];

        foreach ($cities as $row) {
            $city = new City();
            $city->name = $row[0];
            $city->slug = Str::slug($row[0]);
            $city->country = $row[1];
            $city->latitude = $row[2];
            $city->longitude = $row[3];
            $city->is_active = $row[4];
            $city->description = $row[5];
            $city->save();
        }
    }
}
