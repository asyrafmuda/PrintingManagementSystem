<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingAndOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_follows_quantity_tiers(): void
    {
        $service = Service::factory()->withTiers([1 => 1.50, 10 => 1.00, 30 => 0.80, 100 => 0.60])->create();

        $this->assertSame(1.50, $service->priceFor(1));
        $this->assertSame(1.50, $service->priceFor(9));
        $this->assertSame(1.00, $service->priceFor(10));
        $this->assertSame(0.80, $service->priceFor(35));
        $this->assertSame(0.60, $service->priceFor(500));
        $this->assertSame(1.50, $service->basePrice());
        $this->assertSame(0.60, $service->startingPrice());
    }

    public function test_service_without_tier_starting_at_one_uses_lowest_tier(): void
    {
        $service = Service::factory()->withTiers([10 => 0.50])->create();

        $this->assertSame(0.50, $service->priceFor(3));
    }

    public function test_order_totals_discount_and_payment_status(): void
    {
        $print = Service::factory()->withTiers([1 => 0.20, 50 => 0.15])->create(['material_cost' => 0.05, 'machine_cost' => 0.02]);

        $order = Order::factory()->create();
        $order->items()->create(['service_id' => $print->id, 'quantity' => 100, 'unit_price' => $print->priceFor(100)]);
        $order->refresh();

        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{4}$/', $order->code);
        $this->assertEquals(15.00, (float) $order->subtotal);
        $this->assertEquals(15.00, (float) $order->total);
        $this->assertEquals(5.00, (float) $order->material_cost);
        $this->assertEquals(2.00, (float) $order->machine_cost);
        $this->assertSame(PaymentStatus::BelumBayar, $order->payment_status);

        $order->update(['discount' => 1]);
        $order->recalculateTotals();
        $this->assertEquals(14.00, (float) $order->total);

        $order->update(['amount_paid' => 10]);
        $this->assertSame(PaymentStatus::Separa, $order->payment_status);
        $this->assertEquals(4.00, $order->balanceDue());

        $order->update(['amount_paid' => 14]);
        $this->assertSame(PaymentStatus::Dibayar, $order->payment_status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_order_codes_are_sequential_per_month(): void
    {
        $first = Order::factory()->create();
        $second = Order::factory()->create();

        $this->assertSame((int) substr($first->code, -4) + 1, (int) substr($second->code, -4));
    }

    public function test_fund_split_is_proportional_to_amount_paid(): void
    {
        $service = Service::factory()->withTiers([1 => 10])->create(['material_cost' => 2, 'machine_cost' => 1]);

        $order = Order::factory()->create();
        $order->items()->create(['service_id' => $service->id, 'quantity' => 2, 'unit_price' => 10]);
        $order->refresh()->update(['amount_paid' => 10]);

        $this->assertSame(['received' => 10.0, 'stok' => 2.0, 'mesin' => 1.0, 'untung' => 7.0], $order->fundSplit());
    }

    public function test_status_next_flow(): void
    {
        $this->assertSame(OrderStatus::Diproses, OrderStatus::Baru->next());
        $this->assertSame(OrderStatus::Siap, OrderStatus::Diproses->next());
        $this->assertSame(OrderStatus::Selesai, OrderStatus::Siap->next());
        $this->assertNull(OrderStatus::Selesai->next());
        $this->assertNull(OrderStatus::Batal->next());
    }
}
