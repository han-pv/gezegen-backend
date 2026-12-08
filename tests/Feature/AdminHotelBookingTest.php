<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\User;
use App\Services\HotelBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin panel: hotel rooms, hotel bookings, their trash, and who may do what.
 */
class AdminHotelBookingTest extends TestCase
{
    use RefreshDatabase;

    private function booking(Room $room, bool $pay = true, ?User $user = null, int $checkInDays = 10): HotelBooking
    {
        $service = app(HotelBookingService::class);
        $booking = $service->create($user ?? User::factory()->create(), [
            'room_id' => $room->id,
            'check_in' => now()->addDays($checkInDays)->toDateString(),
            'check_out' => now()->addDays($checkInDays + 2)->toDateString(),
            'rooms_count' => 1,
            'guests_count' => 1,
            'guest_name' => 'Guest One',
        ]);

        return $pay ? $service->pay($booking) : $booking;
    }

    private function roomData(array $override = []): array
    {
        return $override + [
            'name' => 'Deluxe room',
            'description' => 'Big bed, big window.',
            'max_guests' => 2,
            'beds' => '1 king bed',
            'size_m2' => 30,
            'price_per_night' => '750.00',
            'quantity' => 4,
            'is_active' => '1',
        ];
    }

    // ============================================================ rooms

    public function test_admin_can_add_edit_and_delete_rooms(): void
    {
        $this->actingAsAdmin();
        $hotel = Hotel::factory()->create();

        $this->post("/admin/hotels/{$hotel->id}/rooms", $this->roomData())->assertRedirect("/admin/hotels/{$hotel->id}/rooms");
        $room = Room::query()->firstOrFail();
        $this->assertSame($hotel->id, $room->hotel_id);
        $this->assertSame(4, $room->quantity);

        $this->get("/admin/hotels/{$hotel->id}/rooms")->assertOk()->assertSee('Deluxe room')->assertSee('750.00 TMT');
        $this->get('/admin/hotels')->assertOk()->assertSee('Rooms (1)');

        $this->put("/admin/hotels/{$hotel->id}/rooms/{$room->id}", $this->roomData(['price_per_night' => '800', 'is_active' => '0']))->assertRedirect();
        $this->assertSame('800.00', $room->fresh()->price_per_night);
        $this->assertFalse($room->fresh()->is_active);

        $this->delete("/admin/hotels/{$hotel->id}/rooms/{$room->id}")->assertRedirect();
        $this->assertModelMissing($room);
    }

    public function test_a_room_of_another_hotel_cannot_be_edited_through_this_hotel(): void
    {
        $this->actingAsAdmin();
        $room = Room::factory()->create();
        $other = Hotel::factory()->create();

        $this->get("/admin/hotels/{$other->id}/rooms/{$room->id}/edit")->assertNotFound();
    }

    public function test_room_and_hotel_with_bookings_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $room = Room::factory()->create();
        $this->booking($room);

        $this->delete("/admin/hotels/{$room->hotel_id}/rooms/{$room->id}")->assertSessionHas('error');
        $this->assertModelExists($room);

        $this->delete("/admin/hotels/{$room->hotel_id}")->assertSessionHas('error');
        $this->assertModelExists($room->hotel);
    }

    public function test_hotels_view_permission_can_see_rooms_but_not_change_them(): void
    {
        $this->actingAsAdmin(['hotels' => ['view']]);
        $room = Room::factory()->create();

        $this->get("/admin/hotels/{$room->hotel_id}/rooms")->assertOk()->assertDontSee('New room');
        $this->get("/admin/hotels/{$room->hotel_id}/rooms/create")->assertForbidden();
        $this->post("/admin/hotels/{$room->hotel_id}/rooms", $this->roomData())->assertForbidden();
        $this->delete("/admin/hotels/{$room->hotel_id}/rooms/{$room->id}")->assertForbidden();
    }

    // ============================================================ hotel bookings

    public function test_admin_sees_hotel_bookings_and_staff_cancel_gives_everything_back(): void
    {
        $admin = $this->actingAsAdmin();
        $room = Room::factory()->create(['price_per_night' => 300]);
        // Check-in tomorrow: a customer would pay a fee, staff never does.
        $booking = $this->booking($room, checkInDays: 1);

        $this->get('/admin/hotel-bookings')->assertOk()->assertSee($booking->code)->assertSee($room->hotel->name);
        $this->get('/admin/hotel-bookings?search='.$booking->code)->assertOk()->assertSee($booking->code);
        $this->get("/admin/hotel-bookings/{$booking->id}")->assertOk()->assertSee('Guest One');

        $this->post("/admin/hotel-bookings/{$booking->id}/cancel")->assertRedirect()->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(HotelBooking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(HotelBooking::REASON_STAFF, $booking->cancel_reason);
        $this->assertSame($admin->id, $booking->cancelled_by_admin_id);
        $this->assertSame('0.00', $booking->cancellation_fee);
        $this->assertSame('600.00', $booking->refund_amount);
    }

    public function test_only_cancelled_or_finished_hotel_bookings_go_to_the_trash_and_can_come_back(): void
    {
        $this->actingAsAdmin();
        $booking = $this->booking(Room::factory()->create());

        $this->delete("/admin/hotel-bookings/{$booking->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($booking);

        $this->post("/admin/hotel-bookings/{$booking->id}/cancel");
        $this->delete("/admin/hotel-bookings/{$booking->id}")->assertRedirect('/admin/hotel-bookings');
        $this->assertSoftDeleted($booking);

        $this->get('/admin/trash')->assertOk()->assertSee('Hotel bookings')->assertSee($booking->code);

        $this->post("/admin/trash/hotel_bookings/{$booking->id}/restore")->assertSessionHas('success');
        $this->assertNotSoftDeleted($booking);

        $booking->fresh()->trashBy(null);
        $this->delete("/admin/trash/hotel_bookings/{$booking->id}")->assertSessionHas('success');
        $this->assertModelMissing($booking);
    }

    public function test_hotel_bookings_need_their_own_permission(): void
    {
        $booking = HotelBooking::factory()->create();

        $this->actingAsAdmin(['bookings' => ['view']], 'flights-only');
        $this->get('/admin/hotel-bookings')->assertForbidden();
        $this->get("/admin/hotel-bookings/{$booking->id}")->assertForbidden();

        $this->actingAsAdmin(['hotel_bookings' => ['view']], 'viewer');
        $this->get('/admin/hotel-bookings')->assertOk();
        $this->post("/admin/hotel-bookings/{$booking->id}/cancel")->assertForbidden();
        $this->delete("/admin/hotel-bookings/{$booking->id}")->assertForbidden();
    }

    public function test_a_user_with_an_upcoming_stay_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $this->booking(Room::factory()->create(), user: $user);

        $this->delete("/admin/users/{$user->id}")->assertSessionHas('error');
        $this->assertModelExists($user);
    }
}
