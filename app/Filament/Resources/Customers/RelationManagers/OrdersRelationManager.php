<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Order';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                TextColumn::make('code')->label('Kod')->searchable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('total')->label('Jumlah')->money(),
                TextColumn::make('payment_status')->label('Bayaran')->badge(),
                TextColumn::make('created_at')->label('Tarikh')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('newOrder')
                    ->label('Order baru')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => OrderResource::getUrl('create', ['customer' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record]));
    }
}
