<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): Admin
    {
        $admin = new Admin();
        $admin->name = 'Admin';
        $admin->username = 'admin';
        $admin->password = 'password';
        $admin->save();

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    private function addPhoto(Review $review, string $path): void
    {
        Storage::disk('public')->put($path, 'x');

        $image = new ReviewImage();
        $image->review_id = $review->id;
        $image->path = $path;
        $image->save();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/users/'.$user->id)->assertRedirect('/admin/login');
        $this->delete('/admin/users/'.$user->id)->assertRedirect('/admin/login');
        $this->get('/admin/profile')->assertRedirect('/admin/login');
        $this->put('/admin/profile/password', [])->assertRedirect('/admin/login');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_dashboard_shows_counts(): void
    {
        $this->loginAdmin();
        User::factory()->count(3)->create();

        $this->get('/admin')->assertOk()->assertSee('Users')->assertSee('Hotels')->assertSee('Reviews');
    }

    public function test_admin_sees_the_user_list_and_can_search(): void
    {
        $this->loginAdmin();
        User::factory()->create(['name' => 'Aman Berdiyev', 'username' => 'aman']);
        User::factory()->create(['name' => 'Ogulgerek', 'username' => 'ogul', 'phone' => '+99361111111']);

        $this->get('/admin/users')->assertOk()->assertSee('Aman Berdiyev')->assertSee('Ogulgerek');
        $this->get('/admin/users?search=aman')->assertOk()->assertSee('Aman Berdiyev')->assertDontSee('Ogulgerek');
        $this->get('/admin/users?search=61111')->assertOk()->assertSee('Ogulgerek')->assertDontSee('Aman Berdiyev');
    }

    public function test_admin_sees_a_profile_with_the_text_and_photos_of_the_user(): void
    {
        Storage::fake('public');
        $this->loginAdmin();
        $user = User::factory()->create(['name' => 'Aman Berdiyev', 'phone' => '+99361000000', 'avatar' => 'avatars/a.webp']);
        $user->createToken('api');
        $review = Review::factory()->create(['user_id' => $user->id, 'body' => 'The breakfast was great']);
        $this->addPhoto($review, 'reviews/p1.webp');

        $this->get('/admin/users/'.$user->id)
            ->assertOk()
            ->assertSee('Aman Berdiyev')
            ->assertSee('+99361000000')
            ->assertSee('The breakfast was great')
            ->assertSee('storage/reviews/p1.webp')
            ->assertSee('storage/avatars/a.webp')
            ->assertSee($review->hotel->name);
    }

    public function test_admin_sees_the_full_review_with_photos_and_replies(): void
    {
        Storage::fake('public');
        $this->loginAdmin();
        $review = Review::factory()->create(['body' => 'Quiet rooms', 'rating' => 4]);
        $this->addPhoto($review, 'reviews/main.webp');
        $reply = Review::factory()->create(['hotel_id' => $review->hotel_id, 'parent_id' => $review->id, 'rating' => null, 'body' => 'Thanks for staying']);
        $this->addPhoto($reply, 'reviews/reply.webp');

        $this->get('/admin/reviews')->assertOk()->assertSee('/admin/reviews/'.$review->id, false);

        $this->get('/admin/reviews/'.$review->id)
            ->assertOk()
            ->assertSee('Quiet rooms')
            ->assertSee('storage/reviews/main.webp')
            ->assertSee('Thanks for staying')
            ->assertSee('storage/reviews/reply.webp');

        // the reply page links back to the main review
        $this->get('/admin/reviews/'.$reply->id)->assertOk()->assertSee('Open the main review');
    }

    public function test_deleting_a_user_removes_everything_and_fixes_the_rating(): void
    {
        Storage::fake('public');
        $this->loginAdmin();

        $hotel = Hotel::factory()->create();
        $bad = User::factory()->create(['avatar' => 'avatars/bad.webp']);
        $good = User::factory()->create();
        Storage::disk('public')->put('avatars/bad.webp', 'x');

        $badReview = Review::factory()->create(['hotel_id' => $hotel->id, 'user_id' => $bad->id, 'rating' => 1]);
        $goodReview = Review::factory()->create(['hotel_id' => $hotel->id, 'user_id' => $good->id, 'rating' => 5]);
        $replyByGood = Review::factory()->create(['hotel_id' => $hotel->id, 'user_id' => $good->id, 'parent_id' => $badReview->id, 'rating' => null]);
        $replyByBad = Review::factory()->create(['hotel_id' => $hotel->id, 'user_id' => $bad->id, 'parent_id' => $goodReview->id, 'rating' => null]);
        $this->addPhoto($badReview, 'reviews/bad.webp');
        $this->addPhoto($replyByGood, 'reviews/under-bad.webp');
        $this->addPhoto($goodReview, 'reviews/good.webp');
        $bad->createToken('api');
        $hotel->refreshRating();
        $this->assertSame(3.0, $hotel->fresh()->rating_avg);

        $this->delete('/admin/users/'.$bad->id)->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $bad->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $badReview->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $replyByGood->id]);   // reply of someone else under the deleted review
        $this->assertDatabaseMissing('reviews', ['id' => $replyByBad->id]);    // reply written by the deleted user
        $this->assertDatabaseHas('reviews', ['id' => $goodReview->id]);
        $this->assertSame(0, $bad->tokens()->count());

        Storage::disk('public')->assertMissing('avatars/bad.webp');
        Storage::disk('public')->assertMissing('reviews/bad.webp');
        Storage::disk('public')->assertMissing('reviews/under-bad.webp');
        Storage::disk('public')->assertExists('reviews/good.webp');

        $hotel->refresh();
        $this->assertSame(1, $hotel->reviews_count);
        $this->assertSame(5.0, $hotel->rating_avg);
    }

    public function test_deleted_user_token_stops_working(): void
    {
        $this->loginAdmin();
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->delete('/admin/users/'.$user->id);

        // forget the user kept inside the test app, then try the token again
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_admin_can_open_the_own_profile_and_change_the_password(): void
    {
        $this->loginAdmin();

        $this->get('/admin/profile')->assertOk()->assertSee('Change password')->assertSee('admin');

        // wrong current password
        $this->put('/admin/profile/password', [
            'current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('current_password');

        // too short, not confirmed, same as the old one
        $this->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors('password');
        $this->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');

        $this->put('/admin/profile/password', [
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect('/admin/profile')->assertSessionHas('success');

        // the new password works, the old one does not
        $this->post('/admin/logout');
        Auth::guard('admin')->forgetUser();
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'newpassword1'])->assertRedirect('/admin');
    }
}
