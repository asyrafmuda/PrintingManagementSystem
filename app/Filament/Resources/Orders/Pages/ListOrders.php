<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Order baru'),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'aktif' => Tab::make('Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->open())
                ->badge(Order::query()->open()->count()),
        ];

        foreach (OrderStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status === OrderStatus::Siap ? 'Siap' : $status->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status->value));
        }

        $tabs['belum_bayar'] = Tab::make('Belum bayar')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->notCancelled()
                ->where('payment_status', '!=', PaymentStatus::Dibayar->value))
            ->badgeColor('danger')
            ->badge(Order::query()->notCancelled()->where('payment_status', '!=', PaymentStatus::Dibayar->value)->count() ?: null);

        $tabs['semua'] = Tab::make('Semua');

        return $tabs;
    }
}
