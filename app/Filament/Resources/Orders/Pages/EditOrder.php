<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Order '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderActions::advance()->after(fn () => $this->refreshFormData(['status', 'amount_paid', 'payment_method'])),
            OrderActions::recordPayment()->after(fn () => $this->refreshFormData(['status', 'amount_paid', 'payment_method'])),
            OrderActions::whatsApp(),
            OrderActions::receipt(),
            DeleteAction::make()
                ->visible(fn (): bool => $this->record->status === OrderStatus::Batal)
                ->modalDescription('Hanya order yang dibatalkan boleh dipadam.'),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->refresh()->recalculateTotals()->syncStock();
        $this->refreshFormData(['amount_paid']);
    }
}
