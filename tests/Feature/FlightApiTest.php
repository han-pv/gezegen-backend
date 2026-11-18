<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\City;
use App\Models\Flight;
use Database\Seeders\AirportSeeder;
use Database\Seeders\CitySeeder;
use Database\Seeders\FlightSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightApiTest extends TestCase
{
    use RefreshDatabase;

    /** Two airports with codes and city slugs we can search for. */
    private function route(string $fromCode = 'ASB', string $toCode = 'IST', string $fromSlug = 'ashgabat', string $toSlug = 'istanbul'): array
    {
        $from = Airport::factory()->create(['code' => $fromCode, 'city_id' => City::factory()->create(['slug' => $fromSlug])->id]);
        $to = Airport::factory()->create(['code' => $toCode, 'city_id' => City::factory()->create(['slug' => $toSlug])->id]);

        return [$from, $to];
    }

    public function test_airports_and_flights_are_open_without_a_token(): void
    {
        [$from, $to] = $this->route();
        $flight = Flight::factory()->create(['from_airport_id' => $from->id, 'to_airport_id' => $to->id]);

        $this->getJson('/api/airports')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/flights')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/flights/'.$flight->id)->assertOk();
    }

    public function test_the_flight_json_has_everything_a_customer_needs(): void
    {
        [$from, $to] = $this->route();
        Flight::factory()->create([
            'from_airport_id' => $from->id, 'to_airport_id' => $to->id,
            'airline' => 'Fly Test', 'flight_number' => 'FT100', 'price' => 199.5, 'seats_left' => 7,
            'departs_at' => now()->addDays(5)->setTime(8, 0), 'arrives_at' => now()->addDays(5)->setTime(12, 15),
        ]);

        $this->getJson('/api/flights')
            ->assertOk()
            ->assertJsonPath('data.0.airline', 'Fly Test')
            ->assertJsonPath('data.0.flight_number', 'FT100')
            ->assertJsonPath('data.0.price', 199.5)
            ->assertJsonPath('data.0.seats_left', 7)
            ->assertJsonPath('data.0.duration_minutes', 255)
            ->assertJsonPath('data.0.from.code', 'ASB')
            ->assertJsonPath('data.0.to.city.slug', 'istanbul')
            ->assertJsonMissingPath('data.0.seats_total')
            ->assertJsonStructure(['data' => [['departs_at', 'arrives_at']], 'links', 'meta']);
    }

    public function test_search_only_shows_flights_that_have_not_left_and_have_seats(): void
    {
        [$from, $to] = $this->route();
        $base = ['from_airport_id' => $from->id, 'to_airport_id' => $to->id];

        Flight::factory()->create($base + ['flight_number' => 'OK1']);
        Flight::factory()->departed()->create($base + ['flight_number' => 'GONE']);
        Flight::factory()->create($base + ['flight_number' => 'FULL', 'seats_left' => 0]);
        Flight::factory()->create($base + ['flight_number' => 'TRASH'])->trashBy(null);

        $this->getJson('/api/flights')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.flight_number', 'OK1');
    }

    public function test_search_by_airport_code_or_city_slug(): void
    {
        [$asb, $ist] = $this->route('ASB', 'IST', 'ashgabat', 'istanbul');
        $cdg = Airport::factory()->create(['code' => 'CDG', 'city_id' => City::factory()->create(['slug' => 'paris'])->id]);

        Flight::factory()->create(['from_airport_id' => $asb->id, 'to_airport_id' => $ist->id, 'flight_number' => 'A1']);
        Flight::factory()->create(['from_airport_id' => $ist->id, 'to_airport_id' => $cdg->id, 'flight_number' => 'B2']);

        $this->getJson('/api/flights?from=ASB')->assertJsonCount(1, 'data')->assertJsonPath('data.0.flight_number', 'A1');
        $this->getJson('/api/flights?from=asb&to=ist')->assertJsonCount(1, 'data')->assertJsonPath('data.0.flight_number', 'A1');
        $this->getJson('/api/flights?from=istanbul&to=paris')->assertJsonCount(1, 'data')->assertJsonPath('data.0.flight_number', 'B2');
        $this->getJson('/api/flights?to=istanbul')->assertJsonCount(1, 'data')->assertJsonPath('data.0.flight_number', 'A1');
        $this->getJson('/api/flights?from=paris')->assertJsonCount(0, 'data');
    }

    public function test_search_by_date_and_passengers(): void
    {
        [$from, $to] = $this->route();
        $base = ['from_airport_id' => $from->id, 'to_airport_id' => $to->id];
        $day = now()->addDays(6);

        Flight::factory()->create($base + ['flight_number' => 'DAY', 'departs_at' => $day->copy()->setTime(9, 0), 'arrives_at' => $day->copy()->setTime(12, 0), 'seats_left' => 3]);
        Flight::factory()->create($base + ['flight_number' => 'LATE', 'departs_at' => $day->copy()->setTime(23, 30), 'arrives_at' => $day->copy()->addDay()->setTime(2, 0), 'seats_left' => 10]);
        Flight::factory()->create($base + ['flight_number' => 'NEXT', 'departs_at' => $day->copy()->addDay()->setTime(9, 0), 'arrives_at' => $day->copy()->addDay()->setTime(12, 0)]);

        // the whole day counts, not only the morning
        $this->getJson('/api/flights?date='.$day->format('Y-m-d'))->assertJsonCount(2, 'data');
        $this->getJson('/api/flights?date='.$day->copy()->addDay()->format('Y-m-d'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.flight_number', 'NEXT');

        // 5 passengers do not fit on the flight with 3 free seats
        $names = collect($this->getJson('/api/flights?date='.$day->format('Y-m-d').'&passengers=5')->json('data'))->pluck('flight_number')->all();
        $this->assertSame(['LATE'], $names);
    }

    public function test_sorting(): void
    {
        [$from, $to] = $this->route();
        $base = ['from_airport_id' => $from->id, 'to_airport_id' => $to->id];

        Flight::factory()->create($base + ['flight_number' => 'EARLY', 'price' => 500, 'departs_at' => now()->addDays(2)->setTime(8, 0), 'arrives_at' => now()->addDays(2)->setTime(11, 0)]);
        Flight::factory()->create($base + ['flight_number' => 'CHEAP', 'price' => 100, 'departs_at' => now()->addDays(9)->setTime(8, 0), 'arrives_at' => now()->addDays(9)->setTime(11, 0)]);

        $this->getJson('/api/flights')->assertJsonPath('data.0.flight_number', 'EARLY');
        $this->getJson('/api/flights?sort=price')->assertJsonPath('data.0.flight_number', 'CHEAP');
    }

    public function test_bad_search_values_are_rejected(): void
    {
        $this->getJson('/api/flights?date=tomorrow')->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson('/api/flights?date='.now()->subDay()->format('Y-m-d'))->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson('/api/flights?passengers=0')->assertUnprocessable()->assertJsonValidationErrors('passengers');
        $this->getJson('/api/flights?passengers=10')->assertUnprocessable()->assertJsonValidationErrors('passengers');
        $this->getJson('/api/flights?sort=duration')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->getJson('/api/flights?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_pagination(): void
    {
        [$from, $to] = $this->route();
        Flight::factory()->count(5)->create(['from_airport_id' => $from->id, 'to_airport_id' => $to->id]);

        $this->getJson('/api/flights?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 5);
    }

    public function test_one_flight_hides_flights_that_left_or_are_in_the_trash(): void
    {
        $ok = Flight::factory()->create();
        $gone = Flight::factory()->departed()->create();
        $trashed = Flight::factory()->create();
        $trashed->trashBy(null);

        $this->getJson('/api/flights/'.$ok->id)->assertOk()->assertJsonPath('data.id', $ok->id);
        $this->getJson('/api/flights/'.$gone->id)->assertNotFound();
        $this->getJson('/api/flights/'.$trashed->id)->assertNotFound();
        $this->getJson('/api/flights/999999')->assertNotFound();
    }

    public function test_airport_list_filters_and_hides_trashed_and_hidden_cities(): void
    {
        $istanbul = City::factory()->create(['name' => 'Istanbul', 'slug' => 'istanbul']);
        $hidden = City::factory()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);

        Airport::factory()->create(['city_id' => $istanbul->id, 'code' => 'IST', 'name' => 'Istanbul Airport']);
        Airport::factory()->create(['city_id' => $istanbul->id, 'code' => 'SAW', 'name' => 'Sabiha Gokcen']);
        Airport::factory()->create(['city_id' => $hidden->id, 'code' => 'HID', 'name' => 'Hidden Airport']);
        Airport::factory()->create(['city_id' => $istanbul->id, 'code' => 'TRS', 'name' => 'Trash Airport'])->trashBy(null);

        $this->getJson('/api/airports')->assertJsonCount(2, 'data');
        $this->getJson('/api/airports?q=sabiha')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'SAW');
        $this->getJson('/api/airports?q=saw')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'SAW');   // the code
        $this->getJson('/api/airports?q=ist')->assertJsonCount(2, 'data');                                          // the city name "Istanbul" matches both airports
        $this->getJson('/api/airports?q=nothing')->assertJsonCount(0, 'data');
        $this->getJson('/api/airports?city=istanbul')->assertJsonCount(2, 'data');
        $this->getJson('/api/airports')->assertJsonPath('data.0.city.slug', 'istanbul');
    }

    public function test_seeders_work(): void
    {
        // Named seeders, not DatabaseSeeder (that one is edited by hand to seed only part of the data)
        $this->seed([CitySeeder::class, AirportSeeder::class, FlightSeeder::class]);

        $this->assertSame(5, Airport::count());
        $this->assertGreaterThan(0, Flight::count());
        $this->getJson('/api/flights?from=ASB&to=istanbul')->assertOk()->assertJsonCount(5, 'data');
    }
}
