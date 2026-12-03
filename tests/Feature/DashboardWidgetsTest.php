<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports;
use App\Filament\Widgets\ActiveOrders;
use App\Filament\Widgets\BusinessStatsOverview;
use App\Filament\Widgets\FundsOverview;
use App\Filament\Widgets\LowStock;
use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\UpcomingAppointments;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\StockItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([StockItemSeeder::class, ServiceSeeder::class, DemoSeeder::class]);
        $this->actingAs(User::factory()->admin()->create());
    }

    public static function widgets(): array
    {
        return [
            'stats' => [BusinessStatsOverview::class],
            'tabung' => [FundsOverview::class],
            'carta' => [SalesChart::class],
            'janji temu' => [UpcomingAppointments::class],
            'order aktif' => [ActiveOrders::class],
            'stok rendah' => [LowStock::class],
        ];
    }

    #[DataProvider('widgets')]
    public function test_widget_renders(string $widget): void
    {
        Livewire::test($widget)->assertOk();
    }

    public function test_stats_show_today_sales(): void
    {
        $todaySales = (float) Order::query()->notCancelled()->whereDate('created_at', today())->sum('total');

        Livewire::test(BusinessStatsOverview::class)
            ->assertSee('Jualan hari ini')
            ->assertSee('RM'.number_format($todaySales, 2));
    }

    public function test_active_orders_widget_lists_open_orders(): void
    {
        $open = Order::query()->open()->get();

        Livewire::test(ActiveOrders::class)->assertCanSeeTableRecords($open);
    }

    public function test_reports_page_switches_period(): void
    {
        foreach (['this_month', 'last_month', 'this_year', 'all'] as $period) {
            Livewire::test(Reports::class)
                ->set('period', $period)
                ->assertOk()
                ->assertSee('Untung bersih');
        }
    }
}
