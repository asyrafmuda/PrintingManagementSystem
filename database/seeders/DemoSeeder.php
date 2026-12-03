<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\CustomerType;
use App\Enums\ExpenseCategory;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Service;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk cuba sistem. Jalankan: php artisan db:seed --class=DemoSeeder
 * Jangan jalankan dalam database sebenar.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $capital = [
            ['Epson EcoTank L8050', 1299],
            ['Kit softbox 2 lampu', 59],
            ['Pemotong kertas A3 DL829', 90],
        ];

        foreach ($capital as [$description, $amount]) {
            Expense::query()->create([
                'date' => now()->subDays(20)->toDateString(),
                'category' => ExpenseCategory::Modal,
                'description' => $description,
                'amount' => $amount,
            ]);
        }

        $stock = StockItem::query()->pluck('id', 'name');

        foreach ([
            ['Kertas A4 80gsm', 'Kertas A4 IK 5 rim', 66, 2500],
            ['Kertas foto 4R glossy', 'Kertas foto 4R 200 helai', 64, 200],
            ['Dakwat Epson 057 (set 6 warna, L8050)', 'Dakwat dalam kotak L8050', 0, 1],
        ] as [$name, $description, $amount, $quantity]) {
            Expense::query()->create([
                'date' => now()->subDays(19)->toDateString(),
                'category' => ExpenseCategory::Stok,
                'description' => $description,
                'amount' => $amount,
                'stock_item_id' => $stock[$name],
                'stock_quantity' => $quantity,
            ]);
        }

        $teacherUser = User::query()->firstOrCreate(['email' => 'cikgu@contoh.test'], [
            'name' => 'Cikgu Aminah',
            'phone' => '0123456789',
            'password' => 'password',
            'role' => UserRole::Customer,
        ]);

        $teacher = Customer::query()->firstOrCreate(['user_id' => $teacherUser->id], [
            'name' => 'Cikgu Aminah',
            'phone' => '0123456789',
            'email' => 'cikgu@contoh.test',
            'type' => CustomerType::Cikgu,
            'school' => 'SK Contoh',
        ]);

        $parent = Customer::query()->firstOrCreate(['phone' => '0198765432'], [
            'name' => 'Puan Siti',
            'type' => CustomerType::IbuBapa,
        ]);

        $passport = Service::query()->where('name', 'like', 'Gambar passport (ambil + edit) – 4%')->first();
        $photostat = Service::query()->where('name', 'like', 'Print / photostat A4%')->first();
        $photo4r = Service::query()->where('name', 'Cetak gambar 4R')->first();

        $order = Order::query()->create([
            'customer_id' => $parent->id,
            'source' => OrderSource::WalkIn,
            'payment_method' => PaymentMethod::DuitNow,
        ]);
        $order->items()->create(['service_id' => $passport->id, 'quantity' => 1, 'unit_price' => $passport->priceFor(1)]);
        $order->items()->create(['service_id' => $photo4r->id, 'quantity' => 6, 'unit_price' => $photo4r->priceFor(6)]);
        $order->refresh();
        $order->update(['amount_paid' => $order->total]);
        $order->transitionTo(OrderStatus::Selesai);

        $teacherOrder = Order::query()->create([
            'customer_id' => $teacher->id,
            'source' => OrderSource::Portal,
            'customer_notes' => 'Latihan Matematik Tahun 4, 35 salinan.',
        ]);
        $teacherOrder->items()->create(['service_id' => $photostat->id, 'quantity' => 140, 'unit_price' => $photostat->priceFor(140)]);
        $teacherOrder->refresh()->transitionTo(OrderStatus::Diproses);

        Appointment::query()->create([
            'customer_id' => $parent->id,
            'service_id' => $passport->id,
            'name' => $parent->name,
            'phone' => $parent->phone,
            'scheduled_at' => now()->addDay()->setTime(20, 30),
            'status' => AppointmentStatus::Dijadual,
        ]);
    }
}
