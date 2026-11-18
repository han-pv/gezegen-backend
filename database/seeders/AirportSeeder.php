<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\City;
use Illuminate\Database\Seeder;

class AirportSeeder extends Seeder
{
    /**
     * One airport for each city that CitySeeder makes. A city that is missing is skipped.
     */
    public function run(): void
    {
        $airports = [
            ['ashgabat', 'Ashgabat International Airport', 'ASB'],
            ['istanbul', 'Istanbul Airport', 'IST'],
            ['paris', 'Charles de Gaulle Airport', 'CDG'],
            ['tokyo', 'Tokyo Haneda Airport', 'HND'],
            ['dubai', 'Dubai International Airport', 'DXB'],
        ];

        foreach ($airports as [$citySlug, $name, $code]) {
            $city = City::query()->where('slug', $citySlug)->first();

            if ($city === null || Airport::query()->where('code', $code)->exists()) {
                continue;
            }

            $airport = new Airport();
            $airport->city_id = $city->id;
            $airport->name = $name;
            $airport->code = $code;
            $airport->save();
        }
    }
}
