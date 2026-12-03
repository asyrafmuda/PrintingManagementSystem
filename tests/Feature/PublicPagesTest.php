<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_public_services_only(): void
    {
        Service::factory()->withTiers([1 => 0.20, 50 => 0.15])->create(['name' => 'Print A4 hitam putih']);
        Service::factory()->withTiers([1 => 5])->create(['name' => 'Servis rahsia', 'is_public' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Print A4 hitam putih')
            ->assertSee('RM0.20')
            ->assertSee('50+')
            ->assertDontSee('Servis rahsia');
    }

    public function test_receipt_requires_a_valid_signature(): void
    {
        $service = Service::factory()->withTiers([1 => 3])->create();
        $order = Order::factory()->create();
        $order->items()->create(['service_id' => $service->id, 'quantity' => 2, 'unit_price' => 3]);

        $this->get($order->receiptUrl())
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('RM6.00');

        $this->get(route('orders.receipt', ['order' => $order->code]))->assertForbidden();
    }

    public function test_whatsapp_message_contains_receipt_link(): void
    {
        $order = Order::factory()->create();
        $order->customer->update(['phone' => '012-345 6789']);

        $url = $order->refresh()->whatsAppUrl();

        $this->assertStringStartsWith('https://wa.me/60123456789?text=', $url);
        $this->assertStringContainsString(urlencode($order->code), $url);
    }
}
