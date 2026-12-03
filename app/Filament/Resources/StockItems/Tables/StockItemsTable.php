<?php

namespace App\Filament\Resources\StockItems\Tables;

use App\Filament\Resources\StockItems\StockActions;
use App\Models\StockItem;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label('Baki')
                    ->formatStateUsing(fn (StockItem $record): string => $record->formattedQuantity())
                    ->badge()
                    ->color(fn (StockItem $record): string => $record->isLow() ? 'danger' : 'success')
                    ->sortable(),
                TextColumn::make('reorder_level')
                    ->label('Paras beli semula')
                    ->numeric(maxDecimalPlaces: 2)
                    ->toggleable(),
                TextColumn::make('cost_per_unit')
                    ->label('Kos seunit')
                    ->money(decimalPlaces: 4)
                    ->toggleable(),
                TextColumn::make('stock_value')
                    ->label('Nilai stok')
                    ->state(fn (StockItem $record): float => round(max(0, (float) $record->quantity) * (float) $record->cost_per_unit, 2))
                    ->money(),
            ])
            ->filters([
                Filter::make('low')
                    ->label('Stok rendah sahaja')
                    ->query(fn (Builder $query): Builder => $query->low()),
            ])
            ->recordActions([
                StockActions::adjust(),
                EditAction::make(),
            ]);
    }
}
