<?php

namespace App\Filament\Portal\Resources\Orders\Pages;

use App\Filament\Portal\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Pesanan '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::receiptAction(),
            OrderResource::cancelAction()->after(fn () => $this->refreshFormData(['status'])),
        ];
    }
}
