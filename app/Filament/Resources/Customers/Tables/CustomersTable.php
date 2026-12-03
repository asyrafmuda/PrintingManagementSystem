<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Enums\CustomerType;
use App\Models\Customer;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (Customer $record): ?string => $record->phone)
                    ->searchable(['name', 'phone'])
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('school')
                    ->label('Sekolah / organisasi')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('orders_count')
                    ->label('Order')
                    ->counts('orders')
                    ->sortable(),
                TextColumn::make('orders_sum_amount_paid')
                    ->label('Jumlah dibayar')
                    ->sum('orders', 'amount_paid')
                    ->money()
                    ->sortable(),
                TextColumn::make('user_id')
                    ->label('Portal')
                    ->formatStateUsing(fn ($state): string => $state ? 'Ya' : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Didaftar')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(CustomerType::class),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->url(fn (Customer $record): ?string => Phone::whatsAppLink($record->phone, 'Salam '.$record->name.','))
                    ->openUrlInNewTab()
                    ->visible(fn (Customer $record): bool => filled($record->phone)),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
