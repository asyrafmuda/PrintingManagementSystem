<?php

namespace App\Filament\Portal\Resources\Orders\Pages;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Filament\Portal\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Pesanan baru';

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Hantar pesanan');
    }

    /**
     * Medan sensitif (status, harga, bayaran) ditetapkan di server, bukan dari borang.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            'customer_id' => auth()->user()->customerProfile()->id,
            'status' => OrderStatus::Baru,
            'source' => OrderSource::Portal,
            'fulfillment' => $data['fulfillment'],
            'due_at' => $data['due_at'] ?? null,
            'attachments' => $data['attachments'] ?? [],
            'customer_notes' => $data['customer_notes'] ?? null,
            'discount' => 0,
            'amount_paid' => 0,
        ];
    }

    protected function afterCreate(): void
    {
        $this->record->refresh()->recalculateTotals();
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pesanan '.$this->record->code.' dihantar. Kami akan WhatsApp untuk sahkan.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
