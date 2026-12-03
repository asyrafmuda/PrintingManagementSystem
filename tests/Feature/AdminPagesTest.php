<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Reports;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\StockItems\StockItemResource;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Service;
use App\Models\StockItem;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\StockItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([StockItemSeeder::class, ServiceSeeder::class, DemoSeeder::class]);
        $this->actingAs(User::factory()->admin()->create());
    }

    public static function pages(): array
    {
        return [
            'dashboard' => [fn () => Dashboard::getUrl()],
            'tetapan' => [fn () => Settings::getUrl()],
            'laporan' => [fn () => Reports::getUrl()],
            'order index' => [fn () => OrderResource::getUrl('index')],
            'order create' => [fn () => OrderResource::getUrl('create')],
            'order edit' => [fn () => OrderResource::getUrl('edit', ['record' => Order::query()->first()])],
            'pelanggan index' => [fn () => CustomerResource::getUrl('index')],
            'pelanggan create' => [fn () => CustomerResource::getUrl('create')],
            'pelanggan edit' => [fn () => CustomerResource::getUrl('edit', ['record' => Customer::query()->first()])],
            'servis index' => [fn () => ServiceResource::getUrl('index')],
            'servis create' => [fn () => ServiceResource::getUrl('create')],
            'servis edit' => [fn () => ServiceResource::getUrl('edit', ['record' => Service::query()->first()])],
            'stok index' => [fn () => StockItemResource::getUrl('index')],
            'stok create' => [fn () => StockItemResource::getUrl('create')],
            'stok edit' => [fn () => StockItemResource::getUrl('edit', ['record' => StockItem::query()->first()])],
            'belanja index' => [fn () => ExpenseResource::getUrl('index')],
            'belanja create' => [fn () => ExpenseResource::getUrl('create')],
            'belanja edit' => [fn () => ExpenseResource::getUrl('edit', ['record' => Expense::query()->first()])],
            'janji temu index' => [fn () => AppointmentResource::getUrl('index')],
            'janji temu create' => [fn () => AppointmentResource::getUrl('create')],
            'janji temu edit' => [fn () => AppointmentResource::getUrl('edit', ['record' => Appointment::query()->first()])],
        ];
    }

    #[DataProvider('pages')]
    public function test_admin_page_renders(\Closure $url): void
    {
        $this->get($url())->assertOk();
    }
}
