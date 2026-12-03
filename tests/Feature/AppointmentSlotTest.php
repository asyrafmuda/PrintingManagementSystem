<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\AppointmentSlotService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentSlotTest extends TestCase
{
    use RefreshDatabase;

    protected AppointmentSlotService $slots;

    protected function setUp(): void
    {
        parent::setUp();

        // Isnin, 7 Dis 2026, 8 pagi
        Carbon::setTestNow('2026-12-07 08:00:00');
        $this->slots = app(AppointmentSlotService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_weekday_and_weekend_opening_hours(): void
    {
        $weekday = $this->slots->availableSlots('2026-12-07');
        $this->assertCount(8, $weekday);
        $this->assertSame('8:00 PM', reset($weekday));
        $this->assertArrayHasKey('2026-12-07 21:45:00', $weekday);
        $this->assertArrayNotHasKey('2026-12-07 22:00:00', $weekday);

        $this->assertCount(32, $this->slots->availableSlots('2026-12-12'));
    }

    public function test_booked_slots_are_excluded_but_cancelled_ones_are_free(): void
    {
        Appointment::query()->create(['name' => 'Aina', 'scheduled_at' => '2026-12-07 20:30:00']);
        Appointment::query()->create(['name' => 'Batal', 'scheduled_at' => '2026-12-07 21:00:00', 'status' => AppointmentStatus::Batal]);

        $slots = $this->slots->availableSlots('2026-12-07');

        $this->assertArrayNotHasKey('2026-12-07 20:30:00', $slots);
        $this->assertArrayHasKey('2026-12-07 21:00:00', $slots);
        $this->assertFalse($this->slots->isAvailable('2026-12-07 20:30:00'));
        $this->assertTrue($this->slots->overlaps('2026-12-07 20:20:00', 15));
        $this->assertFalse($this->slots->overlaps('2026-12-07 20:15:00', 15));
    }

    public function test_past_and_too_far_dates_have_no_slots(): void
    {
        Carbon::setTestNow('2026-12-07 20:40:00');

        $this->assertCount(5, $this->slots->availableSlots('2026-12-07'));
        $this->assertSame([], $this->slots->availableSlots('2026-12-06'));
        $this->assertSame([], $this->slots->availableSlots('2026-12-30'));
    }

    public function test_appointment_can_be_converted_to_order(): void
    {
        $service = Service::factory()->withTiers([1 => 12])->create(['needs_appointment' => true]);
        $appointment = Appointment::query()->create([
            'name' => 'Puan Siti',
            'phone' => '012-345 6789',
            'service_id' => $service->id,
            'scheduled_at' => '2026-12-07 20:00:00',
        ]);

        $order = $appointment->createOrder();

        $this->assertEquals(12, (float) $order->total);
        $this->assertSame('Puan Siti', $order->customer->name);
        $this->assertSame($order->id, $appointment->refresh()->order_id);
        $this->assertSame($order->id, $appointment->createOrder()->id);
    }
}
