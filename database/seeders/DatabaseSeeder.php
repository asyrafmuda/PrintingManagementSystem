<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@printing.test');
        $password = env('ADMIN_PASSWORD');

        if (blank($password)) {
            $password = Str::password(12, symbols: false);
            $this->command?->warn("ADMIN_PASSWORD kosong dalam .env. Password admin sementara: {$password}");
        }

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => $password,
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        $this->call([
            StockItemSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
