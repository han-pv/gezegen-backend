<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_reviews_is_open(): void
    {
        $hotel = Hotel::factory()->create();
        $review = Review::factory()->create(['hotel_id' => $hotel->id]);
        Review::factory()->create(['hotel_id' => $hotel->id, 'parent_id' => $review->id, 'rating' => null]);

        $this->getJson('/api/hotels/'.$hotel->slug.'/reviews')
            ->assertOk()
            ->assertJsonCount(1, 'data')                 // the reply is not a main review
            ->assertJsonCount(1, 'data.0.replies')
            ->assertJsonMissingPath('data.0.user.email');
    }

    public function test_writing_needs_a_token(): void
    {
        $hotel = Hotel::factory()->create();
        $review = Review::factory()->create();

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 5, 'body' => 'x'])->assertUnauthorized();
        $this->postJson('/api/reviews/'.$review->id.'/reply', ['body' => 'x'])->assertUnauthorized();
        $this->putJson('/api/reviews/'.$review->id, ['rating' => 5, 'body' => 'x'])->assertUnauthorized();
        $this->deleteJson('/api/reviews/'.$review->id)->assertUnauthorized();
    }

    public function test_user_can_write_a_review_with_photos_and_the_average_updates(): void
    {
        Storage::fake('public');
        $hotel = Hotel::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', [
            'rating' => 4,
            'body' => 'Nice place',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertCreated()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonCount(2, 'data.photos');

        $hotel->refresh();
        $this->assertSame(4.0, $hotel->rating_avg);
        $this->assertSame(1, $hotel->reviews_count);

        // a second user gives 2 stars -> average 3
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 2, 'body' => 'Meh'])->assertCreated();

        $hotel->refresh();
        $this->assertSame(3.0, $hotel->rating_avg);
        $this->assertSame(2, $hotel->reviews_count);
    }

    public function test_review_is_validated(): void
    {
        $hotel = Hotel::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 6, 'body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'body']);

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', [
            'rating' => 5,
            'body' => 'x',
            'photos' => array_fill(0, 6, UploadedFile::fake()->image('a.jpg')),
        ])->assertUnprocessable()->assertJsonValidationErrors('photos');
    }

    public function test_one_review_per_user_per_hotel(): void
    {
        $hotel = Hotel::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 5, 'body' => 'one'])->assertCreated();
        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 1, 'body' => 'two'])->assertUnprocessable();

        $this->assertSame(1, Review::query()->count());
    }

    public function test_reply_has_no_rating_and_does_not_change_the_average(): void
    {
        $hotel = Hotel::factory()->create();
        $review = Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => 5]);
        $hotel->refreshRating();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/reviews/'.$review->id.'/reply', ['body' => 'Thanks!'])
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $review->id)
            ->assertJsonPath('data.rating', null);

        $reply = Review::query()->whereNotNull('parent_id')->firstOrFail();

        // no reply to a reply
        $this->postJson('/api/reviews/'.$reply->id.'/reply', ['body' => 'again'])->assertUnprocessable();

        $hotel->refresh();
        $this->assertSame(1, $hotel->reviews_count);
        $this->assertSame(5.0, $hotel->rating_avg);
    }

    public function test_only_the_owner_can_edit_or_delete(): void
    {
        $owner = User::factory()->create();
        $review = Review::factory()->create(['user_id' => $owner->id, 'rating' => 5]);

        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/reviews/'.$review->id, ['rating' => 1, 'body' => 'hacked'])->assertForbidden();
        $this->deleteJson('/api/reviews/'.$review->id)->assertForbidden();

        Sanctum::actingAs($owner);
        $this->putJson('/api/reviews/'.$review->id, ['rating' => 2, 'body' => 'changed'])
            ->assertOk()
            ->assertJsonPath('data.body', 'changed');

        $this->assertSame(2.0, $review->hotel->fresh()->rating_avg);

        $this->deleteJson('/api/reviews/'.$review->id)->assertOk();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);

        $hotel = $review->hotel->fresh();
        $this->assertSame(0, $hotel->reviews_count);
        $this->assertSame(0.0, $hotel->rating_avg);
    }

    public function test_deleting_a_review_removes_replies_and_photo_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $hotel = Hotel::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', [
            'rating' => 5,
            'body' => 'With photo',
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertCreated();

        $review = Review::query()->firstOrFail();
        $path = $review->images()->firstOrFail()->path;
        Storage::disk('public')->assertExists($path);

        Review::factory()->create(['hotel_id' => $hotel->id, 'parent_id' => $review->id, 'rating' => null]);

        $this->deleteJson('/api/reviews/'.$review->id)->assertOk();

        Storage::disk('public')->assertMissing($path);
        $this->assertSame(0, Review::query()->count());
    }

    public function test_reply_cannot_have_a_rating_change(): void
    {
        $user = User::factory()->create();
        $reply = Review::factory()->create(['user_id' => $user->id, 'parent_id' => Review::factory()->create()->id, 'rating' => null]);
        Sanctum::actingAs($user);

        $this->putJson('/api/reviews/'.$reply->id, ['rating' => 5, 'body' => 'x'])->assertUnprocessable();
        $this->putJson('/api/reviews/'.$reply->id, ['body' => 'edited'])->assertOk();
    }

    public function test_hidden_hotel_has_no_reviews_endpoint(): void
    {
        $hotel = Hotel::factory()->create(['is_active' => false]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/hotels/'.$hotel->slug.'/reviews')->assertNotFound();
        $this->postJson('/api/hotels/'.$hotel->slug.'/reviews', ['rating' => 5, 'body' => 'x'])->assertNotFound();
    }
}
