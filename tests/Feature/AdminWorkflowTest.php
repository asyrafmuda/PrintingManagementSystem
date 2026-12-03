<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\ExpenseCategory;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\StockItems\Pages\ListStockItems;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StockItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected StockItem $paper;

    protected Service $print;

    protected \Closure $undoRepeaterFake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->undoRepeaterFake = Repeater::fake();
        $this->actingAs(User::factory()->admin()->create());

        $this->paper = StockItem::query()->create(['name' => 'Kertas A4', 'unit' => 'keping']);
        $this->paper->adjust(500, StockMovementType::Laras);

        $this->print = Service::factory()->withTiers([1 => 0.20, 50 => 0.15])->create(['name' => 'Print A4', 'material_cost' => 0.05, 'machine_cost' => 0.02]);
        $this->print->stockUsages()->create(['stock_item_id' => $this->paper->id, 'quantity_per_unit' => 1]);
    }

    protected function tearDown(): void
    {
        ($this->undoRepeaterFake)();

        parent::tearDown();
    }

    public function test_admin_can_create_order_and_stock_is_deducted_when_ready(): void
    {
        $customer = Customer::factory()->create();

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'status' => OrderStatus::Siap->value,
                'items' => [
                    ['service_id' => $this->print->id, 'quantity' => 100, 'unit_price' => '0.15', 'description' => 'Modul Sains'],
                ],
                'discount' => 1,
                'amount_paid' => 5,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $order = Order::query()->with('items')->sole();

        $this->assertEquals(15, (float) $order->subtotal);
        $this->assertEquals(14, (float) $order->total);
        $this->assertSame(PaymentStatus::Separa, $order->payment_status);
        $this->assertSame('Modul Sains', $order->items->first()->description);
        $this->assertEquals(400, (float) $this->paper->refresh()->quantity);
    }

    public function test_unit_price_is_filled_from_tiers_when_service_and_quantity_change(): void
    {
        Livewire::test(CreateOrder::class)
            ->fillForm(['items' => [['service_id' => $this->print->id, 'quantity' => 1]]])
            ->assertSchemaStateSet(fn (array $state) => $this->assertEquals(0.20, (float) $state['items'][0]['unit_price']))
            ->fillForm(['items' => [['service_id' => $this->print->id, 'quantity' => 60]]])
            ->assertSchemaStateSet(fn (array $state) => $this->assertEquals(0.15, (float) $state['items'][0]['unit_price']));
    }

    public function test_order_requires_customer_and_items(): void
    {
        Livewire::test(CreateOrder::class)
            ->fillForm(['customer_id' => null, 'items' => []])
            ->call('create')
            ->assertHasFormErrors(['customer_id' => 'required', 'items' => 'min']);
    }

    public function test_edit_order_status_change_syncs_stock(): void
    {
        $order = $this->makeOrder(20);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => OrderStatus::Siap->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(480, (float) $this->paper->refresh()->quantity);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => OrderStatus::Batal->value])
            ->call('save');

        $this->assertEquals(500, (float) $this->paper->refresh()->quantity);
    }

    public function test_table_actions_advance_status_and_record_payment(): void
    {
        $order = $this->makeOrder(10);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('advance')->table($order))
            ->callAction(TestAction::make('advance')->table($order));

        $this->assertSame(OrderStatus::Siap, $order->refresh()->status);
        $this->assertEquals(490, (float) $this->paper->refresh()->quantity);

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('recordPayment')->table($order), ['amount' => 2, 'payment_method' => 'duitnow'])
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame(PaymentStatus::Dibayar, $order->payment_status);
        $this->assertSame('duitnow', $order->payment_method->value);
    }

    public function test_stock_adjust_action_sets_counted_quantity(): void
    {
        Livewire::test(ListStockItems::class)
            ->callAction(TestAction::make('adjustStock')->table($this->paper), ['mode' => 'count', 'quantity' => 420, 'notes' => 'Kira hujung bulan'])
            ->assertHasNoFormErrors();

        $this->assertEquals(420, (float) $this->paper->refresh()->quantity);
        $this->assertSame('Kira hujung bulan', $this->paper->movements()->first()->notes);
    }

    public function test_recording_stock_purchase_adds_stock(): void
    {
        Livewire::test(CreateExpense::class)
            ->fillForm([
                'date' => today()->toDateString(),
                'category' => ExpenseCategory::Stok->value,
                'description' => 'Kertas A4 1 rim',
                'amount' => 12.5,
                'stock_item_id' => $this->paper->id,
                'stock_quantity' => 500,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(1000, (float) $this->paper->refresh()->quantity);
        $this->assertEquals(0.025, (float) $this->paper->cost_per_unit);
    }

    public function test_stock_fields_are_required_for_stock_purchases(): void
    {
        Livewire::test(CreateExpense::class)
            ->fillForm([
                'category' => ExpenseCategory::Stok->value,
                'description' => 'Dakwat',
                'amount' => 30,
            ])
            ->call('create')
            ->assertHasFormErrors(['stock_item_id' => 'required', 'stock_quantity' => 'required']);
    }

    public function test_service_can_be_created_with_price_tiers_and_stock_usage(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Gambar 4R',
                'category' => 'gambar',
                'unit' => 'keping',
                'material_cost' => 0.45,
                'machine_cost' => 0.05,
                'priceTiers' => [
                    ['min_quantity' => 1, 'price' => 1.5],
                    ['min_quantity' => 10, 'price' => 1],
                ],
                'stockUsages' => [
                    ['stock_item_id' => $this->paper->id, 'quantity_per_unit' => 1],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Service::query()->where('name', 'Gambar 4R')->sole();

        $this->assertSame(1.0, $service->priceFor(12));
        $this->assertCount(1, $service->stockUsages);
    }

    public function test_duplicate_tier_quantities_are_rejected(): void
    {
        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Servis X',
                'category' => 'cetak',
                'unit' => 'muka',
                'priceTiers' => [
                    ['min_quantity' => 1, 'price' => 1],
                    ['min_quantity' => 1, 'price' => 2],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['priceTiers.0.min_quantity']);
    }

    public function test_settings_can_be_saved(): void
    {
        Livewire::test(Settings::class)
            ->fillForm([
                'business_name' => 'Ash Print',
                'business_whatsapp' => '0123456789',
                'weekday_start' => '19:30',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Ash Print', Setting::get('business_name'));
        $this->assertSame('19:30', Setting::get('weekday_start'));
    }

    public function test_customer_can_be_created(): void
    {
        Livewire::test(CreateCustomer::class)
            ->fillForm(['name' => 'Cikgu Aminah', 'phone' => '013-111 2222', 'type' => 'cikgu', 'school' => 'SK Wangsa Maju'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('customers', ['name' => 'Cikgu Aminah', 'type' => 'cikgu']);
    }

    public function test_appointment_create_order_action(): void
    {
        $passport = Service::factory()->withTiers([1 => 12])->create(['needs_appointment' => true]);
        $appointment = Appointment::query()->create([
            'name' => 'Encik Ali',
            'phone' => '019-888 7777',
            'service_id' => $passport->id,
            'scheduled_at' => now()->addDay()->setTime(20, 0),
        ]);

        Livewire::test(ListAppointments::class)
            ->callAction(TestAction::make('createOrder')->table($appointment))
            ->assertRedirect();

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Selesai, $appointment->status);
        $this->assertEquals(12, (float) $appointment->order->total);
    }

    protected function makeOrder(int $quantity): Order
    {
        $order = Order::factory()->create();
        $order->items()->create(['service_id' => $this->print->id, 'quantity' => $quantity, 'unit_price' => $this->print->priceFor($quantity)]);

        return $order->refresh();
    }
}
