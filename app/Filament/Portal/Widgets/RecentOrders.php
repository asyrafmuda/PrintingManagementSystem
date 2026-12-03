<?php

namespace App\Filament\Portal\Widgets;

use App\Filament\Portal\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pesanan terkini')
            ->query(fn () => OrderResource::getEloquentQuery()->latest()->limit(5))
            ->columns([
                TextColumn::make('code')->label('Kod')->weight('bold'),
                TextColumn::make('created_at')->label('Tarikh')->date(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('total')->label('Jumlah')->money(),
                TextColumn::make('payment_status')->label('Bayaran')->badge(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Belum ada pesanan')
            ->paginated(false);
    }
}
