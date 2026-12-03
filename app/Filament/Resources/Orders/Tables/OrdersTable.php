<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'items.service']))
            ->columns([
                TextColumn::make('code')
                    ->label('Kod')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Order $record): string => $record->created_at->translatedFormat('j M, g:i A')),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->description(fn (Order $record): ?string => $record->customer?->school ?: $record->customer?->phone)
                    ->searchable(['name', 'phone', 'school']),
                TextColumn::make('items_summary')
                    ->label('Item')
                    ->state(fn (Order $record): string => $record->items
                        ->map(fn ($item): string => $item->displayName().' ×'.$item->quantity)
                        ->implode(', '))
                    ->limit(45)
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Jumlah')
                    ->money()
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->label('Bayaran')
                    ->badge()
                    ->description(fn (Order $record): ?string => $record->balanceDue() > 0 && $record->payment_status !== PaymentStatus::BelumBayar
                        ? 'Baki RM'.number_format($record->balanceDue(), 2)
                        : null),
                TextColumn::make('due_at')
                    ->label('Perlu siap')
                    ->dateTime()
                    ->sortable()
                    ->color(fn (Order $record): ?string => $record->due_at?->isPast() && in_array($record->status, OrderStatus::open(), true) ? 'danger' : null)
                    ->placeholder('-'),
                TextColumn::make('source')
                    ->label('Dari')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('payment_status')
                    ->label('Bayaran')
                    ->options(PaymentStatus::class),
                SelectFilter::make('source')
                    ->label('Order dari')
                    ->options(OrderSource::class),
                Filter::make('created_at')
                    ->label('Tarikh order')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Hingga'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                OrderActions::advance(),
                ActionGroup::make([
                    OrderActions::recordPayment(),
                    OrderActions::changeStatus(),
                    OrderActions::whatsApp(),
                    OrderActions::receipt(),
                    EditAction::make(),
                ]),
            ]);
    }
}
