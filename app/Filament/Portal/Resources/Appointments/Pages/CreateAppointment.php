<?php

namespace App\Filament\Portal\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
use App\Filament\Portal\Resources\Appointments\AppointmentResource;
use App\Models\Service;
use App\Services\AppointmentSlotService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateAppointment extends CreateRecord
{
    protected static string $resource = AppointmentResource::class;

    protected static ?string $title = 'Tempah slot ambil gambar';

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Tempah');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $slots = app(AppointmentSlotService::class);

        if (! $slots->isAvailable($data['scheduled_at'])) {
            throw ValidationException::withMessages([
                'data.scheduled_at' => 'Slot ni dah tak available. Sila pilih masa lain.',
            ]);
        }

        $service = Service::query()->public()->where('needs_appointment', true)->findOrFail($data['service_id']);
        $customer = auth()->user()->customerProfile();

        return [
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'scheduled_at' => $data['scheduled_at'],
            'duration_minutes' => $slots->slotMinutes(),
            'status' => AppointmentStatus::Dijadual,
            'notes' => $data['notes'] ?? null,
        ];
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Slot ditempah: '.$this->record->scheduled_at->translatedFormat('l j M, g:i A');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
