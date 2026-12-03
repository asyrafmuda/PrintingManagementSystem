<?php

namespace App\Filament\Resources\StockItems\Pages;

use App\Enums\StockMovementType;
use App\Filament\Resources\StockItems\StockItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStockItem extends CreateRecord
{
    protected static string $resource = StockItemResource::class;

    protected function afterCreate(): void
    {
        $opening = (float) ($this->form->getRawState()['opening_quantity'] ?? 0);

        if ($opening > 0) {
            $this->record->adjust($opening, StockMovementType::Laras, 'Stok awal');
        }
    }
}
