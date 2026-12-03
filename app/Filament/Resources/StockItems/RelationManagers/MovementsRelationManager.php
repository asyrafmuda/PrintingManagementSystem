<?php

namespace App\Filament\Resources\StockItems\RelationManagers;

use App\Enums\StockMovementType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Sejarah pergerakan stok';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Masa')->dateTime()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge(),
                TextColumn::make('quantity')
                    ->label('Kuantiti')
                    ->numeric(maxDecimalPlaces: 2)
                    ->color(fn ($state): string => (float) $state < 0 ? 'danger' : 'success'),
                TextColumn::make('notes')->label('Nota')->wrap(),
                TextColumn::make('user.name')->label('Oleh')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(StockMovementType::class),
            ]);
    }
}
