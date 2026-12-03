<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class OrderActions
{
    /**
     * Butang satu-klik untuk gerak ke status seterusnya (Baru → Diproses → Siap → Selesai).
     */
    public static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => match ($record->status->next()) {
                OrderStatus::Diproses => 'Mula proses',
                OrderStatus::Siap => 'Tanda siap',
                OrderStatus::Selesai => 'Tanda selesai',
                default => 'Seterusnya',
            })
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->color('primary')
            ->visible(fn (Order $record): bool => $record->status->next() !== null)
            ->requiresConfirmation(fn (Order $record): bool => $record->status->next() === OrderStatus::Selesai && $record->balanceDue() > 0)
            ->modalDescription(fn (Order $record): string => 'Baki belum bayar '.Money::format($record->balanceDue()).'. Teruskan tanda selesai?')
            ->action(function (Order $record): void {
                $record->transitionTo($record->status->next());

                Notification::make()
                    ->title('Status '.$record->code.': '.$record->status->getLabel())
                    ->success()
                    ->send();
            });
    }

    public static function changeStatus(): Action
    {
        return Action::make('changeStatus')
            ->label('Tukar status')
            ->icon(Heroicon::OutlinedArrowPath)
            ->fillForm(fn (Order $record): array => ['status' => $record->status])
            ->schema([
                Select::make('status')
                    ->label('Status')
                    ->options(OrderStatus::class)
                    ->required(),
            ])
            ->action(function (Order $record, array $data): void {
                $status = $data['status'] instanceof OrderStatus ? $data['status'] : OrderStatus::from($data['status']);

                $record->transitionTo($status);

                Notification::make()
                    ->title('Status '.$record->code.': '.$status->getLabel())
                    ->success()
                    ->send();
            });
    }

    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Rekod bayaran')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Order $record): bool => $record->balanceDue() > 0 && $record->status !== OrderStatus::Batal)
            ->fillForm(fn (Order $record): array => [
                'amount' => $record->balanceDue(),
                'payment_method' => $record->payment_method ?? PaymentMethod::Tunai,
            ])
            ->schema([
                TextInput::make('amount')
                    ->label('Jumlah diterima')
                    ->numeric()
                    ->minValue(0.01)
                    ->prefix('RM')
                    ->required(),
                Select::make('payment_method')
                    ->label('Cara bayar')
                    ->options(PaymentMethod::class)
                    ->required(),
            ])
            ->action(function (Order $record, array $data): void {
                $record->amount_paid = round((float) $record->amount_paid + (float) $data['amount'], 2);
                $record->payment_method = $data['payment_method'];
                $record->save();

                Notification::make()
                    ->title('Bayaran '.Money::format($data['amount']).' direkod')
                    ->body($record->balanceDue() > 0 ? 'Baki: '.Money::format($record->balanceDue()) : 'Order dah dibayar penuh.')
                    ->success()
                    ->send();
            });
    }

    public static function receipt(): Action
    {
        return Action::make('receipt')
            ->label('Resit')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $record): string => $record->receiptUrl())
            ->openUrlInNewTab();
    }

    public static function whatsApp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Order $record): ?string => $record->whatsAppUrl())
            ->openUrlInNewTab()
            ->visible(fn (Order $record): bool => filled($record->customer?->phone));
    }
}
