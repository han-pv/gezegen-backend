<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\Flight;
use Illuminate\Database\Seeder;

class FlightSeeder extends Seeder
{
    /**
     * Flights in both directions on a few routes, on several days ahead.
     * Needs AirportSeeder first. A route with a missing airport is skipped.
     */
    public function run(): void
    {
        // [from, to, hours in the air, price, airline]
        $routes = [
            ['ASB', 'IST', 4, 320, 'Turkmenistan Airlines'],
            ['ASB', 'DXB', 3, 280, 'Turkmenistan Airlines'],
            ['IST', 'CDG', 4, 210, 'Turkish Airlines'],
            ['IST', 'DXB', 4, 260, 'Turkish Airlines'],
            ['DXB', 'HND', 10, 640, 'Fly Gezegen'],
        ];

        $daysAhead = [2, 4, 7, 11, 18];

        foreach ($routes as [$from, $to, $hours, $price, $airline]) {
            $fromAirport = Airport::query()->where('code', $from)->first();
            $toAirport = Airport::query()->where('code', $to)->first();

            if ($fromAirport === null || $toAirport === null) {
                continue;
            }

            foreach ([[$fromAirport, $toAirport], [$toAirport, $fromAirport]] as $leg => [$a, $b]) {
                foreach ($daysAhead as $index => $days) {
                    $departs = now()->addDays($days)->setTime(6 + (($index + $leg) % 4) * 4, 30);

                    $flight = new Flight();
                    $flight->from_airport_id = $a->id;
                    $flight->to_airport_id = $b->id;
                    $flight->airline = $airline;
                    $flight->flight_number = strtoupper(substr($airline, 0, 2)).(100 + $index * 7 + $leg);
                    $flight->departs_at = $departs;
                    $flight->arrives_at = $departs->copy()->addHours($hours);
                    $flight->price = $price + $index * 15;
                    $flight->seats_total = 120;
                    $flight->seats_left = 120;
                    $flight->save();
                }
            }
        }
    }
}
