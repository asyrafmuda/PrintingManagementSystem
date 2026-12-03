# Printing Management System

Sistem pengurusan bisnes **printing, photostat, buku modul & gambar passport dari rumah**.
Dibina dengan **Laravel + Filament 5 + MySQL**.

## Apa yang ada

**Panel admin (`/admin`)**

| Modul | Fungsi |
|---|---|
| Papan pemuka | Jualan hari ini & bulan ini, untung bersih, order aktif, baki 3 tabung, % modal pulang, carta 3–12 bulan, janji temu 3 hari, stok rendah |
| Order | Order baru dengan harga ikut tier kuantiti (auto), diskaun, bayaran separa/penuh, fail pelanggan, butang "Tanda siap" satu klik, resit (link + print/PDF), mesej WhatsApp siap dengan link resit |
| Pelanggan | Cikgu / ibu bapa / pelajar / organisasi, sejarah order & janji temu, butang WhatsApp |
| Janji temu | Slot ambil gambar passport, semak pertindihan, ingatkan pelanggan melalui WhatsApp, tukar terus jadi order |
| Servis & harga | Tier harga (cth 1+ RM1.50, 10+ RM1.00, 30+ RM0.80), kos bahan + simpanan mesin, % untung, bahan stok yang diguna |
| Stok | Kertas & dakwat. Stok **ditolak automatik** bila order jadi Siap, **dipulangkan** bila Batal. Laras stok (kiraan sebenar), sejarah pergerakan, amaran stok rendah |
| Modal & belanja | Modal, beli stok (stok terus bertambah + kos seunit dikemas kini), servis printer, operasi, ambil untung |
| Laporan | Untung rugi ikut tempoh, duit keluar, baki tabung, servis paling laku, prestasi 12 bulan |
| Tetapan | Nama bisnes, no. WhatsApp, lokasi ambil, cara bayar, nota resit, waktu slot janji temu |

**Portal pelanggan (`/portal`)**

- Daftar akaun sendiri (nama, no. WhatsApp, cikgu/ibu bapa/dll, sekolah)
- Hantar pesanan + muat naik fail (PDF, gambar, Word). Harga dikira di server, pelanggan tak boleh ubah
- Semak status & bayaran, buka resit, batal pesanan yang belum diproses
- Tempah slot ambil gambar (hanya slot yang masih kosong dipaparkan)

**Halaman awam (`/`)**: senarai harga dari menu Servis, boleh share link kat WhatsApp / status.

## Konsep 3 tabung

Setiap ringgit yang pelanggan bayar dipecahkan ikut kos yang ditetapkan pada setiap servis:

```
Bayaran pelanggan
 ├─ Kos bahan (kertas + dakwat)  → Tabung Stok   (untuk beli stok semula)
 ├─ Simpanan mesin               → Tabung Mesin  (untuk servis / ganti printer)
 └─ Selebihnya                   → Untung kasar
                                   − belanja operasi/pemasaran/lain = Untung bersih
                                   − untung yang diambil            = Tabung Untung
```

- Beli stok direkod sebagai belanja **Beli stok**, jadi ditolak dari Tabung Stok.
- Servis printer direkod sebagai **Servis & alat ganti printer**, jadi ditolak dari Tabung Mesin.
- Tabung Stok negatif pada awal bisnes = stok pertama dibeli guna modal. Normal. Dia akan naik balik bila jualan masuk.
- **Modal pulang** = duit diterima − kos bahan − belanja operasi, berbanding jumlah belanja kategori **Modal**.

## Setup di Mac (Herd + DBngin)

Keperluan: PHP 8.2+ (Herd), Composer, MySQL (DBngin). Tak perlu Node / npm.

```bash
cd ~/Documents/work
git clone https://github.com/asyrafmuda/PrintingManagementSystem.git
cd PrintingManagementSystem

composer install
cp .env.example .env
php artisan key:generate
```

Cipta database `printing_management` dalam DBngin / TablePlus (utf8mb4), atau:

```bash
mysql -u root -h 127.0.0.1 -e "CREATE DATABASE printing_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Set password admin dalam `.env`, kemudian migrate:

```bash
# dalam .env
ADMIN_EMAIL=admin@printing.test
ADMIN_PASSWORD=tukar-password-ni

php artisan migrate --seed
```

`--seed` akan cipta akaun admin, 8 item stok (kuantiti 0) dan 13 servis dengan harga yang dah dikira untung.

Nak tengok sistem dengan data contoh dulu? (pilihan, **jangan buat kat production**)

```bash
php artisan db:seed --class=DemoSeeder
```

Buka (Herd): <http://printingmanagementsystem.test/admin>
Kalau folder tak di-park dalam Herd: `herd link` dalam folder projek, atau `php artisan serve` → <http://127.0.0.1:8000/admin>.

Akaun demo (selepas `DemoSeeder`): portal `cikgu@contoh.test` / `password`.

Nak tambah admin lain, atau naik taraf akaun jadi admin:

```bash
php artisan app:admin isteri@contoh.com --name="Isteri"
```

> Jangan guna `make:filament-user` untuk admin: akaun tu jadi pelanggan, dan pelanggan tak boleh masuk `/admin`.

## Langkah pertama lepas install

1. **Tetapan → Tetapan bisnes**: isi nama bisnes, no. WhatsApp, lokasi ambil, cara bayar (DuitNow / akaun bank).
2. **Modal & belanja**: rekod semua modal (printer, cutter, stapler, dll) dengan kategori **Modal**.
3. **Modal & belanja**: rekod belian stok pertama dengan kategori **Beli stok** + pilih item stok + kuantiti. Stok terus bertambah.
4. **Stok**: set **paras beli semula** untuk setiap item.
5. **Servis & harga**: semak harga & kos. Kolum **Untung** merah = harga lebih rendah dari kos.

## Aliran kerja harian

1. Pelanggan WhatsApp → **Order → Order baru** → pilih/cipta pelanggan → tambah item (harga auto ikut kuantiti).
2. Mula buat → **Mula proses**.
3. Dah siap print → **Tanda siap**. Stok kertas & dakwat ditolak automatik.
4. Pelanggan bayar → **Rekod bayaran** (tunai / DuitNow / transfer).
5. **WhatsApp** → mesej siap dengan senarai item, jumlah, baki & link resit.
6. Pelanggan ambil → **Tanda selesai**.

Order dari portal masuk sebagai status **Baru** dengan sumber **Portal pelanggan**, lengkap dengan fail yang dimuat naik.

## Fail pelanggan

Fail order & resit belanja disimpan secara **private** dalam `storage/app/private` (tak boleh dibuka orang luar melalui URL). Admin boleh download dari halaman order.
Backup folder ni sekali dengan database.

## Test

```bash
php artisan test
```

76 test meliputi: tier harga, jumlah & status bayaran, tolak/pulang stok (termasuk ubah item lepas siap), belian stok, tabung & modal pulang, slot janji temu, resit bertandatangan, akses panel admin vs pelanggan, order portal (harga di server, pelanggan hanya nampak order sendiri), dan semua halaman admin/portal render.

GitHub Actions jalankan test yang sama pada SQLite dan MySQL 8.4 setiap kali push ke `main`.

## Production (ringkas)

```bash
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-kau.com

composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Pastikan `storage/` dan `bootstrap/cache/` boleh ditulis oleh web server, dan backup database + `storage/app/private` secara berkala.

## Nota teknikal

- Stack: Laravel 12/13, Filament 5, Livewire 4, MySQL (SQLite untuk test).
- Kod diuji dengan Laravel 12.x + Filament 5.11. `composer.lock` tak disertakan, jadi `composer install` akan ambil versi terkini yang serasi (Laravel 13 kalau PHP 8.3+).
- Struktur penting:
  - `app/Services/StockService.php`: selaraskan stok dengan status order
  - `app/Services/FinanceService.php`: kiraan tabung, untung, modal pulang, laporan
  - `app/Services/AppointmentSlotService.php`: slot janji temu
  - `app/Filament/Resources`: panel admin
  - `app/Filament/Portal`: portal pelanggan
