<?php

namespace App\Filament\Portal\Resources\Orders;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Filament\Portal\Resources\Orders\Pages\CreateOrder;
use App\Filament\Portal\Resources\Orders\Pages\ListOrders;
use App\Filament\Portal\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn as EntryTableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'pesanan saya';

    protected static ?string $navigationLabel = 'Pesanan saya';

    protected static ?string $slug = 'pesanan';

    protected static ?string $recordTitleAttribute = 'code';

    /**
     * Pelanggan hanya nampak order sendiri.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('customer_id', auth()->user()?->customer?->id ?? 0);
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public static function serviceOptions(): array
    {
        return Service::query()
            ->public()
            ->with('priceTiers')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Service $service): array => [$service->id => $service->labelWithPrice()])
            ->all();
    }

    public static function estimateTotal(Get $get): float
    {
        $items = collect($get('items') ?? []);
        $services = Service::query()->public()->with('priceTiers')
            ->whereIn('id', $items->pluck('service_id')->filter())
            ->get()
            ->keyBy('id');

        return round($items->sum(function (array $item) use ($services): float {
            $service = $services->get($item['service_id'] ?? null);
            $quantity = max(1, (int) ($item['quantity'] ?? 1));

            return $service ? $quantity * $service->priceFor($quantity) : 0;
        }), 2);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Apa yang nak dicetak?')
                    ->description('Harga ikut kuantiti — lagi banyak, lagi murah seunit.')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->relationship()
                            ->table([
                                TableColumn::make('Servis')->markAsRequired(),
                                TableColumn::make('Kuantiti')->markAsRequired()->width('20%'),
                                TableColumn::make('Catatan (muka surat, saiz, warna)'),
                            ])
                            ->schema([
                                Select::make('service_id')
                                    ->options(fn (): array => static::serviceOptions())
                                    ->searchable()
                                    ->live()
                                    ->required(),
                                TextInput::make('quantity')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(10000)
                                    ->default(1)
                                    ->live(onBlur: true)
                                    ->required(),
                                TextInput::make('description')
                                    ->maxLength(255),
                            ])
                            ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                                $service = Service::query()->public()->with('priceTiers')->findOrFail($data['service_id']);

                                return [
                                    'service_id' => $service->id,
                                    'quantity' => max(1, (int) $data['quantity']),
                                    'unit_price' => $service->priceFor(max(1, (int) $data['quantity'])),
                                    'description' => $data['description'] ?? null,
                                ];
                            })
                            ->live()
                            ->minItems(1)
                            ->maxItems(20)
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->addActionLabel('Tambah item'),
                        TextEntry::make('estimate')
                            ->label('Anggaran harga')
                            ->state(fn (Get $get): string => Money::format(static::estimateTotal($get)))
                            ->helperText('Harga akhir akan disahkan oleh kami.')
                            ->size('lg')
                            ->weight('bold'),
                    ]),
                Section::make('Fail & butiran')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('attachments')
                            ->label('Muat naik fail (PDF, gambar, Word)')
                            ->multiple()
                            ->disk('local')
                            ->directory('orders')
                            ->visibility('private')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'image/jpeg',
                                'image/png',
                                'image/heic',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->maxSize(51200)
                            ->maxFiles(10)
                            ->helperText('Maksimum 50MB setiap fail. Fail besar boleh hantar melalui WhatsApp / Google Drive link di nota.')
                            ->columnSpanFull(),
                        Select::make('fulfillment')
                            ->label('Ambil / hantar')
                            ->options(FulfillmentMethod::class)
                            ->default(FulfillmentMethod::Ambil)
                            ->required(),
                        DatePicker::make('due_at')
                            ->label('Bila perlu?')
                            ->minDate(today())
                            ->native(false),
                        Textarea::make('customer_notes')
                            ->label('Nota untuk kami')
                            ->placeholder('cth: print depan belakang, jilid comb, nak ambil pukul 9 malam')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Pesanan')
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                EntryTableColumn::make('Item'),
                                EntryTableColumn::make('Kuantiti'),
                                EntryTableColumn::make('Harga'),
                                EntryTableColumn::make('Jumlah'),
                            ])
                            ->schema([
                                TextEntry::make('name')->state(fn ($record): string => $record->displayName()),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price')->money(),
                                TextEntry::make('line_total')->money(),
                            ]),
                        TextEntry::make('customer_notes')
                            ->label('Nota anda')
                            ->placeholder('-'),
                        TextEntry::make('attachments')
                            ->label('Fail dihantar')
                            ->state(fn (Order $record): string => count($record->attachments ?? []).' fail'),
                    ]),
                Section::make('Status')
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        TextEntry::make('code')->label('Kod')->weight('bold'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('created_at')->label('Dihantar')->dateTime(),
                        TextEntry::make('due_at')->label('Perlu pada')->date()->placeholder('-'),
                        TextEntry::make('fulfillment')->label('Ambil / hantar'),
                        TextEntry::make('total')->label('Jumlah')->money()->size('lg')->weight('bold'),
                        TextEntry::make('amount_paid')->label('Dah bayar')->money(),
                        TextEntry::make('payment_status')->label('Bayaran')->badge(),
                        TextEntry::make('payment_instructions')
                            ->label('Cara bayar')
                            ->state(fn (): ?string => Setting::get('payment_instructions'))
                            ->visible(fn (Order $record): bool => $record->balanceDue() > 0 && $record->status !== OrderStatus::Batal),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items.service'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kod')
                    ->weight('bold')
                    ->description(fn (Order $record): string => $record->created_at->translatedFormat('j M Y')),
                TextColumn::make('items_summary')
                    ->label('Item')
                    ->state(fn (Order $record): string => $record->items->map(fn ($item): string => $item->displayName().' ×'.$item->quantity)->implode(', '))
                    ->limit(40)
                    ->wrap(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('total')->label('Jumlah')->money(),
                TextColumn::make('payment_status')->label('Bayaran')->badge(),
            ])
            ->recordActions([
                ViewAction::make(),
                static::cancelAction(),
            ])
            ->emptyStateHeading('Belum ada pesanan')
            ->emptyStateDescription('Tekan "Pesanan baru" untuk hantar fail & order.');
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Batal')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Batal pesanan ini?')
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Baru)
            ->action(function (Order $record): void {
                $record->transitionTo(OrderStatus::Batal);

                Notification::make()->title('Pesanan '.$record->code.' dibatalkan')->success()->send();
            });
    }

    public static function receiptAction(): Action
    {
        return Action::make('receipt')
            ->label('Resit')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $record): string => $record->receiptUrl())
            ->openUrlInNewTab()
            ->visible(fn (Order $record): bool => $record->status !== OrderStatus::Batal);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
