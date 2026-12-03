<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Enums\ExpenseCategory;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        $isStock = fn (Get $get): bool => static::category($get) === ExpenseCategory::Stok;

        return $schema
            ->components([
                Section::make('Belanja')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('date')
                            ->label('Tarikh')
                            ->default(now())
                            ->required(),
                        Select::make('category')
                            ->label('Kategori')
                            ->options(ExpenseCategory::class)
                            ->helperText(fn (Get $get): ?string => match (static::category($get)) {
                                ExpenseCategory::Modal => 'Duit keluar untuk mula bisnes. Sistem kira bila modal ni pulang.',
                                ExpenseCategory::Stok => 'Diambil dari Tabung Stok. Stok terus bertambah.',
                                ExpenseCategory::Penyelenggaraan => 'Diambil dari Tabung Mesin.',
                                ExpenseCategory::AmbilUntung => 'Duit untung yang kau keluarkan untuk diri sendiri.',
                                ExpenseCategory::Operasi, ExpenseCategory::Pemasaran, ExpenseCategory::Lain => 'Ditolak dari untung bersih.',
                                default => null,
                            })
                            ->live()
                            ->required(),
                        TextInput::make('description')
                            ->label('Keterangan')
                            ->placeholder('cth: Kertas A4 Double A 5 rim')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('amount')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('RM')
                            ->required(),
                        Select::make('stock_item_id')
                            ->label('Item stok')
                            ->relationship('stockItem', 'name')
                            ->searchable()
                            ->preload()
                            ->visible($isStock)
                            ->required($isStock),
                        TextInput::make('stock_quantity')
                            ->label('Kuantiti dibeli')
                            ->helperText('Dalam unit item stok (cth: 5 rim = 2500 keping).')
                            ->numeric()
                            ->minValue(0.0001)
                            ->step('any')
                            ->visible($isStock)
                            ->required($isStock),
                        FileUpload::make('receipt')
                            ->label('Resit / invois')
                            ->disk('local')
                            ->directory('receipts')
                            ->visibility('private')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable(),
                        Textarea::make('notes')
                            ->label('Nota')
                            ->rows(2),
                    ]),
            ]);
    }

    protected static function category(Get $get): ?ExpenseCategory
    {
        $value = $get('category');

        return $value instanceof ExpenseCategory ? $value : ExpenseCategory::tryFrom((string) $value);
    }
}
