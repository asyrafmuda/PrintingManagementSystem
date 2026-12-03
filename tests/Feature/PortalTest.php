<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Portal\Pages\Auth\Register;
use App\Filament\Portal\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Portal\Resources\Appointments\Pages\ListAppointments as PortalListAppointments;
use App\Filament\Portal\Resources\Orders\OrderResource as PortalOrderResource;
use App\Filament\Portal\Resources\Orders\Pages\CreateOrder;
use App\Filament\Portal\Resources\Orders\Pages\ListOrders;
use App\Filament\Portal\Widgets\RecentOrders;
use App\Filament\Portal\Widgets\Welcome;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Service $print;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('portal');

        $this->user = User::factory()->create(['name' => 'Cikgu Lina', 'phone' => '012-111 2222']);
        $this->user->customerProfile();

        $this->print = Service::factory()->withTiers([1 => 0.20, 50 => 0.15])->create(['name' => 'Print A4']);
    }

    public function test_guest_can_register_as_customer(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Puan Rohana',
                'phone' => '019-555 4444',
                'type' => 'ibu_bapa',
                'school' => 'SK Setapak',
                'email' => 'rohana@contoh.test',
                'password' => 'rahsia-sangat-123',
                'passwordConfirmation' => 'rahsia-sangat-123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'rohana@contoh.test')->sole();

        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame('019-555 4444', $user->customer->phone);
        $this->assertSame('ibu_bapa', $user->customer->type->value);
        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_order_uses_server_side_prices(): void
    {
        Storage::fake('local');
        $undo = Repeater::fake();
        $this->actingAs($this->user);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'items' => [
                    ['service_id' => $this->print->id, 'quantity' => 60, 'description' => 'Latihan Matematik', 'unit_price' => 0.01],
                ],
                'fulfillment' => 'ambil',
                'customer_notes' => 'Depan belakang',
                'attachments' => [UploadedFile::fake()->create('latihan.pdf', 200, 'application/pdf')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $undo();

        $order = Order::query()->with('items')->sole();

        $this->assertSame($this->user->customer->id, $order->customer_id);
        $this->assertSame(OrderSource::Portal, $order->source);
        $this->assertSame(OrderStatus::Baru, $order->status);
        $this->assertEquals(0.15, (float) $order->items->first()->unit_price);
        $this->assertEquals(9.00, (float) $order->total);
        $this->assertEquals(0, (float) $order->amount_paid);
        $this->assertCount(1, $order->attachments);
        Storage::disk('local')->assertExists($order->attachments[0]);
    }

    public function test_customer_cannot_order_hidden_services(): void
    {
        $hidden = Service::factory()->withTiers([1 => 1])->create(['is_public' => false]);
        $undo = Repeater::fake();
        $this->actingAs($this->user);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'items' => [['service_id' => $hidden->id, 'quantity' => 1]],
                'fulfillment' => 'ambil',
            ])
            ->call('create')
            ->assertHasFormErrors(['items.0.service_id']);

        $undo();

        $this->assertSame(0, Order::query()->count());
    }

    public function test_customer_only_sees_own_orders(): void
    {
        $mine = Order::factory()->create(['customer_id' => $this->user->customer->id]);
        $theirs = Order::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        $this->actingAs($this->user);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);

        $this->get(PortalOrderResource::getUrl('view', ['record' => $mine], panel: 'portal'))->assertOk();
        $this->get(PortalOrderResource::getUrl('view', ['record' => $theirs], panel: 'portal'))->assertNotFound();
    }

    public function test_customer_can_cancel_new_order_only(): void
    {
        $order = Order::factory()->create(['customer_id' => $this->user->customer->id]);
        $this->actingAs($this->user);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('cancel')->table($order));

        $this->assertSame(OrderStatus::Batal, $order->refresh()->status);

        $processing = Order::factory()->create(['customer_id' => $this->user->customer->id, 'status' => OrderStatus::Diproses]);

        Livewire::test(ListOrders::class)
            ->assertActionHidden(TestAction::make('cancel')->table($processing));
    }

    public function test_customer_can_book_free_slot_and_not_taken_slot(): void
    {
        Carbon::setTestNow('2026-12-07 08:00:00');
        $passport = Service::factory()->withTiers([1 => 12])->create(['needs_appointment' => true, 'name' => 'Gambar passport']);
        Appointment::query()->create(['name' => 'Orang lain', 'scheduled_at' => '2026-12-07 20:00:00']);
        $this->actingAs($this->user);

        Livewire::test(CreateAppointment::class)
            ->fillForm(['service_id' => $passport->id, 'date' => '2026-12-07', 'scheduled_at' => '2026-12-07 20:00:00'])
            ->call('create')
            ->assertHasFormErrors(['scheduled_at']);

        Livewire::test(CreateAppointment::class)
            ->fillForm(['service_id' => $passport->id, 'date' => '2026-12-07', 'scheduled_at' => '2026-12-07 20:15:00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $booking = Appointment::query()->where('customer_id', $this->user->customer->id)->sole();

        $this->assertSame('Cikgu Lina', $booking->name);
        $this->assertSame('012-111 2222', $booking->phone);
        $this->assertSame(AppointmentStatus::Dijadual, $booking->status);
        $this->assertSame('2026-12-07 20:15:00', $booking->scheduled_at->format('Y-m-d H:i:s'));

        Livewire::test(PortalListAppointments::class)
            ->assertCanSeeTableRecords([$booking])
            ->callAction(TestAction::make('cancel')->table($booking));

        $this->assertSame(AppointmentStatus::Batal, $booking->refresh()->status);

        Carbon::setTestNow();
    }

    public function test_portal_pages_and_widgets_render(): void
    {
        Order::factory()->create(['customer_id' => $this->user->customer->id]);
        $this->actingAs($this->user);

        $this->get('/portal')->assertOk();
        $this->get('/portal/pesanan')->assertOk();
        $this->get('/portal/pesanan/create')->assertOk();
        $this->get('/portal/janji-temu')->assertOk();
        $this->get('/portal/janji-temu/create')->assertOk();
        $this->get('/portal/profile')->assertOk();

        Livewire::test(Welcome::class)->assertSee('Cikgu Lina');
        Livewire::test(RecentOrders::class)->assertOk();
    }
}
