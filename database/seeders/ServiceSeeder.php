<?php

namespace Database\Seeders;

use App\Enums\ServiceCategory;
use App\Models\Service;
use App\Models\StockItem;
use Illuminate\Database\Seeder;

/**
 * Servis & harga awal ikut kiraan bisnes (Dis 2026).
 * Kos bahan dikira konservatif: dakwat 70% dari angka iklan + 15% buffer rosak/salah print.
 * Semua boleh diubah dalam panel admin (menu Servis & Harga).
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $stock = StockItem::query()->pluck('id', 'name');

        $a4 = 'Kertas A4 80gsm';
        $a3 = 'Kertas A3 80gsm';
        $colorA3 = 'Kertas warna A3';
        $photo4r = 'Kertas foto 4R glossy';
        $photoA4 = 'Kertas foto A4 glossy';
        $ink008 = 'Dakwat Epson 008 hitam (M15140)';
        $ink057 = 'Dakwat Epson 057 (set 6 warna, L8050)';
        $comb = 'Comb binding 16mm';

        // Dakwat seunit (selepas faktor 70%): 008 = 1/(7500*0.7) botol semuka A4, 057 = 1/(2100*0.7) set sekeping 4R.
        $inkA4 = 0.00019;
        $ink4r = 0.00068;
        $inkColorA4 = 0.00023;

        $services = [
            [
                'name' => 'Gambar passport (ambil + edit) – 4 keping',
                'category' => ServiceCategory::Gambar, 'unit' => 'set', 'needs_appointment' => true,
                'description' => 'Ambil gambar, crop ikut saiz 35x50mm & bersihkan background. Softcopy percuma. Tiada edit "beautify".',
                'material_cost' => 0.64, 'machine_cost' => 0.026,
                'tiers' => [1 => 12.00],
                'usages' => [$photo4r => 1, $ink057 => $ink4r],
            ],
            [
                'name' => 'Gambar passport (ambil + edit) – 8 keping',
                'category' => ServiceCategory::Gambar, 'unit' => 'set', 'needs_appointment' => true,
                'description' => 'Sama macam set 4 keping, dicetak atas 2 helai 4R.',
                'material_cost' => 1.28, 'machine_cost' => 0.052,
                'tiers' => [1 => 18.00],
                'usages' => [$photo4r => 2, $ink057 => $ink4r * 2],
            ],
            [
                'name' => 'Print gambar passport sahaja – 4 keping',
                'category' => ServiceCategory::Gambar, 'unit' => 'set',
                'description' => 'Pelanggan hantar gambar sendiri melalui WhatsApp / portal.',
                'material_cost' => 0.64, 'machine_cost' => 0.026,
                'tiers' => [1 => 5.00],
                'usages' => [$photo4r => 1, $ink057 => $ink4r],
            ],
            [
                'name' => 'Print gambar passport sahaja – 8 keping',
                'category' => ServiceCategory::Gambar, 'unit' => 'set',
                'description' => 'Pelanggan hantar gambar sendiri melalui WhatsApp / portal.',
                'material_cost' => 1.28, 'machine_cost' => 0.052,
                'tiers' => [1 => 8.00],
                'usages' => [$photo4r => 2, $ink057 => $ink4r * 2],
            ],
            [
                'name' => 'Tambahan 4 keping gambar passport',
                'category' => ServiceCategory::Gambar, 'unit' => 'set',
                'description' => 'Ulang cetak dari gambar yang sama.',
                'material_cost' => 0.64, 'machine_cost' => 0.026,
                'tiers' => [1 => 3.50],
                'usages' => [$photo4r => 1, $ink057 => $ink4r],
            ],
            [
                'name' => 'Cetak gambar 4R',
                'category' => ServiceCategory::Gambar, 'unit' => 'keping',
                'description' => 'Gambar kenangan saiz 4R (10x15cm), siap hari yang sama.',
                'material_cost' => 0.64, 'machine_cost' => 0.026,
                'tiers' => [1 => 1.50, 10 => 1.00, 30 => 0.80, 100 => 0.60],
                'usages' => [$photo4r => 1, $ink057 => $ink4r],
            ],
            [
                'name' => 'Gambar penuh A4 (kertas foto)',
                'category' => ServiceCategory::Gambar, 'unit' => 'keping',
                'description' => 'Gambar / cover warna penuh atas kertas foto A4.',
                'material_cost' => 1.376, 'machine_cost' => 0.104,
                'tiers' => [1 => 5.00],
                'usages' => [$photoA4 => 1, $ink057 => $ink4r * 4],
            ],
            [
                'name' => 'Print / photostat A4 hitam putih',
                'category' => ServiceCategory::Cetak, 'unit' => 'muka',
                'description' => 'Harga semuka. Caj minimum RM1 seorder.',
                'material_cost' => 0.0623, 'machine_cost' => 0.0193,
                'tiers' => [1 => 0.20, 50 => 0.15, 200 => 0.12],
                'usages' => [$a4 => 1, $ink008 => $inkA4],
            ],
            [
                'name' => 'Print A3 hitam putih',
                'category' => ServiceCategory::Cetak, 'unit' => 'muka',
                'description' => 'Carta, poster, jadual besar.',
                'material_cost' => 0.1337, 'machine_cost' => 0.0387,
                'tiers' => [1 => 0.40],
                'usages' => [$a3 => 1, $ink008 => $inkA4 * 2],
            ],
            [
                'name' => 'Print warna A4 (dokumen)',
                'category' => ServiceCategory::Cetak, 'unit' => 'muka',
                'description' => 'Dokumen / teks berwarna atas kertas biasa.',
                'material_cost' => 0.123, 'machine_cost' => 0.026,
                'tiers' => [1 => 1.00, 50 => 0.90, 100 => 0.80],
                'usages' => [$a4 => 1, $ink057 => $inkColorA4],
            ],
            [
                'name' => 'Buku A5 16 muka (staple tengah)',
                'category' => ServiceCategory::Buku, 'unit' => 'buku',
                'description' => '4 helai A4 dua belah, lipat & staple tengah, cover kertas warna.',
                'material_cost' => 0.4803, 'machine_cost' => 0.1739,
                'tiers' => [1 => 2.60, 30 => 2.10],
                'usages' => [$a4 => 4, $colorA3 => 0.5, $ink008 => $inkA4 * 9],
            ],
            [
                'name' => 'Buku A4 16 muka (staple tengah)',
                'category' => ServiceCategory::Buku, 'unit' => 'buku',
                'description' => '4 helai A3 dua belah, lipat & staple tengah, cover kertas warna A3. Set kelas 30+ buku dapat harga RM3.75.',
                'material_cost' => 0.9966, 'machine_cost' => 0.3479,
                'tiers' => [1 => 4.70, 30 => 3.75],
                'usages' => [$a3 => 4, $colorA3 => 1, $ink008 => $inkA4 * 18],
            ],
            [
                'name' => 'Comb binding',
                'category' => ServiceCategory::Jilid, 'unit' => 'buku',
                'description' => 'Jilid comb untuk dokumen A4 (perlu mesin binding).',
                'material_cost' => 0.575, 'machine_cost' => 0,
                'tiers' => [1 => 3.00],
                'usages' => [$comb => 1],
                'is_active' => false,
            ],
        ];

        foreach ($services as $sort => $data) {
            $tiers = $data['tiers'];
            $usages = $data['usages'];
            unset($data['tiers'], $data['usages']);

            $service = Service::query()->firstOrCreate(
                ['name' => $data['name']],
                $data + ['sort' => $sort, 'is_active' => $data['is_active'] ?? true, 'is_public' => true],
            );

            if (! $service->wasRecentlyCreated) {
                continue;
            }

            foreach ($tiers as $minQuantity => $price) {
                $service->priceTiers()->create(['min_quantity' => $minQuantity, 'price' => $price]);
            }

            foreach ($usages as $stockName => $quantity) {
                if ($stockId = $stock[$stockName] ?? null) {
                    $service->stockUsages()->create(['stock_item_id' => $stockId, 'quantity_per_unit' => $quantity]);
                }
            }
        }
    }
}
