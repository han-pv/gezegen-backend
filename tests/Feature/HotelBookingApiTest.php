<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\User;
use App\Services\HotelBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HotelBookingApiTest extends TestCase
{
    use RefreshDatabase;

    private function day(int $daysFromNow): string
    {
        return now()->addDays($daysFromNow)->toDateString();
    }

    /** Valid request body; override what the test cares about. */
    private function body(Room $room, array $override = []): array
    {
        return $override + [
            'room_id' => $room->id,
            'check_in' => $this->day(10),
            'check_out' => $this->day(13),
            'rooms_count' => 1,
            'guests_count' => 2,
            'guest_name' => 'Aman Berdiyev',
            'guest_phone' => '+993 65 123456',
        ];
    }

    private function book(User $user, Room $room, array $override = [])
    {
        Sanctum::actingAs($user);

        return $this->postJson('/api/hotel-bookings', $this->body($room, $override));
    }

    /** A booking made through the real service. */
    private function serviceBooking(Room $room, array $override = [], bool $pay = true, ?User $user = null): HotelBooking
    {
        $service = app(HotelBookingService::class);
        $booking = $service->create($user ?? User::factory()->create(), $this->body($room, $override));

        return $pay ? $service->pay($booking) : $booking;
    }

    // ------------------------------------------------------------------ rooms list (open)

    public function test_rooms_are_open_and_hidden_rooms_are_not_listed(): void
    {
        $hotel = Hotel::factory()->create();
        Room::factory()->for($hotel)->create(['name' => 'Suite', 'price_per_night' => 900]);
        Room::factory()->for($hotel)->create(['name' => 'Single', 'price_per_night' => 300]);
        Room::factory()->for($hotel)->create(['name' => 'Closed', 'is_active' => false]);

        $this->getJson("/api/hotels/{$hotel->slug}/rooms")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Single')          // cheapest first
            ->assertJsonPath('data.0.price_per_night', 300)
            ->assertJsonMissingPath('data.0.rooms_left');      // no dates asked
    }

    public function test_rooms_with_dates_show_free_rooms_and_the_price_of_the_stay(): void
    {
        $room = Room::factory()->create(['quantity' => 3, 'price_per_night' => 400]);
        $this->serviceBooking($room, ['rooms_count' => 2]); // nights 10, 11, 12

        $this->getJson("/api/hotels/{$room->hotel->slug}/rooms?check_in={$this->day(11)}&check_out={$this->day(15)}&rooms=1")
            ->assertOk()
            ->assertJsonPath('data.0.rooms_left', 1)
            ->assertJsonPath('data.0.nights', 4)
            ->assertJsonPath('data.0.stay_price', 1600);

        // From the check-out day on, the rooms are free again
        $this->getJson("/api/hotels/{$room->hotel->slug}/rooms?check_in={$this->day(13)}&check_out={$this->day(14)}")
            ->assertJsonPath('data.0.rooms_left', 3);
    }

    public function test_rooms_list_checks_the_dates(): void
    {
        $hotel = Room::factory()->create()->hotel;
        $url = "/api/hotels/{$hotel->slug}/rooms";

        $this->getJson("$url?check_in={$this->day(5)}&check_out={$this->day(5)}")->assertUnprocessable()->assertJsonValidationErrors('check_out');
        $this->getJson("$url?check_in={$this->day(-1)}&check_out={$this->day(2)}")->assertUnprocessable()->assertJsonValidationErrors('check_in');
        $this->getJson("$url?check_in={$this->day(1)}&check_out={$this->day(1 + HotelBooking::MAX_NIGHTS + 1)}")->assertUnprocessable()->assertJsonValidationErrors('check_out');
        $this->getJson("$url?check_in={$this->day(1)}")->assertUnprocessable()->assertJsonValidationErrors('check_out');
    }

    public function test_rooms_of_a_hidden_hotel_are_not_found(): void
    {
        $hotel = Hotel::factory()->create(['is_active' => false]);

        $this->getJson("/api/hotels/{$hotel->slug}/rooms")->assertNotFound();
    }

    public function test_hotels_show_the_cheapest_active_room_price(): void
    {
        $hotel = Hotel::factory()->create();
        Room::factory()->for($hotel)->create(['price_per_night' => 800]);
        Room::factory()->for($hotel)->create(['price_per_night' => 350]);
        Room::factory()->for($hotel)->create(['price_per_night' => 100, 'is_active' => false]);

        $this->getJson("/api/hotels/{$hotel->slug}")->assertJsonPath('data.price_from', 350);
        $this->getJson('/api/hotels')->assertJsonPath('data.0.price_from', 350);
    }

    // ------------------------------------------------------------------ booking

    public function test_every_hotel_booking_route_needs_a_token(): void
    {
        $booking = HotelBooking::factory()->create();

        $this->getJson('/api/hotel-bookings')->assertUnauthorized();
        $this->postJson('/api/hotel-bookings', [])->assertUnauthorized();
        $this->getJson('/api/hotel-bookings/'.$booking->code)->assertUnauthorized();
        $this->postJson('/api/hotel-bookings/'.$booking->code.'/pay')->assertUnauthorized();
        $this->postJson('/api/hotel-bookings/'.$booking->code.'/cancel')->assertUnauthorized();
    }

    public function test_a_booking_holds_the_rooms_and_the_server_calculates_the_price(): void
    {
        $room = Room::factory()->create(['price_per_night' => 450.5, 'quantity' => 4]);

        $response = $this->book(User::factory()->create(), $room, ['rooms_count' => 2, 'guests_count' => 3, 'total_price' => 1])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.nights', 3)
            ->assertJsonPath('data.rooms_count', 2)
            ->assertJsonPath('data.price_per_night', 450.5)
            ->assertJsonPath('data.total_price', 2703)     // 450.5 x 3 nights x 2 rooms
            ->assertJsonPath('data.can_pay', true)
            ->assertJsonPath('data.room.id', $room->id)
            ->assertJsonPath('data.hotel.slug', $room->hotel->slug);

        $this->assertMatchesRegularExpression('/^GH-[A-Z2-9]{6}$/', $response->json('data.code'));
        $this->assertSame(2, $room->roomsLeft($this->day(10), $this->day(13)));
    }

    public function test_the_last_room_cannot_be_booked_twice_but_other_dates_are_fine(): void
    {
        $room = Room::factory()->create(['quantity' => 1]);
        $this->book(User::factory()->create(), $room)->assertCreated();

        $this->book(User::factory()->create(), $room, ['check_in' => $this->day(12), 'check_out' => $this->day(14)])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'not_enough_rooms');

        // Arrive on the day the first guest leaves: OK
        $this->book(User::factory()->create(), $room, ['check_in' => $this->day(13), 'check_out' => $this->day(15)])->assertCreated();
    }

    public function test_too_many_guests_for_the_rooms_is_refused(): void
    {
        $room = Room::factory()->create(['max_guests' => 2]);

        $this->book(User::factory()->create(), $room, ['rooms_count' => 1, 'guests_count' => 3])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'too_many_guests');

        $this->book(User::factory()->create(), $room, ['rooms_count' => 2, 'guests_count' => 3])->assertCreated();
    }

    public function test_a_hidden_room_or_hotel_cannot_be_booked(): void
    {
        $hidden = Room::factory()->create(['is_active' => false]);
        $this->book(User::factory()->create(), $hidden)->assertUnprocessable()->assertJsonPath('code', 'room_unavailable');

        $room = Room::factory()->create();
        $room->hotel->is_active = false;
        $room->hotel->save();
        $this->book(User::factory()->create(), $room)->assertUnprocessable()->assertJsonPath('code', 'room_unavailable');
    }

    public function test_booking_input_is_validated(): void
    {
        $room = Room::factory()->create();
        $user = User::factory()->create();

        $this->book($user, $room, ['check_in' => $this->day(-2)])->assertJsonValidationErrors('check_in');
        $this->book($user, $room, ['check_out' => $this->day(9)])->assertJsonValidationErrors('check_out');
        $this->book($user, $room, ['rooms_count' => HotelBooking::MAX_ROOMS + 1])->assertJsonValidationErrors('rooms_count');
        $this->book($user, $room, ['guest_name' => ''])->assertJsonValidationErrors('guest_name');
        $this->book($user, $room, ['guest_phone' => 'call me'])->assertJsonValidationErrors('guest_phone');
        $this->book($user, $room, ['room_id' => 999999])->assertJsonValidationErrors('room_id');
    }

    // ------------------------------------------------------------------ pay

    public function test_paying_in_time_confirms_the_booking(): void
    {
        $user = User::factory()->create();
        $booking = $this->serviceBooking(Room::factory()->create(), pay: false, user: $user);
        Sanctum::actingAs($user);

        $this->postJson("/api/hotel-bookings/{$booking->code}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.can_pay', false)
            ->assertJsonPath('data.refund_if_cancelled_now.refund_amount', 1500); // 500 x 3 nights, more than 24h ahead

        $this->postJson("/api/hotel-bookings/{$booking->code}/pay")->assertUnprocessable()->assertJsonPath('code', 'already_paid');
    }

    public function test_paying_too_late_cancels_the_booking_and_frees_the_room(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->serviceBooking($room, pay: false, user: $user);

        $this->travel(HotelBooking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();
        Sanctum::actingAs($user);

        $this->postJson("/api/hotel-bookings/{$booking->code}/pay")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'payment_expired');

        $booking->refresh();
        $this->assertSame(HotelBooking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(HotelBooking::REASON_PAYMENT_TIMEOUT, $booking->cancel_reason);
        $this->assertNull($booking->refund_amount);
        $this->assertSame(1, $room->roomsLeft($this->day(10), $this->day(13)));
    }

    public function test_the_expire_command_cancels_unpaid_hotel_bookings(): void
    {
        $room = Room::factory()->create(['quantity' => 2]);
        $late = $this->serviceBooking($room, pay: false);
        $paid = $this->serviceBooking($room);

        $this->travel(HotelBooking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();

        $this->artisan('bookings:expire')->expectsOutput('Cancelled 1 unpaid hotel booking(s).')->assertSuccessful();

        $this->assertSame(HotelBooking::STATUS_CANCELLED, $late->fresh()->status);
        $this->assertSame(HotelBooking::STATUS_CONFIRMED, $paid->fresh()->status);
    }

    // ------------------------------------------------------------------ cancel

    public function test_cancelling_more_than_24_hours_before_check_in_gives_everything_back(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create(['quantity' => 1]);
        $booking = $this->serviceBooking($room, user: $user);
        Sanctum::actingAs($user);

        $this->postJson("/api/hotel-bookings/{$booking->code}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'customer')
            ->assertJsonPath('data.cancellation_fee', 0)
            ->assertJsonPath('data.refund_amount', 1500)
            ->assertJsonPath('data.refund_status', 'paid');

        $this->assertSame(1, $room->roomsLeft($this->day(10), $this->day(13))); // free again
        $this->postJson("/api/hotel-bookings/{$booking->code}/cancel")->assertUnprocessable()->assertJsonPath('code', 'already_cancelled');
    }

    public function test_a_late_cancellation_keeps_the_fee(): void
    {
        $user = User::factory()->create();
        $booking = $this->serviceBooking(Room::factory()->create(), ['check_in' => $this->day(1), 'check_out' => $this->day(2)], user: $user);

        // Check-in is tomorrow 14:00. Go to 2 hours before it.
        $this->travelTo($booking->checkInAt()->subHours(2));
        Sanctum::actingAs($user);

        $fee = round(500 * HotelBooking::LATE_CANCELLATION_FEE_PERCENT / 100, 2);

        $response = $this->postJson("/api/hotel-bookings/{$booking->code}/cancel")->assertOk();

        $this->assertEquals($fee, $response->json('data.cancellation_fee'));
        $this->assertEquals(500 - $fee, $response->json('data.refund_amount'));
    }

    public function test_cancelling_an_unpaid_booking_has_no_refund(): void
    {
        $user = User::factory()->create();
        $booking = $this->serviceBooking(Room::factory()->create(), pay: false, user: $user);
        Sanctum::actingAs($user);

        $this->postJson("/api/hotel-bookings/{$booking->code}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund_amount', null)
            ->assertJsonPath('data.refund_status', null);
    }

    // ------------------------------------------------------------------ owner only

    public function test_customers_see_and_change_only_their_own_bookings(): void
    {
        $owner = User::factory()->create();
        $booking = $this->serviceBooking(Room::factory()->create(), pay: false, user: $owner);
        HotelBooking::factory()->count(2)->create(['user_id' => $owner->id]);
        HotelBooking::factory()->create(); // someone else

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/hotel-bookings/{$booking->code}")->assertForbidden();
        $this->postJson("/api/hotel-bookings/{$booking->code}/pay")->assertForbidden();
        $this->postJson("/api/hotel-bookings/{$booking->code}/cancel")->assertForbidden();

        Sanctum::actingAs($owner);
        $this->getJson('/api/hotel-bookings')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson("/api/hotel-bookings/{$booking->code}")
            ->assertOk()
            ->assertJsonPath('data.guest_name', 'Aman Berdiyev')
            ->assertJsonPath('data.hotel.city.slug', $booking->hotel->city->slug);
    }
}
