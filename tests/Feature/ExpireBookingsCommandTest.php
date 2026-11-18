<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireBookingsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function passengers(int $count): array
    {
        return array_map(fn ($i) => ['full_name' => 'P'.$i, 'passport_number' => 'AB12345'.$i, 'birth_date' => '1990-01-01'], range(1, $count));
    }

    public function test_unpaid_bookings_are_cancelled_after_the_payment_time_and_the_seats_go_back(): void
    {
        $service = app(BookingService::class);
        $flight = Flight::factory()->create(['seats_total' => 10, 'seats_left' => 10]);

        $late = $service->create(User::factory()->create(), $flight->id, $this->passengers(2));
        $paid = $service->pay($service->create(User::factory()->create(), $flight->id, $this->passengers(1)));
        $this->assertSame(7, $flight->fresh()->seats_left);

        $this->travel(Booking::PAYMENT_TIMEOUT_MINUTES + 1)->minutes();
        $fresh = $service->create(User::factory()->create(), $flight->id, $this->passengers(1)); // made just now, still in time

        $this->artisan('bookings:expire')->expectsOutput('Cancelled 1 unpaid booking(s).')->assertSuccessful();

        $late->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $late->status);
        $this->assertSame(Booking::REASON_PAYMENT_TIMEOUT, $late->cancel_reason);
        $this->assertNotNull($late->cancelled_at);
        $this->assertNull($late->cancelled_by_admin_id);

        $this->assertSame(Booking::STATUS_CONFIRMED, $paid->fresh()->status);   // paid ones are left alone
        $this->assertSame(Booking::STATUS_PENDING, $fresh->fresh()->status);    // still has time

        // 10 - paid(1) - fresh(1) = 8: the 2 seats of the late booking came back
        $this->assertSame(8, $flight->fresh()->seats_left);

        // running it again does nothing
        $this->artisan('bookings:expire')->expectsOutput('Cancelled 0 unpaid booking(s).')->assertSuccessful();
        $this->assertSame(8, $flight->fresh()->seats_left);
    }

    public function test_the_command_is_scheduled_every_minute(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command, 'bookings:expire'));

        $this->assertCount(1, $events);
        $this->assertSame('* * * * *', $events->first()->expression);
    }

    public function test_the_three_rules_are_constants(): void
    {
        // If you change a number in App\Models\Booking this test shows what the rules are now.
        $this->assertSame(5, Booking::PAYMENT_TIMEOUT_MINUTES);
        $this->assertSame(24, Booking::FULL_REFUND_HOURS_BEFORE_DEPARTURE);
        $this->assertSame(40, Booking::LATE_CANCELLATION_FEE_PERCENT);
    }
}
