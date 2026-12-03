<?php

namespace App\Filament\Portal\Widgets;

use App\Filament\Portal\Resources\Appointments\AppointmentResource;
use App\Filament\Portal\Resources\Orders\OrderResource;
use App\Models\Setting;
use App\Support\Phone;
use Filament\Widgets\Widget;

class Welcome extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.portal.widgets.welcome';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = Setting::allValues();

        return [
            'user' => auth()->user(),
            'settings' => $settings,
            'orderUrl' => OrderResource::getUrl('create'),
            'appointmentUrl' => AppointmentResource::getUrl('create'),
            'whatsAppUrl' => Phone::whatsAppLink($settings['business_whatsapp'] ?? null, 'Salam, saya '.auth()->user()?->name.'.'),
        ];
    }
}
