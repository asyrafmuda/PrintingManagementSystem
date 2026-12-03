<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'akan_datang' => Tab::make('Akan datang')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('scheduled_at', '>=', now()->startOfDay())
                    ->where('status', AppointmentStatus::Dijadual->value))
                ->badge(Appointment::query()->upcoming()->count() ?: null),
            'hari_ini' => Tab::make('Hari ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('scheduled_at', today())),
            'lepas' => Tab::make('Lepas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('scheduled_at', '<', now()->startOfDay())->reorder('scheduled_at', 'desc')),
            'semua' => Tab::make('Semua'),
        ];
    }
}
