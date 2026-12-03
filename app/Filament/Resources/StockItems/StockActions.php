<?php

namespace App\Filament\Resources\StockItems;

use App\Enums\StockMovementType;
use App\Models\StockItem;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

class StockActions
{
    public static function adjust(): Action
    {
        return Action::make('adjustStock')
            ->label('Laras stok')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('warning')
            ->modalDescription('Beli stok baru? Rekod di menu Belanja (kategori "Beli stok") supaya duit & stok sama-sama dikira.')
            ->schema([
                Radio::make('mode')
                    ->label('Jenis pelarasan')
                    ->options([
                        'count' => 'Kiraan sebenar (set baki ikut kiraan)',
                        'add' => 'Tambah',
                        'remove' => 'Tolak (rosak / guna sendiri / percuma)',
                    ])
                    ->default('count')
                    ->live()
                    ->required(),
                TextInput::make('quantity')
                    ->label(fn (Get $get): string => $get('mode') === 'count' ? 'Baki sebenar' : 'Kuantiti')
                    ->suffix(fn (StockItem $record): string => $record->unit)
                    ->numeric()
                    ->minValue(0)
                    ->step('any')
                    ->required(),
                TextInput::make('notes')
                    ->label('Sebab / nota')
                    ->maxLength(255),
            ])
            ->action(function (StockItem $record, array $data): void {
                $quantity = (float) $data['quantity'];

                $delta = match ($data['mode']) {
                    'count' => $quantity - (float) $record->quantity,
                    'add' => $quantity,
                    'remove' => -$quantity,
                };

                if (abs($delta) < 0.0001) {
                    Notification::make()->title('Tiada perubahan')->info()->send();

                    return;
                }

                $record->adjust(round($delta, 4), StockMovementType::Laras, $data['notes'] ?: match ($data['mode']) {
                    'count' => 'Kiraan stok',
                    'add' => 'Tambah stok',
                    'remove' => 'Tolak stok',
                });

                Notification::make()
                    ->title('Stok '.$record->name.' dikemas kini')
                    ->body('Baki sekarang: '.$record->refresh()->formattedQuantity())
                    ->success()
                    ->send();
            });
    }
}
