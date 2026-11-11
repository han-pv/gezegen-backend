<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * docs/openapi.json is the API documentation page (/docs).
 * These tests fail when an API route is added, removed or locked without updating the file.
 */
class ApiDocsTest extends TestCase
{
    use RefreshDatabase;

    private function spec(): array
    {
        $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);
        $this->assertIsArray($spec, 'docs/openapi.json is not valid JSON');

        return $spec;
    }

    /** "/hotels/{slug}" and "hotels/{hotel:slug}" both become "/hotels/{}" */
    private function normalize(string $path): string
    {
        return '/'.trim(preg_replace('/\{[^}]+\}/', '{}', $path), '/');
    }

    public function test_docs_page_and_spec_are_served(): void
    {
        // The page is 100% local: it must not load anything from another site.
        $this->get('/docs')->assertOk()->assertSee('js/api-docs.js', false)->assertDontSee('cdn.', false)->assertDontSee('https://', false);
        $this->get('/docs/openapi.json')->assertOk()->assertJsonPath('info.title', 'Gezegen API');
    }

    public function test_every_api_route_is_documented_with_the_right_lock(): void
    {
        $spec = $this->spec();

        $documented = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $locked = ! empty($operation['security']);
                $documented[strtoupper($method).' '.$this->normalize($path)] = $locked;
            }
        }

        $actual = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var LaravelRoute $route */
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            $path = $this->normalize(substr($route->uri(), strlen('api')));
            $locked = in_array('auth:sanctum', $route->gatherMiddleware(), true);

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                $actual[$method.' '.$path] = $locked;
            }
        }

        $this->assertSame([], array_keys(array_diff_key($actual, $documented)), 'API routes missing in docs/openapi.json');
        $this->assertSame([], array_keys(array_diff_key($documented, $actual)), 'docs/openapi.json describes routes that do not exist');

        foreach ($actual as $key => $locked) {
            $this->assertSame($locked, $documented[$key], "Lock mismatch for $key (docs say ".($documented[$key] ? 'token' : 'open').')');
        }
    }

    public function test_every_operation_has_a_tag_and_a_summary(): void
    {
        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $this->assertNotEmpty($operation['tags'] ?? [], "$method $path has no tag");
                $this->assertNotEmpty($operation['summary'] ?? '', "$method $path has no summary");
                $this->assertNotEmpty($operation['responses'] ?? [], "$method $path has no responses");
            }
        }
    }

    public function test_documented_auth_shapes_match_the_real_answers(): void
    {
        // register/login: "user" is NOT wrapped in "data", /me IS wrapped.
        $this->postJson('/api/register', [
            'name' => 'Doc User', 'username' => 'docuser', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertCreated()->assertJsonStructure(['user' => ['id', 'name', 'username', 'phone', 'avatar_url', 'created_at'], 'token']);

        $token = $this->postJson('/api/login', ['username' => 'docuser', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['user' => ['id'], 'token'])
            ->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'name', 'username', 'phone', 'avatar_url', 'created_at']]);

        $this->postJson('/api/login', ['username' => 'docuser', 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Username or password is wrong.']);
    }

    public function test_documented_error_shapes_match_the_real_answers(): void
    {
        $this->getJson('/api/me')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);

        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonStructure(['message', 'errors' => ['username']]);

        $this->getJson('/api/cities/nowhere')->assertNotFound()->assertJsonStructure(['message']);

        $other = User::factory()->create();
        $this->actingAs($other, 'sanctum');
        $this->putJson('/api/reviews/999', ['body' => 'x'])->assertNotFound();
    }
}
