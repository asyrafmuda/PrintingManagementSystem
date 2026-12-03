<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ActiveOrders extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Order aktif')
            ->query(fn () => Order::query()
                ->open()
                ->with('customer')
                ->orderByRaw('due_at is null')
                ->orderBy('due_at')
                ->orderBy('created_at'))
            ->columns([
                TextColumn::make('code')->label('Kod')->weight('bold'),
                TextColumn::make('customer.name')->label('Pelanggan'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('total')->label('Jumlah')->money(),
                TextColumn::make('payment_status')->label('Bayaran')->badge(),
                TextColumn::make('due_at')
                    ->label('Perlu siap')
                    ->dateTime()
                    ->placeholder('-')
                    ->color(fn (Order $record): ?string => $record->due_at?->isPast() ? 'danger' : null),
            ])
            ->recordActions([
                OrderActions::advance(),
                OrderActions::whatsApp()->iconButton(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Tiada order aktif')
            ->defaultPaginationPageOption(10);
    }
}
