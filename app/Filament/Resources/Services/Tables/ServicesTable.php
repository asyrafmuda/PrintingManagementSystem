<?php

namespace App\Filament\Resources\Services\Tables;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('priceTiers'))
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label('Servis')
                    ->description(fn (Service $record): string => 'per '.$record->unit)
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge(),
                TextColumn::make('base_price')
                    ->label('Harga')
                    ->state(fn (Service $record): ?float => $record->basePrice())
                    ->description(fn (Service $record): ?string => $record->priceTiers->count() > 1
                        ? 'Serendah RM'.number_format((float) $record->startingPrice(), 2)
                        : null)
                    ->money(),
                TextColumn::make('unit_cost')
                    ->label('Kos seunit')
                    ->state(fn (Service $record): float => $record->unitCost())
                    ->money()
                    ->toggleable(),
                TextColumn::make('margin')
                    ->label('Untung')
                    ->state(function (Service $record): ?string {
                        $price = $record->basePrice();

                        if (! $price) {
                            return null;
                        }

                        return round(($price - $record->unitCost()) / $price * 100).'%';
                    })
                    ->badge()
                    ->color(fn (?string $state): string => (int) $state >= 50 ? 'success' : ((int) $state > 0 ? 'warning' : 'danger')),
                ToggleColumn::make('is_active')
                    ->label('Aktif'),
                IconColumn::make('is_public')
                    ->label('Portal')
                    ->boolean(),
                IconColumn::make('needs_appointment')
                    ->label('Janji temu')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(ServiceCategory::class),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
