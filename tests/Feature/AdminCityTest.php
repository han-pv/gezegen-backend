<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        $admin = new Admin();
        $admin->name = 'Admin';
        $admin->username = 'admin';
        $admin->password = 'password';
        $admin->save();

        return $admin;
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/cities')->assertRedirect('/admin/login');
    }

    public function test_admin_can_login_and_logout(): void
    {
        $this->admin();

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'wrong'])
            ->assertSessionHasErrors('username');

        $this->post('/admin/login', ['username' => 'admin', 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->get('/admin')->assertOk()->assertSee('Dashboard');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_create_update_and_delete_a_city(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/cities', [
            'name' => 'New York',
            'country' => 'USA',
            'is_active' => '1',
        ])->assertRedirect('/admin/cities');

        $city = City::query()->where('name', 'New York')->firstOrFail();
        $this->assertSame('new-york', $city->slug);
        $this->assertTrue($city->is_active);

        $this->get('/admin/cities')->assertOk()->assertSee('New York');

        $this->put('/admin/cities/'.$city->id, [
            'name' => 'New York City',
            'country' => 'USA',
            'is_active' => '0',
        ])->assertRedirect('/admin/cities');

        $city->refresh();
        $this->assertSame('new-york-city', $city->slug);
        $this->assertFalse($city->is_active);

        $this->delete('/admin/cities/'.$city->id)->assertRedirect('/admin/cities');
        $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    }

    public function test_city_name_must_be_unique(): void
    {
        $this->actingAs($this->admin(), 'admin');
        City::factory()->create(['name' => 'Paris', 'slug' => 'paris']);

        $this->post('/admin/cities', ['name' => 'Paris', 'country' => 'France'])
            ->assertSessionHasErrors('name');
    }
}
