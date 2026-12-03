<?php

namespace App\Filament\Resources\StockItems\Schemas;

use App\Models\StockItem;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Item stok')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->placeholder('Kertas A4 80gsm')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('unit')
                            ->label('Unit')
                            ->helperText('Unit paling kecil yang diguna: keping, ml, batang')
                            ->default('keping')
                            ->required()
                            ->maxLength(30),
                        TextEntry::make('quantity_display')
                            ->label('Baki semasa')
                            ->state(fn (?StockItem $record): ?string => $record?->formattedQuantity())
                            ->color(fn (?StockItem $record): ?string => $record?->isLow() ? 'danger' : null)
                            ->helperText('Guna butang "Laras stok" atau rekod belian di Belanja untuk ubah baki.')
                            ->visibleOn('edit'),
                        TextInput::make('opening_quantity')
                            ->label('Stok awal')
                            ->numeric()
                            ->minValue(0)
                            ->step('any')
                            ->default(0)
                            ->dehydrated(false)
                            ->visibleOn('create'),
                        TextInput::make('reorder_level')
                            ->label('Paras beli semula')
                            ->helperText('Bagi amaran bila baki jatuh ke paras ini.')
                            ->numeric()
                            ->minValue(0)
                            ->step('any')
                            ->default(0)
                            ->required(),
                        TextInput::make('cost_per_unit')
                            ->label('Kos seunit')
                            ->helperText('Dikemas kini automatik setiap kali rekod belian stok.')
                            ->numeric()
                            ->minValue(0)
                            ->step('any')
                            ->prefix('RM')
                            ->default(0),
                        Textarea::make('notes')
                            ->label('Nota (cth: kedai beli, link Shopee)')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
