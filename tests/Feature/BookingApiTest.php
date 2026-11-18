<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array<string, string>> */
    private function passengers(int $count = 1): array
    {
        $list = [];
        for ($i = 1; $i <= $count; $i++) {
            $list[] = ['full_name' => 'Passenger '.$i, 'passport_number' => 'A123456'.$i, 'birth_date' => '1990-05-1'.$i];
        }

        return $list;
    }

    /** Book through the API as $user. */
    private function book(User $user, Flight $flight, int $count = 1)
    {
        Sanctum::actingAs($user);

        return $this->postJson('/api/bookings', ['flight_id' => $flight->id, 'passengers' => $this->passengers($count)]);
    }

    /** A paid booking made through the real service (seats are taken, money rules apply). */
    private function paidBooking(User $user, Flight $flight, int $count = 1): Booking
    {
        $service = app(BookingService::class);
        $booking = $service->create($user, $flight->id, $this->passengers($count));

        return $service->pay($booking);
    }

    public function test_every_booking_route_needs_a_token(): void
    {
        $booking = Booking::factory()->create();

        $this->getJson('/api/bookings')->assertUnauthorized();
        $this->postJson('/api/bookings', [])->assertUnauthorized();
        $this->getJson('/api/bookings/'.$booking->code)->assertUnauthorized();
        $this->postJson('/api/bookings/'.$booking->code.'/pay')->assertUnauthorized();
        $this->postJson('/api/bookings/'.$booking->code.'/cancel')->assertUnauthorized();
    }

    // ------------------------------------------------------------------ making a booking

    public function test_a_booking_holds_the_seats_and_the_server_calculates_the_price(): void
    {
        $flight = Flight::factory()->create(['price' => 150.5, 'seats_total' => 100, 'seats_left' => 100]);
        $user = User::factory()->create();

        $this->book($user, $flight, 2)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.passengers_count', 2)
            ->assertJsonPath('data.price_per_passenger', 150.5)
            ->assertJsonPath('data.total_price', 301)
            ->assertJsonPath('data.can_pay', true)
            ->assertJsonPath('data.flight.id', $flight->id)
            ->assertJsonCount(2, 'data.passengers')
            ->assertJsonPath('data.refund_if_cancelled_now', null);

        $this->assertSame(98, $flight->fresh()->seats_left);

        $booking = Booking::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^GZ-[A-Z2-9]{6}$/', $booking->code);
        $this->assertSame($user->id, $booking->user_id);
        $this->assertDatabaseCount('booking_passengers', 2);
    }

    public function test_the_payment_deadline_comes_from_the_constant(): void
    {
        $this->travelTo(now()->startOfSecond());
        $flight = Flight::factory()->create();

        $response = $this->book(User::factory()->create(), $flight);

        $expires = Booking::query()->firstOrFail()->expires_at;
        $this->assertSame(Booking::PAYMENT_TIMEOUT_MINUTES * 60, (int) now()->diffInSeconds($expires));
        $response->assertJsonPath('data.expires_at', $expires->toJSON());
    }

    public function test_the_price_in_the_request_is_ignored(): void
    {
        $flight = Flight::factory()->create(['price' => 200]);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bookings', [
            'flight_id' => $flight->id, 'passengers' => $this->passengers(1), 'total_price' => 1, 'price_per_passenger' => 1,
        ])->assertCreated()->assertJsonPath('data.total_price', 200);
    }

    public function test_the_passport_number_is_masked_in_every_answer(): void
    {
        $flight = Flight::factory()->create();
        $user = User::factory()->create();

        $response = $this->book($user, $flight)->assertCreated();
        $response->assertJsonPath('data.passengers.0.passport_number', '*****561');
        $this->assertStringNotContainsString('A1234561', $response->getContent());

        $code = $response->json('data.code');
        $this->getJson('/api/bookings/'.$code)->assertJsonPath('data.passengers.0.passport_number', '*****561');
        $this->assertDatabaseHas('booking_passengers', ['passport_number' => 'A1234561']); // the full number is stored
    }

    public function test_booking_is_validated(): void
    {
        $flight = Flight::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/bookings', [])->assertUnprocessable()->assertJsonValidationErrors(['flight_id', 'passengers']);
        $this->postJson('/api/bookings', ['flight_id' => 999, 'passengers' => $this->passengers()])->assertUnprocessable()->assertJsonValidationErrors('flight_id');
        $this->postJson('/api/bookings', ['flight_id' => $flight->id, 'passengers' => []])->assertUnprocessable()->assertJsonValidationErrors('passengers');
        $this->postJson('/api/bookings', ['flight_id' => $flight->id, 'passengers' => $this->passengers(Booking::MAX_PASSENGERS + 1)])
            ->assertUnprocessable()->assertJsonValidationErrors('passengers');

        $bad = [['full_name' => '', 'passport_number' => 'a b', 'birth_date' => now()->addYear()->format('Y-m-d')]];
        $this->postJson('/api/bookings', ['flight_id' => $flight->id, 'passengers' => $bad])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['passengers.0.full_name', 'passengers.0.passport_number', 'passengers.0.birth_date']);

        $this->assertSame(100, $flight->fresh()->seats_left);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_flight_that_left_or_is_in_the_trash_cannot_be_booked(): void
    {
        $user = User::factory()->create();
        $gone = Flight::factory()->departed()->create();
        $trashed = Flight::factory()->create();
        $trashed->trashBy(null);

        $this->book($user, $gone)->assertUnprocessable()->assertJsonPath('code', 'flight_unavailable');
        $this->book($user, $trashed)->assertUnprocessable()->assertJsonValidationErrors('flight_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_a_booking_cannot_take_more_seats_than_are_left(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 3, 'seats_left' => 3]);

        $this->book(User::factory()->create(), $flight, 4)
            ->assertUnprocessable()
            ->assertJsonPath('code', 'not_enough_seats');

        $this->assertSame(3, $flight->fresh()->seats_left);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('booking_passengers', 0);
    }

    public function test_the_last_seat_goes_to_the_first_buyer_only(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 1, 'seats_left' => 1]);

        $this->book(User::factory()->create(), $flight)->assertCreated();
        $this->book(User::factory()->create(), $flight)->assertUnprocessable()->assertJsonPath('code', 'not_enough_seats');

        $this->assertSame(0, $flight->fresh()->seats_left);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_the_flight_limit_is_respected_over_many_bookings(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 5, 'seats_left' => 5]);

        $this->book(User::factory()->create(), $flight, 2)->assertCreated();
        $this->book(User::factory()->create(), $flight, 2)->assertCreated();
        $this->book(User::factory()->create(), $flight, 2)->assertUnprocessable();   // only 1 seat left
        $this->book(User::factory()->create(), $flight, 1)->assertCreated();         // the last one
        $this->book(User::factory()->create(), $flight, 1)->assertUnprocessable();

        $this->assertSame(0, $flight->fresh()->seats_left);
        $this->assertSame(5, (int) Booking::query()->sum('passengers_count'));
    }

    // ------------------------------------------------------------------ paying

    public function test_pay_confirms_the_booking(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $code = $this->book($user, $flight, 2)->json('data.code');

        $this->postJson('/api/bookings/'.$code.'/pay')
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.can_pay', false)
            ->assertJsonPath('data.expires_at', null)
            ->assertJsonPath('data.refund_if_cancelled_now.refund_amount', 400);

        $booking = Booking::query()->firstOrFail();
        $this->assertNotNull($booking->paid_at);
        $this->assertSame(8, $flight->fresh()->seats_left); // still taken
    }

    public function test_paying_just_before_the_deadline_still_works(): void
    {
        $flight = Flight::factory()->create();
        $user = User::factory()->create();
        $code = $this->book($user, $flight)->json('data.code');

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES * 60 - 5)->seconds();

        $this->postJson('/api/bookings/'.$code.'/pay')->assertOk()->assertJsonPath('data.status', 'confirmed');
    }

    public function test_paying_too_late_cancels_the_booking_and_gives_the_seats_back(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $code = $this->book($user, $flight, 3)->json('data.code');
        $this->assertSame(7, $flight->fresh()->seats_left);

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES * 60 + 1)->seconds();

        $this->postJson('/api/bookings/'.$code.'/pay')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'payment_expired')
            ->assertJsonPath('message', 'Time is up: the payment was not made within '.Booking::PAYMENT_TIMEOUT_MINUTES.' minutes, so the booking was cancelled. Please make a new booking.');

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(Booking::REASON_PAYMENT_TIMEOUT, $booking->cancel_reason);
        $this->assertNull($booking->refund_status);   // nothing was paid
        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    public function test_paying_after_the_scheduler_cancelled_it_gives_the_same_timeout_message(): void
    {
        $flight = Flight::factory()->create();
        $user = User::factory()->create();
        $code = $this->book($user, $flight)->json('data.code');

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();
        $this->artisan('bookings:expire')->assertSuccessful();

        $this->postJson('/api/bookings/'.$code.'/pay')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'payment_expired');
    }

    public function test_paying_twice_or_paying_a_cancelled_booking_is_refused(): void
    {
        $flight = Flight::factory()->create();
        $user = User::factory()->create();
        $code = $this->book($user, $flight)->json('data.code');

        $this->postJson('/api/bookings/'.$code.'/pay')->assertOk();
        $this->postJson('/api/bookings/'.$code.'/pay')->assertUnprocessable()->assertJsonPath('code', 'already_paid');

        $second = $this->postJson('/api/bookings', ['flight_id' => $flight->id, 'passengers' => $this->passengers()])->json('data.code');
        $this->postJson('/api/bookings/'.$second.'/cancel')->assertOk();
        $this->postJson('/api/bookings/'.$second.'/pay')->assertUnprocessable()->assertJsonPath('code', 'booking_cancelled');
    }

    // ------------------------------------------------------------------ cancelling and money

    public function test_cancelling_an_unpaid_booking_gives_the_seats_back_and_moves_no_money(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $code = $this->book($user, $flight, 2)->json('data.code');

        $this->postJson('/api/bookings/'.$code.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'customer')
            ->assertJsonPath('data.refund_amount', null)
            ->assertJsonPath('data.cancellation_fee', null)
            ->assertJsonPath('data.refund_status', null);

        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    public function test_cancelling_long_before_departure_refunds_everything(): void
    {
        $hours = Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE;
        $flight = Flight::factory()->create(['price' => 200, 'seats_total' => 10, 'seats_left' => 10, 'departs_at' => now()->addHours($hours + 1), 'arrives_at' => now()->addHours($hours + 4)]);
        $user = User::factory()->create();
        $booking = $this->paidBooking($user, $flight, 2);   // total 400
        Sanctum::actingAs($user);

        $this->getJson('/api/bookings/'.$booking->code)
            ->assertJsonPath('data.refund_if_cancelled_now.cancellation_fee', 0)
            ->assertJsonPath('data.refund_if_cancelled_now.refund_amount', 400);

        $this->postJson('/api/bookings/'.$booking->code.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancellation_fee', 0)
            ->assertJsonPath('data.refund_amount', 400)
            ->assertJsonPath('data.refund_status', 'paid');

        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    public function test_cancelling_close_to_departure_keeps_the_fee_percent(): void
    {
        $hours = Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE;
        $flight = Flight::factory()->create(['price' => 200, 'seats_total' => 10, 'seats_left' => 10, 'departs_at' => now()->addHours($hours - 1), 'arrives_at' => now()->addHours($hours + 2)]);
        $user = User::factory()->create();
        $booking = $this->paidBooking($user, $flight, 2);   // total 400
        Sanctum::actingAs($user);

        $fee = round(400 * Booking::LATE_CANCELLATION_FEE_PERCENT / 100, 2);   // 160
        $this->assertSame(160.0, $fee);

        $this->postJson('/api/bookings/'.$booking->code.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.cancellation_fee', 160)   // the company keeps 40%
            ->assertJsonPath('data.refund_amount', 240)       // the customer gets 60%
            ->assertJsonPath('data.refund_status', 'paid');

        $this->assertSame(10, $flight->fresh()->seats_left);  // seats still go back: the flight has not left
    }

    public function test_the_24_hour_line_is_exact(): void
    {
        $user = User::factory()->create();
        $edge = Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE * 3600;
        $this->travelTo(now()->startOfSecond());

        $makeFlight = fn (int $secondsAhead) => Flight::factory()->create([
            'departs_at' => now()->addSeconds($secondsAhead), 'arrives_at' => now()->addSeconds($secondsAhead + 7200),
        ]);

        $justBefore = $this->paidBooking($user, $makeFlight($edge + 60));
        $justAfter = $this->paidBooking($user, $makeFlight($edge - 60));
        Sanctum::actingAs($user);

        $this->postJson('/api/bookings/'.$justBefore->code.'/cancel')->assertJsonPath('data.cancellation_fee', 0);
        $this->postJson('/api/bookings/'.$justAfter->code.'/cancel')->assertJsonPath('data.cancellation_fee', 80)->assertJsonPath('data.refund_amount', 120);
    }

    public function test_cancelling_after_departure_still_keeps_the_fee_and_does_not_return_seats(): void
    {
        $flight = Flight::factory()->create(['price' => 100, 'seats_total' => 10, 'seats_left' => 9]);
        $user = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $user->id, 'flight_id' => $flight->id, 'price_per_passenger' => 100, 'total_price' => 100,
        ]);

        // the flight leaves
        $flight->departs_at = now()->subHour();
        $flight->arrives_at = now()->addHours(2);
        $flight->save();

        Sanctum::actingAs($user);
        $this->postJson('/api/bookings/'.$booking->code.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.cancellation_fee', 40)
            ->assertJsonPath('data.refund_amount', 60);

        $this->assertSame(9, $flight->fresh()->seats_left);   // not returned: the flight has left
    }

    public function test_cancelling_twice_is_refused_and_does_not_return_seats_twice(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $code = $this->book($user, $flight, 2)->json('data.code');

        $this->postJson('/api/bookings/'.$code.'/cancel')->assertOk();
        $this->postJson('/api/bookings/'.$code.'/cancel')->assertUnprocessable()->assertJsonPath('code', 'already_cancelled');

        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    // ------------------------------------------------------------------ who may see what

    public function test_only_the_owner_can_see_pay_or_cancel_a_booking(): void
    {
        $flight = Flight::factory()->create();
        $owner = User::factory()->create();
        $code = $this->book($owner, $flight)->json('data.code');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/bookings/'.$code)->assertForbidden();
        $this->postJson('/api/bookings/'.$code.'/pay')->assertForbidden();
        $this->postJson('/api/bookings/'.$code.'/cancel')->assertForbidden();
        $this->getJson('/api/bookings/GZ-NOPE00')->assertNotFound();

        $this->assertSame(Booking::STATUS_PENDING, Booking::query()->firstOrFail()->status);
    }

    public function test_the_list_shows_only_my_bookings_newest_first(): void
    {
        $flight = Flight::factory()->create();
        $me = User::factory()->create();
        $other = User::factory()->create();

        $this->book($other, $flight);
        $first = $this->book($me, $flight)->json('data.code');
        $second = $this->book($me, $flight)->json('data.code');

        Sanctum::actingAs($me);
        $this->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', $second)
            ->assertJsonPath('data.1.code', $first)
            ->assertJsonMissingPath('data.0.passengers')       // not in the list
            ->assertJsonPath('data.0.flight.from.code', $flight->fromAirport->code);
    }

    public function test_the_list_cancels_late_bookings_when_it_is_opened(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $this->book($user, $flight, 2);
        $this->assertSame(8, $flight->fresh()->seats_left);

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();   // the scheduler did not run

        $this->getJson('/api/bookings')
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.cancel_reason', 'payment_timeout')
            ->assertJsonPath('data.0.can_pay', false);
        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    public function test_a_trashed_booking_disappears_for_the_customer(): void
    {
        $user = User::factory()->create();
        $booking = Booking::factory()->cancelled()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->getJson('/api/bookings')->assertJsonCount(1, 'data');

        $booking->trashBy(null);

        $this->getJson('/api/bookings')->assertJsonCount(0, 'data');
        $this->getJson('/api/bookings/'.$booking->code)->assertNotFound();
    }

    public function test_a_booking_still_shows_its_flight_when_the_flight_is_in_the_trash(): void
    {
        $user = User::factory()->create();
        $flight = Flight::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $user->id, 'flight_id' => $flight->id]);
        $flight->trashBy(null);
        Sanctum::actingAs($user);

        $this->getJson('/api/bookings/'.$booking->code)
            ->assertOk()
            ->assertJsonPath('data.flight.id', $flight->id)
            ->assertJsonPath('data.flight.from.code', $flight->fromAirport->code);
    }

    public function test_the_flight_price_can_change_without_touching_old_bookings(): void
    {
        $flight = Flight::factory()->create(['price' => 100]);
        $user = User::factory()->create();
        $code = $this->book($user, $flight)->json('data.code');

        $flight->price = 999;
        $flight->save();

        $this->getJson('/api/bookings/'.$code)->assertJsonPath('data.total_price', 100)->assertJsonPath('data.flight.price', 999);
    }
}
