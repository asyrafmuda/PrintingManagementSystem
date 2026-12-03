<?php

namespace App\Filament\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class AppointmentActions
{
    public static function setStatus(AppointmentStatus $status): Action
    {
        return Action::make('status_'.$status->value)
            ->label(match ($status) {
                AppointmentStatus::Selesai => 'Tanda selesai',
                AppointmentStatus::TakDatang => 'Tak datang',
                AppointmentStatus::Batal => 'Batal',
                default => $status->getLabel(),
            })
            ->icon(match ($status) {
                AppointmentStatus::Selesai => Heroicon::OutlinedCheckCircle,
                AppointmentStatus::TakDatang => Heroicon::OutlinedUserMinus,
                AppointmentStatus::Batal => Heroicon::OutlinedXCircle,
                default => Heroicon::OutlinedClock,
            })
            ->color($status->getColor())
            ->requiresConfirmation($status === AppointmentStatus::Batal)
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Dijadual)
            ->action(function (Appointment $record) use ($status): void {
                $record->update(['status' => $status]);

                Notification::make()->title('Janji temu: '.$status->getLabel())->success()->send();
            });
    }

    public static function createOrder(): Action
    {
        return Action::make('createOrder')
            ->label('Buat order')
            ->icon(Heroicon::OutlinedClipboardDocumentList)
            ->color('primary')
            ->visible(fn (Appointment $record): bool => $record->order_id === null && $record->status !== AppointmentStatus::Batal)
            ->requiresConfirmation()
            ->modalDescription('Order baru akan dicipta untuk servis ni dan janji temu ditanda selesai.')
            ->action(function (Appointment $record) {
                $order = $record->createOrder();
                $record->update(['status' => AppointmentStatus::Selesai]);

                return redirect(OrderResource::getUrl('edit', ['record' => $order]));
            });
    }

    public static function viewOrder(): Action
    {
        return Action::make('viewOrder')
            ->label(fn (Appointment $record): string => 'Order '.$record->order?->code)
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('gray')
            ->visible(fn (Appointment $record): bool => $record->order_id !== null)
            ->url(fn (Appointment $record): string => OrderResource::getUrl('edit', ['record' => $record->order_id]));
    }

    public static function whatsApp(): Action
    {
        return Action::make('whatsapp')
            ->label('Ingatkan (WhatsApp)')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Appointment $record): ?string => $record->whatsAppReminderUrl())
            ->openUrlInNewTab()
            ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Dijadual && filled($record->phone ?: $record->customer?->phone));
    }
}
