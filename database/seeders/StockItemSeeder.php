<?php

namespace Database\Seeders;

use App\Models\StockItem;
use Illuminate\Database\Seeder;

/**
 * Senarai bahan yang dijejak. Kuantiti mula 0: masukkan stok melalui menu Belanja (kategori "Beli stok")
 * supaya modal dan stok sentiasa sepadan.
 */
class StockItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Kertas A4 80gsm', 'unit' => 'helai', 'reorder_level' => 500, 'cost_per_unit' => 0.0264, 'notes' => 'IK RM13.20 serim (500 helai).'],
            ['name' => 'Kertas A3 80gsm', 'unit' => 'helai', 'reorder_level' => 200, 'cost_per_unit' => 0.0606, 'notes' => 'Untuk buku A4 (lipat dua).'],
            ['name' => 'Kertas warna A3', 'unit' => 'helai', 'reorder_level' => 100, 'cost_per_unit' => 0.1236, 'notes' => 'Cover buku.'],
            ['name' => 'Kertas foto 4R glossy', 'unit' => 'helai', 'reorder_level' => 50, 'cost_per_unit' => 0.32, 'notes' => 'Gambar passport & 4R.'],
            ['name' => 'Kertas foto A4 glossy', 'unit' => 'helai', 'reorder_level' => 20, 'cost_per_unit' => 0.25, 'notes' => 'Cover warna / gambar besar.'],
            ['name' => 'Dakwat Epson 008 hitam (M15140)', 'unit' => 'botol', 'reorder_level' => 0.3, 'cost_per_unit' => 146, 'notes' => '~7,500 muka (angka iklan). Guna dakwat original sahaja.'],
            ['name' => 'Dakwat Epson 057 (set 6 warna, L8050)', 'unit' => 'set', 'reorder_level' => 0.3, 'cost_per_unit' => 348, 'notes' => '~2,100 gambar 4R satu set (angka iklan).'],
            ['name' => 'Comb binding 16mm', 'unit' => 'batang', 'reorder_level' => 20, 'cost_per_unit' => 0.50, 'notes' => null],
        ];

        foreach ($items as $item) {
            StockItem::query()->firstOrCreate(['name' => $item['name']], $item);
        }
    }
}
