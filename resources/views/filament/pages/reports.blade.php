@php
    use App\Support\Money;
    $summary = $this->getSummary();
    $top = $this->getTopServices();
    $monthly = $this->getMonthly();
    $funds = $this->getFunds();
    $payback = $this->getPayback();
    $row = 'display:flex;justify-content:space-between;gap:1rem;padding:.55rem 0;border-bottom:1px solid rgba(127,127,127,.15)';
    $cell = 'padding:.5rem .75rem;border-bottom:1px solid rgba(127,127,127,.15);text-align:right;white-space:nowrap';
    $head = 'padding:.5rem .75rem;text-align:right;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;opacity:.6';
@endphp

<x-filament-panels::page>
    <div style="max-width:16rem">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="period">
                @foreach ($this->getPeriodOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));gap:1.5rem">
        <x-filament::section heading="Untung rugi" :description="$this->getPeriodOptions()[$period] ?? ''">
            <div style="{{ $row }}"><span>Bilangan order</span><strong>{{ $summary['orders'] }}</strong></div>
            <div style="{{ $row }}"><span>Jumlah jualan</span><strong>{{ Money::format($summary['sales']) }}</strong></div>
            <div style="{{ $row }}"><span>Duit diterima</span><strong>{{ Money::format($summary['received']) }}</strong></div>
            <div style="{{ $row }}"><span style="opacity:.7">&nbsp;&nbsp;− ke Tabung Stok (kos bahan)</span><span>{{ Money::format($summary['material']) }}</span></div>
            <div style="{{ $row }}"><span style="opacity:.7">&nbsp;&nbsp;− ke Tabung Mesin</span><span>{{ Money::format($summary['machine']) }}</span></div>
            <div style="{{ $row }}"><span>Untung kasar</span><strong>{{ Money::format($summary['gross_profit']) }}</strong></div>
            <div style="{{ $row }}"><span style="opacity:.7">&nbsp;&nbsp;− Belanja operasi & lain-lain</span><span>{{ Money::format($summary['operating_expenses']) }}</span></div>
            <div style="{{ $row }};font-size:1.1rem">
                <strong>Untung bersih</strong>
                <strong style="color:{{ $summary['net_profit'] >= 0 ? 'rgb(22,163,74)' : 'rgb(220,38,38)' }}">{{ Money::format($summary['net_profit']) }}</strong>
            </div>
            <div style="{{ $row }};border:0"><span style="opacity:.7">Belum dibayar pelanggan</span><span>{{ Money::format($summary['outstanding']) }}</span></div>
        </x-filament::section>

        <x-filament::section heading="Duit keluar" :description="$this->getPeriodOptions()[$period] ?? ''">
            <div style="{{ $row }}"><span>Beli stok</span><span>{{ Money::format($summary['stock_purchases']) }}</span></div>
            <div style="{{ $row }}"><span>Servis & alat ganti printer</span><span>{{ Money::format($summary['maintenance']) }}</span></div>
            <div style="{{ $row }}"><span>Operasi, pemasaran & lain-lain</span><span>{{ Money::format($summary['operating_expenses']) }}</span></div>
            <div style="{{ $row }}"><span>Modal</span><span>{{ Money::format($summary['capital']) }}</span></div>
            <div style="{{ $row }};border:0"><span>Untung yang diambil</span><span>{{ Money::format($summary['owner_withdrawals']) }}</span></div>
        </x-filament::section>

        <x-filament::section heading="Tabung sekarang" description="Baki sepanjang masa">
            <div style="{{ $row }}"><span>Tabung Stok</span><strong>{{ Money::format($funds['stok']) }}</strong></div>
            <div style="{{ $row }}"><span>Tabung Mesin</span><strong>{{ Money::format($funds['mesin']) }}</strong></div>
            <div style="{{ $row }}"><span>Tabung Untung</span><strong>{{ Money::format($funds['untung']) }}</strong></div>
            <div style="{{ $row }};border:0">
                <span>Modal pulang</span>
                <strong>{{ $payback['percent'] }}% <span style="font-weight:400;opacity:.7">({{ Money::format(max(0, $payback['recovered'])) }} / {{ Money::format($payback['capital']) }})</span></strong>
            </div>
        </x-filament::section>
    </div>

    <x-filament::section heading="Servis paling laku" :description="$this->getPeriodOptions()[$period] ?? ''">
        @if ($top->isEmpty())
            <p style="opacity:.6">Belum ada jualan dalam tempoh ni.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse">
                    <thead>
                    <tr>
                        <th style="{{ $head }};text-align:left">Servis</th>
                        <th style="{{ $head }}">Kuantiti</th>
                        <th style="{{ $head }}">Jualan</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($top as $service)
                        <tr>
                            <td style="{{ $cell }};text-align:left;white-space:normal">{{ $service['name'] }}</td>
                            <td style="{{ $cell }}">{{ number_format($service['quantity']) }}</td>
                            <td style="{{ $cell }}">{{ Money::format($service['sales']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Prestasi bulanan" description="12 bulan terakhir">
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse">
                <thead>
                <tr>
                    <th style="{{ $head }};text-align:left">Bulan</th>
                    <th style="{{ $head }}">Order</th>
                    <th style="{{ $head }}">Jualan</th>
                    <th style="{{ $head }}">Diterima</th>
                    <th style="{{ $head }}">Kos bahan</th>
                    <th style="{{ $head }}">Belanja</th>
                    <th style="{{ $head }}">Untung bersih</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($monthly as $month)
                    <tr>
                        <td style="{{ $cell }};text-align:left">{{ $month['label'] }}</td>
                        <td style="{{ $cell }}">{{ $month['orders'] }}</td>
                        <td style="{{ $cell }}">{{ Money::format($month['sales']) }}</td>
                        <td style="{{ $cell }}">{{ Money::format($month['received']) }}</td>
                        <td style="{{ $cell }}">{{ Money::format($month['material']) }}</td>
                        <td style="{{ $cell }}">{{ Money::format($month['operating_expenses']) }}</td>
                        <td style="{{ $cell }};font-weight:600;color:{{ $month['net_profit'] >= 0 ? 'inherit' : 'rgb(220,38,38)' }}">{{ Money::format($month['net_profit']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
