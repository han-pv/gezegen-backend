<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_needs_a_token(): void
    {
        $this->putJson('/api/profile', ['name' => 'X'])->assertUnauthorized();
    }

    public function test_user_can_change_name_and_phone(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', ['name' => 'New Name', 'phone' => '+993 61 123456'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.phone', '+993 61 123456');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
    }

    public function test_bad_phone_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profile', ['name' => 'A', 'phone' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_avatar_is_saved_and_the_old_one_is_deleted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $first = $user->fresh()->avatar;
        Storage::disk('public')->assertExists($first);

        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('b.png')])
            ->assertOk()
            ->assertJsonStructure(['data' => ['avatar_url']]);

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($user->fresh()->avatar);
    }

    public function test_avatar_must_be_a_small_image(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
            ->assertUnprocessable();
        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertUnprocessable();
    }

    public function test_avatar_can_be_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $path = $user->fresh()->avatar;

        $this->deleteJson('/api/profile/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/password', [
            'current_password' => 'wrong',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    public function test_password_change_works_and_logs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $phone = $user->createToken('phone')->plainTextToken;
        $laptop = $user->createToken('laptop')->plainTextToken;

        $this->withToken($laptop)->putJson('/api/profile/password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'phone']);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'laptop']);
    }
}
