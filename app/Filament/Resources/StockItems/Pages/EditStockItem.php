<?php

namespace App\Filament\Resources\StockItems\Pages;

use App\Filament\Resources\StockItems\StockActions;
use App\Filament\Resources\StockItems\StockItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStockItem extends EditRecord
{
    protected static string $resource = StockItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            StockActions::adjust()->after(fn () => $this->refreshFormData(['quantity'])),
            DeleteAction::make(),
        ];
    }
}
