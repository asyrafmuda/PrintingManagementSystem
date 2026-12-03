<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Service;
use App\Models\StockItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    protected StockItem $paper;

    protected Service $photo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paper = StockItem::query()->create(['name' => 'Kertas foto 4R', 'unit' => 'keping', 'reorder_level' => 20]);
        $this->paper->adjust(100, StockMovementType::Laras, 'Stok awal');

        $this->photo = Service::factory()->withTiers([1 => 1.5])->create();
        $this->photo->stockUsages()->create(['stock_item_id' => $this->paper->id, 'quantity_per_unit' => 1]);
    }

    protected function orderFor(int $quantity): Order
    {
        $order = Order::factory()->create();
        $order->items()->create(['service_id' => $this->photo->id, 'quantity' => $quantity, 'unit_price' => 1.5]);

        return $order->refresh();
    }

    protected function paperLeft(): float
    {
        return (float) $this->paper->refresh()->quantity;
    }

    public function test_stock_is_deducted_once_when_order_is_ready(): void
    {
        $order = $this->orderFor(7);

        $order->transitionTo(OrderStatus::Diproses);
        $this->assertEquals(100, $this->paperLeft());

        $order->transitionTo(OrderStatus::Siap);
        $this->assertEquals(93, $this->paperLeft());
        $this->assertNotNull($order->stock_deducted_at);

        $order->transitionTo(OrderStatus::Selesai);
        $order->syncStock();
        $this->assertEquals(93, $this->paperLeft());
    }

    public function test_cancelling_restores_stock_and_reopening_deducts_again(): void
    {
        $order = $this->orderFor(10);

        $order->transitionTo(OrderStatus::Siap);
        $this->assertEquals(90, $this->paperLeft());

        $order->transitionTo(OrderStatus::Batal);
        $this->assertEquals(100, $this->paperLeft());
        $this->assertNull($order->refresh()->stock_deducted_at);

        $order->transitionTo(OrderStatus::Siap);
        $this->assertEquals(90, $this->paperLeft());
    }

    public function test_editing_items_after_ready_only_adjusts_the_difference(): void
    {
        $order = $this->orderFor(10);
        $order->transitionTo(OrderStatus::Siap);

        $order->items()->first()->update(['quantity' => 15]);
        $order->refresh()->syncStock();
        $this->assertEquals(85, $this->paperLeft());

        $order->items()->first()->update(['quantity' => 12]);
        $order->refresh()->syncStock();
        $this->assertEquals(88, $this->paperLeft());
    }

    public function test_low_stock_scope(): void
    {
        $this->assertFalse($this->paper->refresh()->isLow());

        $this->orderFor(85)->transitionTo(OrderStatus::Siap);

        $this->assertTrue($this->paper->refresh()->isLow());
        $this->assertSame(1, StockItem::query()->low()->count());
    }

    public function test_stock_purchase_expense_adds_stock_and_updates_unit_cost(): void
    {
        $expense = Expense::query()->create([
            'date' => today(),
            'category' => ExpenseCategory::Stok,
            'description' => 'Kertas foto 4R 100 keping',
            'amount' => 25,
            'stock_item_id' => $this->paper->id,
            'stock_quantity' => 100,
        ]);

        $this->assertEquals(200, $this->paperLeft());
        $this->assertEquals(0.25, (float) $this->paper->cost_per_unit);

        $expense->update(['stock_quantity' => 50, 'amount' => 15]);
        $this->assertEquals(150, $this->paperLeft());
        $this->assertEquals(0.30, (float) $this->paper->refresh()->cost_per_unit);

        $expense->delete();
        $this->assertEquals(100, $this->paperLeft());
    }
}
