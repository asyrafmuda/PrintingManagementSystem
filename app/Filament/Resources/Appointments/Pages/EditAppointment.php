<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\AppointmentActions;
use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AppointmentActions::createOrder(),
            AppointmentActions::viewOrder(),
            AppointmentActions::whatsApp(),
            AppointmentActions::setStatus(AppointmentStatus::Selesai)->after(fn () => $this->refreshFormData(['status'])),
            DeleteAction::make(),
        ];
    }
}
