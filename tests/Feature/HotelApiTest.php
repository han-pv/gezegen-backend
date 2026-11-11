<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Hotel;
use Database\Seeders\CitySeeder;
use Database\Seeders\HotelSeeder;
use Database\Seeders\ReviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cities_and_hotels_are_open_without_a_token(): void
    {
        $hotel = Hotel::factory()->create();

        $this->getJson('/api/cities')->assertOk();
        $this->getJson('/api/hotels')->assertOk();
        $this->getJson('/api/hotels/'.$hotel->slug)->assertOk();
    }

    public function test_index_shows_only_active_hotels_in_active_cities(): void
    {
        $city = City::factory()->create();
        $hidden = City::factory()->create(['is_active' => false]);

        Hotel::factory()->create(['city_id' => $city->id, 'name' => 'Visible']);
        Hotel::factory()->create(['city_id' => $city->id, 'name' => 'Off', 'is_active' => false]);
        Hotel::factory()->create(['city_id' => $hidden->id, 'name' => 'In hidden city']);

        $this->getJson('/api/hotels')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Visible')
            ->assertJsonPath('data.0.city.id', $city->id)
            ->assertJsonMissingPath('data.0.is_active');
    }

    public function test_filters_work(): void
    {
        $istanbul = City::factory()->create(['slug' => 'istanbul']);
        $paris = City::factory()->create(['slug' => 'paris']);

        Hotel::factory()->create(['city_id' => $istanbul->id, 'name' => 'Alpha', 'stars' => 5, 'rating_avg' => 4.5]);
        Hotel::factory()->create(['city_id' => $istanbul->id, 'name' => 'Beta', 'stars' => 3, 'rating_avg' => 2.0]);
        Hotel::factory()->create(['city_id' => $paris->id, 'name' => 'Gamma', 'stars' => 5, 'rating_avg' => 3.0]);

        $this->getJson('/api/hotels?city=istanbul')->assertJsonCount(2, 'data');
        $this->getJson('/api/hotels?stars=5')->assertJsonCount(2, 'data');
        $this->getJson('/api/hotels?min_rating=4')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Alpha');
        $this->getJson('/api/hotels?q=amm')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Gamma');
        $this->getJson('/api/hotels?sort=rating')->assertJsonPath('data.0.name', 'Alpha')->assertJsonPath('data.2.name', 'Beta');
        $this->getJson('/api/hotels?stars=9')->assertUnprocessable();
    }

    public function test_seeders_work_and_ratings_are_calculated(): void
    {
        // Named seeders, not DatabaseSeeder: that one is edited by hand to seed only part of the data.
        $this->seed([CitySeeder::class, HotelSeeder::class, ReviewSeeder::class]);

        $this->assertGreaterThan(0, Hotel::query()->count());
        $this->getJson('/api/hotels')->assertOk()->assertJsonPath('data.0.reviews_count', 2);
        $this->assertSame(0, Hotel::query()->where('is_active', false)->where('reviews_count', '>', 0)->count());
    }

    public function test_pagination(): void
    {
        Hotel::factory()->count(5)->create();

        $this->getJson('/api/hotels?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5);
    }

    public function test_show_finds_by_slug_and_hides_hidden_hotels(): void
    {
        $hotel = Hotel::factory()->create(['name' => 'Grand Test', 'slug' => 'grand-test']);
        Hotel::factory()->create(['slug' => 'off', 'is_active' => false]);

        $this->getJson('/api/hotels/grand-test')
            ->assertOk()
            ->assertJsonPath('data.name', 'Grand Test')
            ->assertJsonStructure(['data' => ['city', 'images']]);

        $this->getJson('/api/hotels/off')->assertNotFound();
        $this->getJson('/api/hotels/nowhere')->assertNotFound();
    }
}
