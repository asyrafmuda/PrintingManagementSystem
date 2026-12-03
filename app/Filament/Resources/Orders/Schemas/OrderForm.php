<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->schema([
                        static::customerSection(),
                        static::itemsSection(),
                        static::filesSection(),
                    ]),
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        static::statusSection(),
                        static::paymentSection(),
                    ]),
            ]);
    }

    protected static function customerSection(): Section
    {
        return Section::make('Pelanggan')
            ->columns(2)
            ->schema([
                Select::make('customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Customer $record): string => $record->name.($record->phone ? ' · '.$record->phone : ''))
                    ->searchable(['name', 'phone', 'school'])
                    ->preload()
                    ->default(fn (): ?int => request()->integer('customer') ?: null)
                    ->createOptionForm(CustomerForm::fields())
                    ->createOptionModalHeading('Pelanggan baru')
                    ->required()
                    ->columnSpanFull(),
                Select::make('source')
                    ->label('Order dari')
                    ->options(OrderSource::class)
                    ->default(OrderSource::WhatsApp)
                    ->required(),
                Select::make('fulfillment')
                    ->label('Ambil / hantar')
                    ->options(FulfillmentMethod::class)
                    ->default(FulfillmentMethod::Ambil)
                    ->required(),
            ]);
    }

    protected static function itemsSection(): Section
    {
        return Section::make('Item')
            ->description('Harga seunit diisi automatik ikut tier kuantiti. Boleh ubah manual kalau perlu.')
            ->schema([
                Repeater::make('items')
                    ->hiddenLabel()
                    ->relationship()
                    ->table([
                        TableColumn::make('Servis')->width('38%'),
                        TableColumn::make('Kuantiti')->width('14%'),
                        TableColumn::make('Harga seunit')->width('22%'),
                        TableColumn::make('Catatan'),
                    ])
                    ->schema([
                        Select::make('service_id')
                            ->options(fn (): array => static::serviceOptions())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::fillUnitPrice($get, $set))
                            ->required(),
                        TextInput::make('quantity')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::fillUnitPrice($get, $set))
                            ->required(),
                        TextInput::make('unit_price')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('RM')
                            ->live(onBlur: true)
                            ->required(),
                        TextInput::make('description')
                            ->placeholder('cth: nama fail, saiz')
                            ->maxLength(255),
                    ])
                    ->live()
                    ->minItems(1)
                    ->defaultItems(1)
                    ->reorderable(false)
                    ->addActionLabel('Tambah item'),
            ]);
    }

    protected static function filesSection(): Section
    {
        return Section::make('Fail & nota')
            ->collapsible()
            ->schema([
                FileUpload::make('attachments')
                    ->label('Fail pelanggan (PDF / gambar)')
                    ->multiple()
                    ->disk('local')
                    ->directory('orders')
                    ->visibility('private')
                    ->maxSize(51200)
                    ->maxFiles(20)
                    ->downloadable()
                    ->openable()
                    ->previewable(false),
                Textarea::make('customer_notes')
                    ->label('Nota dari pelanggan')
                    ->rows(2),
                Textarea::make('notes')
                    ->label('Nota dalaman')
                    ->helperText('Tak dipaparkan kepada pelanggan.')
                    ->rows(2),
            ]);
    }

    protected static function statusSection(): Section
    {
        return Section::make('Status')
            ->schema([
                TextEntry::make('code')
                    ->label('Kod order')
                    ->state(fn (?Order $record): string => $record?->code ?? 'Dijana selepas simpan')
                    ->weight('bold'),
                Select::make('status')
                    ->label('Status')
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::Baru)
                    ->helperText('Stok ditolak automatik bila Siap / Selesai, dipulangkan bila Batal.')
                    ->required(),
                DateTimePicker::make('due_at')
                    ->label('Perlu siap pada')
                    ->seconds(false)
                    ->native(false),
            ]);
    }

    protected static function paymentSection(): Section
    {
        return Section::make('Bayaran')
            ->schema([
                TextEntry::make('subtotal_preview')
                    ->label('Subtotal')
                    ->state(fn (Get $get): string => Money::format(static::totals($get)['subtotal'])),
                TextInput::make('discount')
                    ->label('Diskaun')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('RM')
                    ->default(0)
                    ->live(onBlur: true),
                TextEntry::make('total_preview')
                    ->label('Jumlah')
                    ->state(fn (Get $get): string => Money::format(static::totals($get)['total']))
                    ->size('lg')
                    ->weight('bold'),
                TextInput::make('amount_paid')
                    ->label('Dah bayar')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('RM')
                    ->default(0)
                    ->live(onBlur: true)
                    ->suffixAction(
                        Action::make('payInFull')
                            ->label('Bayar penuh')
                            ->tooltip('Bayar penuh')
                            ->icon(Heroicon::OutlinedCheckCircle)
                            ->action(fn (Get $get, Set $set) => $set('amount_paid', number_format(static::totals($get)['total'], 2, '.', ''))),
                    ),
                Select::make('payment_method')
                    ->label('Cara bayar')
                    ->options(PaymentMethod::class),
                TextEntry::make('balance_preview')
                    ->label('Baki')
                    ->state(fn (Get $get): string => Money::format(static::totals($get)['balance']))
                    ->color(fn (Get $get): string => static::totals($get)['balance'] > 0 ? 'danger' : 'success'),
                TextEntry::make('profit_preview')
                    ->label('Anggaran untung order ini')
                    ->state(fn (Get $get): string => Money::format(static::totals($get)['profit']))
                    ->helperText('Jumlah tolak kos bahan & simpanan mesin.'),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public static function serviceOptions(): array
    {
        return Service::query()
            ->active()
            ->with('priceTiers')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Service $service): array => [$service->id => $service->labelWithPrice()])
            ->all();
    }

    public static function fillUnitPrice(Get $get, Set $set): void
    {
        $service = Service::query()->with('priceTiers')->find($get('service_id'));

        if (! $service) {
            return;
        }

        $set('unit_price', number_format($service->priceFor(max(1, (int) $get('quantity'))), 2, '.', ''));
    }

    /**
     * Kira jumlah secara live dari borang (anggaran — jumlah sebenar dikira semula masa simpan).
     *
     * @return array{subtotal: float, total: float, balance: float, profit: float}
     */
    public static function totals(Get $get): array
    {
        $items = collect($get('items') ?? []);

        $services = Service::query()
            ->whereIn('id', $items->pluck('service_id')->filter()->unique())
            ->get(['id', 'material_cost', 'machine_cost'])
            ->keyBy('id');

        $subtotal = 0.0;
        $cost = 0.0;

        foreach ($items as $item) {
            $quantity = max(0, (int) ($item['quantity'] ?? 0));
            $subtotal += $quantity * (float) ($item['unit_price'] ?? 0);

            if ($service = $services->get($item['service_id'] ?? null)) {
                $cost += $quantity * $service->unitCost();
            }
        }

        $total = max(0, round($subtotal - (float) $get('discount'), 2));

        return [
            'subtotal' => round($subtotal, 2),
            'total' => $total,
            'balance' => max(0, round($total - (float) $get('amount_paid'), 2)),
            'profit' => round($total - $cost, 2),
        ];
    }
}
