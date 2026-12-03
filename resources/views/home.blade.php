@php use App\Support\Money; @endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $settings['business_name'] }} · Senarai harga</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #fafaf9; color: #1c1917; font: 15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 32px 20px 48px; }
        header { text-align: center; margin-bottom: 28px; }
        h1 { font-size: 28px; margin: 0 0 6px; }
        .muted { color: #78716c; }
        .cta { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 18px; }
        .btn { display: inline-block; padding: 11px 18px; border-radius: 10px; text-decoration: none; font-weight: 600; }
        .btn-primary { background: #d97706; color: #fff; }
        .btn-wa { background: #16a34a; color: #fff; }
        .btn-ghost { border: 1px solid #d6d3d1; color: #1c1917; background: #fff; }
        section { background: #fff; border: 1px solid #e7e5e4; border-radius: 14px; padding: 18px 20px; margin-bottom: 16px; }
        h2 { font-size: 17px; margin: 0 0 10px; }
        .svc { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; border-top: 1px solid #f5f5f4; }
        .svc:first-of-type { border-top: 0; }
        .price { text-align: right; white-space: nowrap; font-weight: 600; }
        .tiers { font-size: 13px; font-weight: 400; color: #78716c; }
        footer { text-align: center; font-size: 13px; margin-top: 28px; }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <h1>{{ $settings['business_name'] }}</h1>
        <div class="muted">Printing, photostat, buku modul & gambar passport</div>
        <div class="cta">
            <a class="btn btn-primary" href="{{ url('/portal') }}">Hantar order online</a>
            @if ($whatsAppUrl)
                <a class="btn btn-wa" href="{{ $whatsAppUrl }}" target="_blank" rel="noopener">WhatsApp</a>
            @endif
            <a class="btn btn-ghost" href="{{ url('/portal/register') }}">Daftar akaun</a>
        </div>
    </header>

    @forelse ($categories as $category)
        <section>
            <h2>{{ $category->getLabel() }}</h2>
            @foreach ($services[$category->value] as $service)
                <div class="svc">
                    <div>
                        <strong>{{ $service->name }}</strong>
                        @if ($service->description)
                            <div class="muted" style="font-size:13px">{{ $service->description }}</div>
                        @endif
                    </div>
                    <div class="price">
                        {{ Money::format($service->basePrice()) }} <span class="tiers">/ {{ $service->unit }}</span>
                        @if ($service->priceTiers->count() > 1)
                            @foreach ($service->priceTiers->skip(1) as $tier)
                                <div class="tiers">{{ $tier->min_quantity }}+ : {{ Money::format($tier->price) }}</div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
    @empty
        <section class="muted" style="text-align:center">Senarai harga akan dikemas kini tak lama lagi.</section>
    @endforelse

    @if (filled($settings['pickup_location']))
        <footer class="muted">Ambil di: {{ $settings['pickup_location'] }}</footer>
    @endif
</div>
</body>
</html>
