<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\City;
use App\Models\Hotel;
use App\Models\HotelImage;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHotelTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $admin = new Admin();
        $admin->name = 'Admin';
        $admin->username = 'admin';
        $admin->password = 'password';
        $admin->save();

        $this->actingAs($admin, 'admin');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/hotels')->assertRedirect('/admin/login');
        $this->get('/admin/reviews')->assertRedirect('/admin/login');
    }

    public function test_admin_can_create_update_and_delete_a_hotel_with_images(): void
    {
        Storage::fake('public');
        $this->loginAdmin();
        $city = City::factory()->create();

        $this->post('/admin/hotels', [
            'city_id' => $city->id,
            'name' => 'Grand Test Hotel',
            'stars' => 4,
            'is_active' => '1',
            'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 1000),
            'images' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')],
        ])->assertRedirect('/admin/hotels');

        $hotel = Hotel::query()->where('name', 'Grand Test Hotel')->firstOrFail();
        $this->assertSame('grand-test-hotel', $hotel->slug);
        Storage::disk('public')->assertExists($hotel->cover_image);
        $this->assertSame(2, $hotel->images()->count());

        $this->get('/admin/hotels')->assertOk()->assertSee('Grand Test Hotel');
        $this->get('/admin/hotels/'.$hotel->id.'/edit')->assertOk();

        // update: new cover (old file removed), delete one photo, re-sort the other, add one
        $oldCover = $hotel->cover_image;
        [$first, $second] = $hotel->images->all();

        $this->put('/admin/hotels/'.$hotel->id, [
            'city_id' => $city->id,
            'name' => 'Grand Test Hotel',
            'stars' => 5,
            'is_active' => '0',
            'cover' => UploadedFile::fake()->image('new.jpg', 1600, 1000),
            'delete_images' => [$first->id],
            'sort' => [$second->id => 9],
            'images' => [UploadedFile::fake()->image('3.jpg')],
        ])->assertRedirect('/admin/hotels');

        $hotel->refresh();
        $this->assertSame(5, $hotel->stars);
        $this->assertFalse($hotel->is_active);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($hotel->cover_image);
        Storage::disk('public')->assertMissing($first->path);
        $this->assertSame(2, $hotel->images()->count());
        $this->assertSame(9, $second->fresh()->sort_order);

        $paths = [$hotel->cover_image, ...$hotel->images()->pluck('path')->all()];

        $this->delete('/admin/hotels/'.$hotel->id)->assertRedirect('/admin/hotels');
        $this->assertDatabaseMissing('hotels', ['id' => $hotel->id]);
        $this->assertSame(0, HotelImage::query()->count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_admin_cannot_delete_images_of_another_hotel(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $other = Hotel::factory()->create();
        $image = new HotelImage();
        $image->hotel_id = $other->id;
        $image->path = 'hotels/gallery/x.webp';
        $image->save();

        $mine = Hotel::factory()->create();

        $this->put('/admin/hotels/'.$mine->id, [
            'city_id' => $mine->city_id,
            'name' => $mine->name,
            'stars' => 3,
            'delete_images' => [$image->id],
        ])->assertRedirect('/admin/hotels');

        $this->assertDatabaseHas('hotel_images', ['id' => $image->id]);
    }

    public function test_hotel_is_validated(): void
    {
        $this->loginAdmin();
        Hotel::factory()->create(['name' => 'Taken']);

        $this->post('/admin/hotels', ['name' => 'Taken', 'stars' => 9, 'city_id' => 999])
            ->assertSessionHasErrors(['name', 'stars', 'city_id']);
    }

    public function test_admin_can_only_delete_reviews_and_the_rating_updates(): void
    {
        $this->loginAdmin();
        $hotel = Hotel::factory()->create();
        $keep = Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 5]);
        $bad = Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 1]);
        $hotel->refreshRating();
        $this->assertSame(3.0, $hotel->fresh()->rating_avg);

        $this->get('/admin/reviews')->assertOk()->assertSee($hotel->name);

        $this->delete('/admin/reviews/'.$bad->id)->assertRedirect('/admin/reviews');

        $this->assertDatabaseMissing('reviews', ['id' => $bad->id]);
        $this->assertDatabaseHas('reviews', ['id' => $keep->id]);
        $this->assertSame(5.0, $hotel->fresh()->rating_avg);
    }
}
