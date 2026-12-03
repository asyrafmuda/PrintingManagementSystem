<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\OrderStatus;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Service;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            [ExpenseCategory::Modal, 1000],
            [ExpenseCategory::Stok, 100],
            [ExpenseCategory::Operasi, 20],
            [ExpenseCategory::AmbilUntung, 30],
            [ExpenseCategory::Penyelenggaraan, 5],
        ] as [$category, $amount]) {
            Expense::query()->create(['date' => today(), 'category' => $category, 'description' => $category->getLabel(), 'amount' => $amount]);
        }

        $service = Service::factory()->withTiers([1 => 10])->create(['material_cost' => 2, 'machine_cost' => 1]);

        foreach ([[10, 100, OrderStatus::Selesai], [5, 25, OrderStatus::Siap], [3, 30, OrderStatus::Batal]] as [$quantity, $paid, $status]) {
            $order = Order::factory()->create();
            $order->items()->create(['service_id' => $service->id, 'quantity' => $quantity, 'unit_price' => 10]);
            $order->refresh()->update(['amount_paid' => $paid]);
            $order->transitionTo($status);
        }
    }

    public function test_summary_excludes_cancelled_orders_and_splits_money_into_funds(): void
    {
        $summary = app(FinanceService::class)->summary();

        $this->assertSame(2, $summary['orders']);
        $this->assertEquals(150, $summary['sales']);
        $this->assertEquals(125, $summary['received']);
        $this->assertEquals(25, $summary['outstanding']);
        $this->assertEquals(25, $summary['material']);
        $this->assertEquals(12.5, $summary['machine']);
        $this->assertEquals(87.5, $summary['gross_profit']);
        $this->assertEquals(20, $summary['operating_expenses']);
        $this->assertEquals(67.5, $summary['net_profit']);
    }

    public function test_fund_balances(): void
    {
        $this->assertEquals(['stok' => -75.0, 'mesin' => 7.5, 'untung' => 37.5], app(FinanceService::class)->funds());
    }

    public function test_capital_payback(): void
    {
        $this->assertEquals(
            ['capital' => 1000.0, 'recovered' => 80.0, 'remaining' => 920.0, 'percent' => 8.0],
            app(FinanceService::class)->payback(),
        );
    }

    public function test_monthly_and_top_services(): void
    {
        $finance = app(FinanceService::class);

        $monthly = $finance->monthly(3);
        $this->assertCount(3, $monthly);
        $this->assertEquals(150, $monthly->last()['sales']);

        $top = $finance->topServices();
        $this->assertSame(15, $top->first()['quantity']);
        $this->assertEquals(150, $top->first()['sales']);
    }
}
