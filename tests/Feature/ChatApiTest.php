<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\User;
use App\Services\ChatTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_needs_a_token(): void
    {
        $this->postJson('/api/chat', ['message' => 'Hi'])->assertUnauthorized();
    }

    public function test_message_is_required(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', [])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson('/api/chat', ['message' => 'Hi', 'history' => [['role' => 'system', 'content' => 'x']]])
            ->assertUnprocessable();
    }

    public function test_chat_returns_the_reply_and_sends_history(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response([
            'choices' => [['message' => ['role' => 'assistant', 'content' => 'Antalya is cheaper.']]],
        ])]);
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', [
            'message' => 'Which is cheaper?',
            'history' => [
                ['role' => 'user', 'content' => 'Suggest a city.'],
                ['role' => 'assistant', 'content' => 'Istanbul or Antalya.'],
            ],
        ])->assertOk()->assertExactJson(['reply' => 'Antalya is cheaper.']);

        Http::assertSent(function (Request $request) {
            $messages = $request['messages'];
            $roles = array_column($messages, 'role');

            return str_ends_with($request->url(), '/chat/completions')
                && $roles === ['system', 'user', 'assistant', 'user']
                && $messages[3]['content'] === 'Which is cheaper?';
        });
    }

    public function test_chat_gives_502_when_openrouter_fails(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['error' => 'rate limited'], 429)]);
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', ['message' => 'Hi'])->assertStatus(502)->assertJsonStructure(['message']);
    }

    // ---------- helpers ----------

    /** Make a hotel with one main review per given rating, then refresh its average. */
    private function hotelWithRatings(string $name, City $city, array $ratings): Hotel
    {
        $hotel = Hotel::factory()->create(['name' => $name, 'city_id' => $city->id]);

        foreach ($ratings as $rating) {
            Review::factory()->create(['hotel_id' => $hotel->id, 'rating' => $rating]);
        }

        $hotel->refreshRating();

        return $hotel;
    }

    private function toolCallResponse(string $name, string $arguments, string $id = 'call_1'): array
    {
        return ['choices' => [['message' => [
            'role' => 'assistant',
            'content' => null,
            'tool_calls' => [['id' => $id, 'type' => 'function', 'function' => ['name' => $name, 'arguments' => $arguments]]],
        ]]]];
    }

    private function textResponse(string $text): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => $text]]]];
    }

    // ---------- ChatTools directly ----------

    public function test_best_hotels_orders_by_rating_and_skips_hotels_without_reviews(): void
    {
        $city = City::factory()->create();
        $this->hotelWithRatings('Low Hotel', $city, [2, 3]);       // 2.5
        $this->hotelWithRatings('Top Hotel', $city, [5, 5, 4]);    // 4.7
        $this->hotelWithRatings('Mid Hotel', $city, [4]);          // 4.0
        Hotel::factory()->create(['name' => 'No Reviews Hotel', 'city_id' => $city->id]);

        $result = app(ChatTools::class)->run('best_hotels', []);

        $this->assertSame(['Top Hotel', 'Mid Hotel', 'Low Hotel'], array_column($result['hotels'], 'name'));
        $this->assertSame(4.7, $result['hotels'][0]['average_rating']);
        $this->assertSame(3, $result['hotels'][0]['reviews_count']);
        $this->assertSame($city->name, $result['hotels'][0]['city']);
    }

    public function test_most_reviewed_hotels_orders_by_review_count(): void
    {
        $city = City::factory()->create();
        $this->hotelWithRatings('Few', $city, [5]);
        $this->hotelWithRatings('Many', $city, [3, 3, 3, 3]);
        $this->hotelWithRatings('Some', $city, [4, 4]);

        $result = app(ChatTools::class)->run('most_reviewed_hotels', []);

        $this->assertSame(['Many', 'Some', 'Few'], array_column($result['hotels'], 'name'));
    }

    public function test_limit_is_capped_and_has_a_default(): void
    {
        $city = City::factory()->create();
        foreach (range(1, 12) as $i) {
            $this->hotelWithRatings("Hotel $i", $city, [4]);
        }

        $tools = app(ChatTools::class);

        $this->assertCount(5, $tools->run('best_hotels', [])['hotels']);
        $this->assertCount(10, $tools->run('best_hotels', ['limit' => 999])['hotels']);
        $this->assertCount(2, $tools->run('best_hotels', ['limit' => '2'])['hotels']);
        $this->assertCount(1, $tools->run('best_hotels', ['limit' => -5])['hotels']);
        $this->assertCount(5, $tools->run('best_hotels', ['limit' => 'abc'])['hotels']);
    }

    public function test_city_filter_works(): void
    {
        $a = City::factory()->create(['name' => 'Alpha City']);
        $b = City::factory()->create(['name' => 'Beta City']);
        $this->hotelWithRatings('In Alpha', $a, [5]);
        $this->hotelWithRatings('In Beta', $b, [4]);

        $tools = app(ChatTools::class);

        $this->assertSame(['In Alpha'], array_column($tools->run('best_hotels', ['city' => 'alpha city'])['hotels'], 'name'));
        $this->assertSame(['In Beta'], array_column($tools->run('most_reviewed_hotels', ['city' => 'Beta'])['hotels'], 'name'));
        $this->assertSame([], $tools->run('best_hotels', ['city' => 'Nowhere'])['hotels']);
        // A city that is not a string is ignored (no filter).
        $this->assertCount(2, $tools->run('best_hotels', ['city' => ['x']])['hotels']);
    }

    public function test_inactive_hotels_and_cities_are_hidden(): void
    {
        $active = City::factory()->create();
        $inactive = City::factory()->create(['is_active' => false]);
        $this->hotelWithRatings('Visible', $active, [5]);
        $this->hotelWithRatings('In Hidden City', $inactive, [5]);
        $hidden = $this->hotelWithRatings('Hidden Hotel', $active, [5]);
        $hidden->is_active = false;
        $hidden->save();

        $tools = app(ChatTools::class);

        $this->assertSame(['Visible'], array_column($tools->run('best_hotels', [])['hotels'], 'name'));
        $this->assertSame([$active->name], $tools->run('list_cities', [])['cities']);
    }

    public function test_replies_do_not_count_as_reviews(): void
    {
        $hotel = $this->hotelWithRatings('Replied', City::factory()->create(), [4]);
        $review = $hotel->reviews()->first();
        Review::factory()->create(['hotel_id' => $hotel->id, 'parent_id' => $review->id, 'rating' => null]);
        $hotel->refreshRating();

        $this->assertSame(1, app(ChatTools::class)->run('hotel_details', ['name' => 'Replied'])['hotel']['reviews_count']);
    }

    public function test_hotel_details_and_unknown_tool(): void
    {
        $this->hotelWithRatings('Grand Palace Hotel', City::factory()->create(), [4, 5]);

        $tools = app(ChatTools::class);

        $this->assertSame('Grand Palace Hotel', $tools->run('hotel_details', ['name' => 'palace'])['hotel']['name']);
        $this->assertSame(['error' => 'Hotel not found'], $tools->run('hotel_details', ['name' => '100%']));
        $this->assertArrayHasKey('error', $tools->run('hotel_details', ['name' => ['x']]));
        $this->assertArrayHasKey('error', $tools->run('delete_everything', ['id' => 1]));
        $this->assertCount(4, $tools->definitions());
    }

    // ---------- controller + tool loop ----------

    public function test_tool_call_is_run_and_its_result_goes_back_to_the_model(): void
    {
        $this->hotelWithRatings('Top Hotel', City::factory()->create(['name' => 'Istanbul']), [5, 5]);
        Http::fakeSequence('openrouter.ai/*')
            ->push($this->toolCallResponse('best_hotels', '{"city":"Istanbul","limit":3}'))
            ->push($this->textResponse('The best hotel is Top Hotel.'));
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', ['message' => 'Best hotels in Istanbul?'])
            ->assertOk()
            ->assertExactJson(['reply' => 'The best hotel is Top Hotel.']);

        Http::assertSentCount(2);

        $requests = Http::recorded();
        $first = $requests[0][0];
        $second = $requests[1][0];

        $this->assertCount(4, $first['tools']);

        $messages = $second['messages'];
        $assistant = $messages[count($messages) - 2];
        $tool = $messages[count($messages) - 1];

        $this->assertSame('assistant', $assistant['role']);
        $this->assertSame('call_1', $assistant['tool_calls'][0]['id']);
        $this->assertSame('tool', $tool['role']);
        $this->assertSame('call_1', $tool['tool_call_id']);

        $data = json_decode($tool['content'], true);
        $this->assertSame('Top Hotel', $data['hotels'][0]['name']);
        $this->assertSame('Istanbul', $data['hotels'][0]['city']);
        $this->assertEquals(5.0, $data['hotels'][0]['average_rating']); // JSON may turn 5.0 into 5
        $this->assertSame(2, $data['hotels'][0]['reviews_count']);
    }

    public function test_plain_text_answer_needs_only_one_request(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($this->textResponse('Hello!'))]);
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', ['message' => 'Hi'])->assertOk()->assertExactJson(['reply' => 'Hello!']);

        Http::assertSentCount(1);
    }

    public function test_bad_tool_arguments_do_not_crash(): void
    {
        Http::fakeSequence('openrouter.ai/*')
            ->push($this->toolCallResponse('best_hotels', '{not json'))
            ->push($this->textResponse('No data.'));
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', ['message' => 'Best hotels?'])->assertOk()->assertExactJson(['reply' => 'No data.']);

        $messages = Http::recorded()[1][0]['messages'];
        $this->assertSame(['hotels' => []], json_decode(end($messages)['content'], true));
    }

    public function test_loop_stops_after_four_rounds_with_502(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($this->toolCallResponse('list_cities', '{}'))]);
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', ['message' => 'Cities?'])->assertStatus(502)->assertJsonStructure(['message']);

        Http::assertSentCount(4);
    }

    public function test_tool_role_is_not_accepted_in_history(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/chat', [
            'message' => 'Hi',
            'history' => [['role' => 'tool', 'content' => '{}']],
        ])->assertUnprocessable()->assertJsonValidationErrors('history.0.role');
    }
}
