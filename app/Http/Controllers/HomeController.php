<?php

namespace App\Http\Controllers;

use App\Enums\ServiceCategory;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Phone;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $services = Service::query()
            ->public()
            ->with('priceTiers')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Service $service): string => $service->category->value);

        $settings = Setting::allValues();

        return view('home', [
            'settings' => $settings,
            'categories' => collect(ServiceCategory::cases())->filter(fn (ServiceCategory $category) => $services->has($category->value)),
            'services' => $services,
            'whatsAppUrl' => Phone::whatsAppLink($settings['business_whatsapp'] ?? null, 'Salam, saya nak tanya pasal servis printing.'),
        ]);
    }
}
