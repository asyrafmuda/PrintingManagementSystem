<x-filament-widgets::widget>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:flex-start">
            <div style="min-width:16rem;flex:1">
                <h2 style="font-size:1.25rem;font-weight:700;margin:0">Salam, {{ $user?->name }}</h2>
                <p style="opacity:.7;margin:.25rem 0 0">
                    Hantar fail untuk print, semak status pesanan dan tempah slot ambil gambar di sini.
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                <x-filament::button tag="a" :href="$orderUrl" icon="heroicon-o-document-arrow-up">
                    Pesanan baru
                </x-filament::button>
                <x-filament::button tag="a" :href="$appointmentUrl" color="gray" icon="heroicon-o-camera">
                    Tempah ambil gambar
                </x-filament::button>
                @if ($whatsAppUrl)
                    <x-filament::button tag="a" :href="$whatsAppUrl" target="_blank" color="success" icon="heroicon-o-chat-bubble-left-right">
                        WhatsApp
                    </x-filament::button>
                @endif
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:1rem;margin-top:1.25rem">
            @if (filled($settings['pickup_location']))
                <div>
                    <div style="font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;opacity:.6">Lokasi ambil</div>
                    <div style="white-space:pre-line">{{ $settings['pickup_location'] }}</div>
                </div>
            @endif
            @if (filled($settings['payment_instructions']))
                <div>
                    <div style="font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;opacity:.6">Cara bayar</div>
                    <div style="white-space:pre-line">{{ $settings['payment_instructions'] }}</div>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
