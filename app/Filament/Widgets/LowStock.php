<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Models\StockItem;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStock extends TableWidget
{
    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Stok rendah')
            ->query(fn () => StockItem::query()->low()->orderBy('name'))
            ->columns([
                TextColumn::make('name')->label('Item'),
                TextColumn::make('quantity')
                    ->label('Baki')
                    ->formatStateUsing(fn (StockItem $record): string => $record->formattedQuantity())
                    ->color('danger'),
            ])
            ->headerActions([
                Action::make('buy')
                    ->label('Rekod belian')
                    ->icon(Heroicon::OutlinedShoppingCart)
                    ->url(ExpenseResource::getUrl('create')),
            ])
            ->emptyStateHeading('Stok semua cukup')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->paginated(false);
    }
}
