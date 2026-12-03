@php
    use App\Support\Money;
    $balance = $order->balanceDue();
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Resit {{ $order->code }} · {{ $settings['business_name'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f4f4f5; color: #18181b; font: 14px/1.5 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .receipt { max-width: 520px; margin: 24px auto; background: #fff; padding: 28px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h1 { font-size: 20px; margin: 0; }
        .muted { color: #71717a; }
        .row { display: flex; justify-content: space-between; gap: 12px; }
        .head { border-bottom: 2px dashed #e4e4e7; padding-bottom: 16px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #71717a; padding: 6px 0; border-bottom: 1px solid #e4e4e7; }
        td { padding: 8px 0; border-bottom: 1px solid #f4f4f5; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals { margin-top: 12px; }
        .totals .row { padding: 3px 0; }
        .grand { font-size: 18px; font-weight: 700; border-top: 2px solid #18181b; padding-top: 8px !important; margin-top: 6px; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .paid { background: #dcfce7; color: #166534; }
        .unpaid { background: #fee2e2; color: #991b1b; }
        .partial { background: #fef3c7; color: #92400e; }
        .note { margin-top: 18px; padding: 12px; background: #fafafa; border-radius: 8px; white-space: pre-line; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; }
        .print { display: block; width: 100%; margin-top: 16px; padding: 10px; border: 0; border-radius: 8px; background: #18181b; color: #fff; font-size: 14px; cursor: pointer; }
        @media print { body { background: #fff; } .receipt { box-shadow: none; margin: 0; max-width: none; } .print { display: none; } }
    </style>
</head>
<body>
<div class="receipt">
    <div class="head">
        <div class="row">
            <div>
                <h1>{{ $settings['business_name'] }}</h1>
                @if (filled($settings['business_whatsapp']))
                    <div class="muted">WhatsApp: {{ $settings['business_whatsapp'] }}</div>
                @endif
            </div>
            <div style="text-align:right">
                <strong>RESIT</strong>
                <div class="muted">{{ $order->code }}</div>
            </div>
        </div>
    </div>

    <div class="row" style="margin-bottom:16px">
        <div>
            <div class="muted">Pelanggan</div>
            <strong>{{ $order->customer?->name }}</strong>
            @if ($order->customer?->school)
                <div class="muted">{{ $order->customer->school }}</div>
            @endif
        </div>
        <div style="text-align:right">
            <div class="muted">Tarikh</div>
            <strong>{{ $order->created_at->translatedFormat('j M Y') }}</strong>
            <div>
                @php($status = $order->payment_status->value)
                <span class="badge {{ $status === 'dibayar' ? 'paid' : ($status === 'separa' ? 'partial' : 'unpaid') }}">{{ $order->payment_status->getLabel() }}</span>
            </div>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Item</th>
            <th class="num">Kuantiti</th>
            <th class="num">Harga</th>
            <th class="num">Jumlah</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>
                    {{ $item->service?->name ?? $item->description }}
                    @if ($item->service && $item->description)
                        <div class="muted" style="font-size:12px">{{ $item->description }}</div>
                    @endif
                </td>
                <td class="num">{{ $item->quantity }}</td>
                <td class="num">{{ Money::format($item->unit_price) }}</td>
                <td class="num">{{ Money::format($item->line_total) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row"><span class="muted">Subtotal</span><span>{{ Money::format($order->subtotal) }}</span></div>
        @if ((float) $order->discount > 0)
            <div class="row"><span class="muted">Diskaun</span><span>-{{ Money::format($order->discount) }}</span></div>
        @endif
        <div class="row grand"><span>Jumlah</span><span>{{ Money::format($order->total) }}</span></div>
        <div class="row"><span class="muted">Dibayar{{ $order->payment_method ? ' ('.$order->payment_method->getLabel().')' : '' }}</span><span>{{ Money::format($order->amount_paid) }}</span></div>
        @if ($balance > 0)
            <div class="row" style="color:#991b1b;font-weight:600"><span>Baki</span><span>{{ Money::format($balance) }}</span></div>
        @endif
    </div>

    @if ($balance > 0 && filled($settings['payment_instructions']))
        <div class="note"><strong>Cara bayar</strong><br>{{ $settings['payment_instructions'] }}</div>
    @endif

    @if (filled($settings['receipt_footer']))
        <div class="footer muted">{{ $settings['receipt_footer'] }}</div>
    @endif

    <button class="print" onclick="window.print()">Cetak / simpan PDF</button>
</div>
</body>
</html>
