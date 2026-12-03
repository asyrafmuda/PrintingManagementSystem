<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Enums\ServiceCategory;
use App\Support\Money;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Maklumat servis')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama servis')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('category')
                            ->label('Kategori')
                            ->options(ServiceCategory::class)
                            ->required(),
                        TextInput::make('unit')
                            ->label('Unit')
                            ->helperText('Contoh: keping, muka, set, naskhah')
                            ->default('keping')
                            ->required()
                            ->maxLength(30),
                        Textarea::make('description')
                            ->label('Penerangan')
                            ->helperText('Dipaparkan kepada pelanggan di portal & senarai harga.')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Paparan')
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Toggle::make('is_public')
                            ->label('Papar di portal pelanggan')
                            ->default(true),
                        Toggle::make('needs_appointment')
                            ->label('Perlu janji temu (ambil gambar)')
                            ->default(false),
                        TextInput::make('sort')
                            ->label('Susunan')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Harga ikut kuantiti')
                    ->description('Harga seunit. Sistem pilih tier paling tinggi yang layak ikut kuantiti order. Tier pertama mesti bermula dari 1.')
                    ->columnSpan(2)
                    ->schema([
                        Repeater::make('priceTiers')
                            ->hiddenLabel()
                            ->relationship()
                            ->table([
                                TableColumn::make('Kuantiti minimum'),
                                TableColumn::make('Harga seunit'),
                            ])
                            ->schema([
                                TextInput::make('min_quantity')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->distinct()
                                    ->required(),
                                TextInput::make('price')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('RM')
                                    ->live(onBlur: true)
                                    ->required(),
                            ])
                            ->minItems(1)
                            ->defaultItems(1)
                            ->reorderable(false)
                            ->addActionLabel('Tambah tier harga'),
                    ]),
                Section::make('Kos seunit')
                    ->description('Untuk kira untung & isi tabung.')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('material_cost')
                            ->label('Kos bahan (kertas + dakwat)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('RM')
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),
                        TextInput::make('machine_cost')
                            ->label('Simpanan mesin')
                            ->helperText('Duit ketepikan untuk servis / ganti printer.')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('RM')
                            ->default(0)
                            ->live(onBlur: true)
                            ->required(),
                        TextEntry::make('margin_preview')
                            ->label('Untung seunit (harga tier pertama)')
                            ->state(fn (Get $get): string => static::marginPreview($get)),
                    ]),
                Section::make('Bahan stok yang diguna')
                    ->description('Stok akan ditolak automatik bila order jadi Siap. Contoh: Gambar 4R guna 1 keping "Kertas foto 4R glossy".')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('stockUsages')
                            ->hiddenLabel()
                            ->relationship()
                            ->table([
                                TableColumn::make('Item stok'),
                                TableColumn::make('Kuantiti seunit servis'),
                            ])
                            ->schema([
                                Select::make('stock_item_id')
                                    ->relationship('stockItem', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->distinct()
                                    ->required(),
                                TextInput::make('quantity_per_unit')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step('any')
                                    ->default(1)
                                    ->required(),
                            ])
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->addActionLabel('Tambah bahan'),
                    ]),
            ]);
    }

    protected static function marginPreview(Get $get): string
    {
        $tiers = collect($get('priceTiers') ?? [])
            ->filter(fn ($tier) => is_numeric($tier['price'] ?? null))
            ->sortBy(fn ($tier) => (int) ($tier['min_quantity'] ?? 1));

        if ($tiers->isEmpty()) {
            return '-';
        }

        $price = (float) $tiers->first()['price'];
        $cost = (float) $get('material_cost') + (float) $get('machine_cost');
        $profit = $price - $cost;
        $percent = $price > 0 ? round($profit / $price * 100) : 0;

        return Money::format($profit).' ('.$percent.'%)'.($profit < 0 ? ' — RUGI!' : '');
    }
}
