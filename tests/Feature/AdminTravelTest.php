<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Booking;
use App\Models\City;
use App\Models\Flight;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin panel: airports, flights, bookings, trash (soft delete) and who may do what.
 */
class AdminTravelTest extends TestCase
{
    use RefreshDatabase;

    private function passengers(int $count = 1): array
    {
        return array_map(fn ($i) => ['full_name' => 'Passenger '.$i, 'passport_number' => 'AB12345'.$i, 'birth_date' => '1990-01-01'], range(1, $count));
    }

    private function booking(Flight $flight, int $count = 1, bool $pay = true, ?User $user = null): Booking
    {
        $service = app(BookingService::class);
        $booking = $service->create($user ?? User::factory()->create(), $flight->id, $this->passengers($count));

        return $pay ? $service->pay($booking) : $booking;
    }

    private function flightData(Airport $from, Airport $to, array $override = []): array
    {
        return $override + [
            'from_airport_id' => $from->id,
            'to_airport_id' => $to->id,
            'airline' => 'Fly Test',
            'flight_number' => 'ft100',
            'departs_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
            'arrives_at' => now()->addDays(4)->addHours(3)->format('Y-m-d\TH:i'),
            'price' => '250.00',
            'seats_total' => 120,
        ];
    }

    // ============================================================ airports

    public function test_admin_can_create_edit_and_trash_an_airport(): void
    {
        $admin = $this->actingAsAdmin();
        $city = City::factory()->create();

        $this->post('/admin/airports', ['city_id' => $city->id, 'name' => 'Test Airport', 'code' => 'tst'])->assertRedirect('/admin/airports');

        $airport = Airport::query()->firstOrFail();
        $this->assertSame('TST', $airport->code);   // upper-cased

        $this->get('/admin/airports')->assertOk()->assertSee('Test Airport')->assertSee('TST');

        $this->put('/admin/airports/'.$airport->id, ['city_id' => $city->id, 'name' => 'Renamed', 'code' => 'TST'])->assertRedirect('/admin/airports');
        $this->assertSame('Renamed', $airport->fresh()->name);

        $this->delete('/admin/airports/'.$airport->id)->assertRedirect('/admin/airports')->assertSessionHas('success');

        // soft delete: the row stays, it is hidden, and it remembers who deleted it
        $this->assertSoftDeleted('airports', ['id' => $airport->id]);
        $this->assertSame($admin->id, Airport::withTrashed()->find($airport->id)->deleted_by);
        $this->get('/admin/airports')->assertDontSee('Renamed');
    }

    public function test_airport_is_validated(): void
    {
        $this->actingAsAdmin();
        $city = City::factory()->create();
        Airport::factory()->create(['code' => 'IST']);

        $this->post('/admin/airports', ['name' => '', 'code' => 'TOOLONG', 'city_id' => 999])->assertSessionHasErrors(['name', 'code', 'city_id']);
        $this->post('/admin/airports', ['city_id' => $city->id, 'name' => 'Dup', 'code' => 'ist'])->assertSessionHasErrors('code');   // taken (case does not matter)
        $this->post('/admin/airports', ['city_id' => $city->id, 'name' => 'Num', 'code' => 'A1B'])->assertSessionHasErrors('code');
    }

    public function test_an_airport_with_upcoming_flights_cannot_be_trashed(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create();

        $this->delete('/admin/airports/'.$flight->from_airport_id)->assertSessionHas('error');
        $this->assertNotSoftDeleted('airports', ['id' => $flight->from_airport_id]);

        // after the flight is gone it works
        $flight->trashBy(null);
        $this->delete('/admin/airports/'.$flight->from_airport_id)->assertSessionHas('success');
        $this->assertSoftDeleted('airports', ['id' => $flight->from_airport_id]);
    }

    public function test_a_city_with_airports_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $airport = Airport::factory()->create();

        $this->delete('/admin/cities/'.$airport->city_id)->assertSessionHas('error');
        $this->assertDatabaseHas('cities', ['id' => $airport->city_id]);

        // the trash still counts
        $airport->trashBy(null);
        $this->delete('/admin/cities/'.$airport->city_id)->assertSessionHas('error');
        $this->assertDatabaseHas('cities', ['id' => $airport->city_id]);
    }

    // ============================================================ flights

    public function test_admin_can_create_a_flight_and_all_seats_start_free(): void
    {
        $this->actingAsAdmin();
        $from = Airport::factory()->create();
        $to = Airport::factory()->create();

        $this->post('/admin/flights', $this->flightData($from, $to))->assertRedirect();

        $flight = Flight::query()->firstOrFail();
        $this->assertSame('FT100', $flight->flight_number);
        $this->assertSame(120, $flight->seats_total);
        $this->assertSame(120, $flight->seats_left);
        $this->assertSame('250.00', $flight->price);

        $this->get('/admin/flights')->assertOk()->assertSee('FT100');
        $this->get('/admin/flights/'.$flight->id)->assertOk()->assertSee('FT100')->assertSee('120');
        $this->get('/admin/flights/'.$flight->id.'/edit')->assertOk();
    }

    public function test_flight_is_validated(): void
    {
        $this->actingAsAdmin();
        $from = Airport::factory()->create();
        $to = Airport::factory()->create();
        $trashed = Airport::factory()->create();
        $trashed->trashBy(null);

        $this->post('/admin/flights', [])->assertSessionHasErrors(['from_airport_id', 'to_airport_id', 'airline', 'flight_number', 'departs_at', 'arrives_at', 'price', 'seats_total']);
        $this->post('/admin/flights', $this->flightData($from, $from))->assertSessionHasErrors('to_airport_id');                       // same airport
        $this->post('/admin/flights', $this->flightData($from, $trashed))->assertSessionHasErrors('to_airport_id');                    // airport in the trash
        $this->post('/admin/flights', $this->flightData($from, $to, ['departs_at' => now()->subDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('departs_at');
        $this->post('/admin/flights', $this->flightData($from, $to, ['arrives_at' => now()->addDays(3)->format('Y-m-d\TH:i')]))->assertSessionHasErrors('arrives_at');   // before it leaves
        $this->post('/admin/flights', $this->flightData($from, $to, ['seats_total' => 0]))->assertSessionHasErrors('seats_total');
        $this->post('/admin/flights', $this->flightData($from, $to, ['price' => -5]))->assertSessionHasErrors('price');

        $this->assertDatabaseCount('flights', 0);
    }

    public function test_the_seat_limit_cannot_go_below_the_seats_already_sold(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $this->booking($flight, 4);   // 4 sold, 6 left
        $this->assertSame(6, $flight->fresh()->seats_left);

        $data = $this->flightData($flight->fromAirport, $flight->toAirport);

        $this->put('/admin/flights/'.$flight->id, ['seats_total' => 3] + $data)->assertSessionHasErrors('seats_total');
        $this->assertSame(10, $flight->fresh()->seats_total);

        // raising the limit adds free seats, lowering it (but not below 4) removes free seats
        $this->put('/admin/flights/'.$flight->id, ['seats_total' => 20] + $data)->assertRedirect();
        $this->assertSame([20, 16], [$flight->fresh()->seats_total, $flight->fresh()->seats_left]);

        $this->put('/admin/flights/'.$flight->id, ['seats_total' => 5] + $data)->assertRedirect();
        $this->assertSame([5, 1], [$flight->fresh()->seats_total, $flight->fresh()->seats_left]);
    }

    public function test_the_airports_of_a_flight_with_bookings_cannot_change(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create();
        $other = Airport::factory()->create();
        $booking = $this->booking($flight);
        $data = $this->flightData($flight->fromAirport, $flight->toAirport);

        $this->put('/admin/flights/'.$flight->id, ['to_airport_id' => $other->id] + $data)->assertSessionHasErrors('from_airport_id');
        $this->assertNotSame($other->id, $flight->fresh()->to_airport_id);

        // price and time can change, the booking keeps its own price
        $this->put('/admin/flights/'.$flight->id, ['price' => '999.00'] + $data)->assertRedirect();
        $this->assertSame('999.00', $flight->fresh()->price);
        $this->assertSame('200.00', $booking->fresh()->price_per_passenger);

        // after the booking is cancelled the route can change
        app(BookingService::class)->cancel($booking);
        $this->put('/admin/flights/'.$flight->id, ['to_airport_id' => $other->id] + $data)->assertRedirect();
        $this->assertSame($other->id, $flight->fresh()->to_airport_id);
    }

    public function test_a_flight_with_active_bookings_cannot_be_trashed_but_a_clean_one_can(): void
    {
        $admin = $this->actingAsAdmin();
        $busy = Flight::factory()->create();
        $booking = $this->booking($busy);

        $this->delete('/admin/flights/'.$busy->id)->assertSessionHas('error');
        $this->assertNotSoftDeleted('flights', ['id' => $busy->id]);

        app(BookingService::class)->cancel($booking);   // now only a cancelled booking is left
        $this->delete('/admin/flights/'.$busy->id)->assertRedirect('/admin/flights')->assertSessionHas('success');
        $this->assertSoftDeleted('flights', ['id' => $busy->id]);
        $this->assertSame($admin->id, Flight::withTrashed()->find($busy->id)->deleted_by);
    }

    public function test_the_flight_page_shows_seats_and_the_passenger_list(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create(['seats_total' => 50, 'seats_left' => 50]);
        $this->booking($flight, 2);
        $this->booking($flight, 1, pay: false);

        $this->get('/admin/flights/'.$flight->id)
            ->assertOk()
            ->assertSee('Passenger 1')
            ->assertSee('Passenger 2')
            ->assertSee('Bookings of this flight (2)')
            ->assertSee('Confirmed')
            ->assertSee('Pending');

        $this->assertSame(47, $flight->fresh()->seats_left);
    }

    // ============================================================ bookings

    public function test_the_booking_list_and_detail_show_everything(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create();
        $user = User::factory()->create(['name' => 'Aman Berdiyev']);
        $booking = $this->booking($flight, 2, true, $user);

        $this->get('/admin/bookings')->assertOk()->assertSee($booking->code)->assertSee('Aman Berdiyev')->assertSee($flight->flight_number);
        $this->get('/admin/bookings?status=confirmed')->assertSee($booking->code);
        $this->get('/admin/bookings?status=pending')->assertDontSee($booking->code);
        $this->get('/admin/bookings?search='.substr($booking->code, 3, 4))->assertSee($booking->code);
        $this->get('/admin/bookings?search=nobody')->assertDontSee($booking->code);

        // the admin sees the FULL passport number (the API masks it)
        $this->get('/admin/bookings/'.$booking->id)
            ->assertOk()
            ->assertSee('AB123451')
            ->assertSee('Passenger 2')
            ->assertSee('Aman Berdiyev')
            ->assertSee('400.00');
    }

    public function test_an_unpaid_booking_shows_as_cancelled_after_the_payment_time_even_if_nobody_called_the_scheduler(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $booking = $this->booking($flight, 2, pay: false);

        $this->get('/admin/bookings?status=pending')->assertSee($booking->code);

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();

        $this->get('/admin/bookings?status=pending')->assertDontSee($booking->code);
        $this->get('/admin/bookings?status=cancelled')->assertSee($booking->code)->assertSee('payment timeout');
        $this->get('/admin/bookings/'.$booking->id)->assertSee('payment timeout')->assertSee('Nothing was paid');
        $this->assertSame(10, $flight->fresh()->seats_left);
    }

    public function test_staff_cancelling_always_refunds_everything_even_close_to_departure(): void
    {
        $admin = $this->actingAsAdmin();
        $hours = Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE;
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10, 'departs_at' => now()->addHours($hours - 2), 'arrives_at' => now()->addHours($hours + 1)]);
        $booking = $this->booking($flight, 2);   // 400 paid, the flight is inside the 24-hour line

        $this->post('/admin/bookings/'.$booking->id.'/cancel')->assertRedirect('/admin/bookings/'.$booking->id)->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(Booking::REASON_STAFF, $booking->cancel_reason);
        $this->assertSame($admin->id, $booking->cancelled_by_admin_id);
        $this->assertSame('0.00', $booking->cancellation_fee);   // no fee, the customer did not choose this
        $this->assertSame('400.00', $booking->refund_amount);
        $this->assertSame('paid', $booking->refund_status);
        $this->assertSame(10, $flight->fresh()->seats_left);

        $this->get('/admin/bookings/'.$booking->id)->assertSee('Cancelled by staff')->assertSee('400.00');

        // cancelling again is refused with a message
        $this->post('/admin/bookings/'.$booking->id.'/cancel')->assertSessionHas('error');
    }

    public function test_active_bookings_cannot_be_trashed_but_cancelled_ones_and_ones_of_departed_flights_can(): void
    {
        $admin = $this->actingAsAdmin();
        $flight = Flight::factory()->create();
        $active = $this->booking($flight);
        $pending = $this->booking($flight, 1, pay: false);

        $this->delete('/admin/bookings/'.$active->id)->assertSessionHas('error');
        $this->delete('/admin/bookings/'.$pending->id)->assertSessionHas('error');
        $this->assertNotSoftDeleted('bookings', ['id' => $active->id]);
        $this->assertNotSoftDeleted('bookings', ['id' => $pending->id]);

        // cancelled: allowed
        $this->post('/admin/bookings/'.$active->id.'/cancel');
        $this->delete('/admin/bookings/'.$active->id)->assertRedirect('/admin/bookings')->assertSessionHas('success');
        $this->assertSoftDeleted('bookings', ['id' => $active->id]);
        $this->assertSame($admin->id, Booking::withTrashed()->find($active->id)->deleted_by);
        $this->get('/admin/bookings')->assertDontSee($active->code);

        // the flight left: a confirmed booking may be cleaned up too
        $left = Flight::factory()->create();
        $old = $this->booking($left);
        $left->departs_at = now()->subDay();
        $left->arrives_at = now()->subDay()->addHours(3);
        $left->save();

        $this->delete('/admin/bookings/'.$old->id)->assertSessionHas('success');
        $this->assertSoftDeleted('bookings', ['id' => $old->id]);
    }

    // ============================================================ users with bookings

    public function test_a_user_with_active_bookings_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);
        $user = User::factory()->create();
        $booking = $this->booking($flight, 2, true, $user);

        $this->delete('/admin/users/'.$user->id)->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        app(BookingService::class)->cancel($booking);   // seats go back
        $this->assertSame(10, $flight->fresh()->seats_left);

        $this->delete('/admin/users/'.$user->id)->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    // ============================================================ permissions

    public function test_booking_permissions_are_separate(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->booking($flight);
        $cancelled = Booking::factory()->cancelled()->create();

        // view only
        $this->actingAsAdmin(['bookings' => ['view']], 'viewer');
        $this->get('/admin/bookings')->assertOk();
        $this->get('/admin/bookings/'.$booking->id)->assertOk()->assertDontSee('Cancel booking')->assertDontSee('Move to trash');
        $this->post('/admin/bookings/'.$booking->id.'/cancel')->assertForbidden();
        $this->delete('/admin/bookings/'.$cancelled->id)->assertForbidden();
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->fresh()->status);

        // may cancel, may not delete
        $this->actingAsAdmin(['bookings' => ['view', 'update']], 'canceller');
        $this->get('/admin/bookings/'.$booking->id)->assertSee('Cancel booking');
        $this->post('/admin/bookings/'.$booking->id.'/cancel')->assertRedirect();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->delete('/admin/bookings/'.$booking->id)->assertForbidden();

        // may delete, may not cancel
        $other = $this->booking(Flight::factory()->create());
        $this->actingAsAdmin(['bookings' => ['view', 'delete']], 'cleaner');
        $this->post('/admin/bookings/'.$other->id.'/cancel')->assertForbidden();
        $this->delete('/admin/bookings/'.$booking->id)->assertSessionHas('success');
    }

    public function test_flight_and_airport_pages_follow_their_permissions(): void
    {
        $flight = Flight::factory()->create();

        $this->actingAsAdmin(['flights' => ['view']], 'viewer');
        $this->get('/admin/flights')->assertOk();
        $this->get('/admin/flights/'.$flight->id)->assertOk();
        $this->get('/admin/flights/create')->assertForbidden();
        $this->get('/admin/flights/'.$flight->id.'/edit')->assertForbidden();
        $this->delete('/admin/flights/'.$flight->id)->assertForbidden();
        $this->get('/admin/airports')->assertForbidden();
        $this->post('/admin/airports', [])->assertForbidden();
    }

    // ============================================================ trash

    public function test_the_trash_is_closed_to_a_role_without_delete_rights(): void
    {
        $this->actingAsAdmin(['bookings' => ['view', 'update'], 'flights' => ['view']], 'nobody');

        $this->get('/admin/trash')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Trash');   // no menu link either
    }

    public function test_a_super_admin_sees_everything_in_the_trash_and_who_deleted_it(): void
    {
        $helper = $this->createAdmin(['flights' => ['view', 'delete'], 'airports' => ['view', 'delete']], false, 'helper');
        $flight = Flight::factory()->create();
        $airport = Airport::factory()->create();
        $flight->trashBy($helper);
        $airport->trashBy(null);

        $this->actingAsAdmin();
        $this->get('/admin/trash')
            ->assertOk()
            ->assertSee($flight->flight_number)
            ->assertSee($airport->name)
            ->assertSee('Helper')                 // who deleted
            ->assertSee('Flights')->assertSee('Airports')->assertSee('Bookings');
    }

    public function test_others_see_only_what_they_trashed_themselves_and_only_in_sections_they_may_delete(): void
    {
        $me = $this->createAdmin(['flights' => ['view', 'delete'], 'bookings' => ['view']], false, 'me');
        $colleague = $this->createAdmin(['flights' => ['view', 'delete']], false, 'colleague');

        $mine = Flight::factory()->create(['flight_number' => 'MINE1']);
        $theirs = Flight::factory()->create(['flight_number' => 'THEIRS1']);
        $mine->trashBy($me);
        $theirs->trashBy($colleague);
        $airport = Airport::factory()->create(['name' => 'Hidden Airport Name']);
        $airport->trashBy($me);   // I trashed it, but my role has no airports.delete (any more)

        $this->actingAs($me, 'admin');
        $this->get('/admin/trash')
            ->assertOk()
            ->assertSee('MINE1')
            ->assertDontSee('THEIRS1')
            ->assertDontSee('Hidden Airport Name')
            ->assertDontSee('Airports');            // that section is not shown at all
    }

    public function test_restore_and_delete_for_good_work_on_own_records_only(): void
    {
        $me = $this->createAdmin(['flights' => ['view', 'delete']], false, 'me');
        $colleague = $this->createAdmin(['flights' => ['view', 'delete']], false, 'colleague');
        $mine = Flight::factory()->create();
        $theirs = Flight::factory()->create();
        $mine->trashBy($me);
        $theirs->trashBy($colleague);

        $this->actingAs($me, 'admin');

        // somebody else's record looks like it does not exist
        $this->post('/admin/trash/flights/'.$theirs->id.'/restore')->assertNotFound();
        $this->delete('/admin/trash/flights/'.$theirs->id)->assertNotFound();
        $this->assertSoftDeleted('flights', ['id' => $theirs->id]);

        // my own: restore
        $this->post('/admin/trash/flights/'.$mine->id.'/restore')->assertSessionHas('success');
        $this->assertNotSoftDeleted('flights', ['id' => $mine->id]);
        $this->assertNull(Flight::find($mine->id)->deleted_by);

        // my own: for good
        Flight::find($mine->id)->trashBy($me);   // a fresh object: $mine still remembers the old trashed state
        $this->delete('/admin/trash/flights/'.$mine->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('flights', ['id' => $mine->id]);

        // a Super Admin can touch both
        $this->actingAsAdmin();
        $this->post('/admin/trash/flights/'.$theirs->id.'/restore')->assertSessionHas('success');
        $this->assertNotSoftDeleted('flights', ['id' => $theirs->id]);
    }

    public function test_the_trash_checks_the_permission_of_the_section(): void
    {
        $me = $this->createAdmin(['flights' => ['view', 'delete']], false, 'me');
        $airport = Airport::factory()->create();
        $airport->trashBy($me);   // trashed by me, but I may not delete airports

        $this->actingAs($me, 'admin');
        $this->post('/admin/trash/airports/'.$airport->id.'/restore')->assertForbidden();
        $this->delete('/admin/trash/airports/'.$airport->id)->assertForbidden();
        $this->post('/admin/trash/unknown/1/restore')->assertNotFound();
        $this->assertSoftDeleted('airports', ['id' => $airport->id]);
    }

    public function test_a_booking_cannot_be_restored_before_its_flight(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create();
        $booking = $this->booking($flight);
        app(BookingService::class)->cancel($booking);
        $booking->trashBy(null);
        $flight->trashBy(null);

        $this->post('/admin/trash/bookings/'.$booking->id.'/restore')->assertSessionHas('error');
        $this->assertSoftDeleted('bookings', ['id' => $booking->id]);

        $this->post('/admin/trash/flights/'.$flight->id.'/restore')->assertSessionHas('success');
        $this->post('/admin/trash/bookings/'.$booking->id.'/restore')->assertSessionHas('success');
        $this->assertNotSoftDeleted('bookings', ['id' => $booking->id]);
    }

    public function test_a_flight_cannot_be_restored_before_its_airports(): void
    {
        $this->actingAsAdmin();
        $flight = Flight::factory()->create();
        $flight->trashBy(null);
        $flight->fromAirport->trashBy(null);

        $this->post('/admin/trash/flights/'.$flight->id.'/restore')->assertSessionHas('error');
        $this->assertSoftDeleted('flights', ['id' => $flight->id]);
    }

    public function test_delete_for_good_is_blocked_while_other_records_still_point_to_it(): void
    {
        $this->actingAsAdmin();

        // a flight with a booking (even a cancelled one)
        $flight = Flight::factory()->create();
        $booking = $this->booking($flight);
        app(BookingService::class)->cancel($booking);
        $flight->trashBy(null);

        $this->delete('/admin/trash/flights/'.$flight->id)->assertSessionHas('error');
        $this->assertDatabaseHas('flights', ['id' => $flight->id]);

        // the booking goes for good first, then the flight can go
        $booking->trashBy(null);
        $this->delete('/admin/trash/bookings/'.$booking->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        $this->assertDatabaseCount('booking_passengers', 0);   // passengers went with it

        $this->delete('/admin/trash/flights/'.$flight->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('flights', ['id' => $flight->id]);

        // an airport that still has a flight (in the trash)
        $other = Flight::factory()->create();
        $other->trashBy(null);
        $other->fromAirport->trashBy(null);
        $this->delete('/admin/trash/airports/'.$other->from_airport_id)->assertSessionHas('error');
        $this->assertDatabaseHas('airports', ['id' => $other->from_airport_id]);
    }

    public function test_the_dashboard_has_the_new_cards(): void
    {
        $this->actingAsAdmin();
        Flight::factory()->create();

        $this->get('/admin')->assertOk()->assertSee('Bookings')->assertSee('Upcoming flights')->assertSee('Airports');
    }
}
