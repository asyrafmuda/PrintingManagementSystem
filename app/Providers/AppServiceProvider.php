<?php

namespace App\Providers;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        $formatting = fn (Table|Schema $component) => $component
            ->defaultCurrency('myr')
            ->defaultNumberLocale('ms')
            ->defaultDateDisplayFormat('j M Y')
            ->defaultDateTimeDisplayFormat('j M Y, g:i A')
            ->defaultTimeDisplayFormat('g:i A');

        Table::configureUsing($formatting);
        Schema::configureUsing($formatting);
    }
}
