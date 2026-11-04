<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_only_active_cities_a_to_z(): void
    {
        City::factory()->create(['name' => 'Tokyo', 'slug' => 'tokyo']);
        City::factory()->create(['name' => 'Ashgabat', 'slug' => 'ashgabat']);
        City::factory()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);

        $this->getJson('/api/cities')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ashgabat')
            ->assertJsonPath('data.1.name', 'Tokyo')
            ->assertJsonMissingPath('data.0.is_active');
    }

    public function test_show_finds_a_city_by_slug(): void
    {
        City::factory()->create(['name' => 'Istanbul', 'slug' => 'istanbul']);
        City::factory()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);

        $this->getJson('/api/cities/istanbul')
            ->assertOk()
            ->assertJsonPath('data.name', 'Istanbul');

        $this->getJson('/api/cities/hidden')->assertNotFound();
        $this->getJson('/api/cities/nowhere')->assertNotFound();
    }
}
