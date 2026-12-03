<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:admin {email : Emel untuk login} {--name= : Nama paparan} {--password= : Kalau kosong, akan ditanya}';

    protected $description = 'Cipta akaun admin baru atau naik taraf akaun sedia ada jadi admin';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->firstWhere('email', $email);

        $password = $this->option('password');

        if (! $user && blank($password)) {
            $password = $this->secret('Password');
        }

        $user ??= new User(['email' => $email]);
        $user->name = $this->option('name') ?: ($user->name ?? 'Admin');
        $user->role = UserRole::Admin;

        if (filled($password)) {
            $user->password = $password;
        }

        $user->save();

        $this->info("{$email} sekarang admin. Login di ".url('/admin'));

        return self::SUCCESS;
    }
}
