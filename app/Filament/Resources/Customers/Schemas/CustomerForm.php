<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerType;
use App\Models\Customer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    /**
     * Medan asas pelanggan. Diguna semula dalam borang "tambah pelanggan baru" di order & janji temu.
     *
     * @return array<\Filament\Schemas\Components\Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->maxLength(255),
            TextInput::make('phone')
                ->label('No. telefon / WhatsApp')
                ->tel()
                ->placeholder('012-345 6789')
                ->maxLength(30),
            Select::make('type')
                ->label('Jenis pelanggan')
                ->options(CustomerType::class)
                ->default(CustomerType::Umum)
                ->required(),
            TextInput::make('school')
                ->label('Sekolah / organisasi')
                ->maxLength(255),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Maklumat pelanggan')
                    ->columns(2)
                    ->schema([
                        ...static::fields(),
                        TextInput::make('email')
                            ->label('Emel')
                            ->email()
                            ->maxLength(255),
                        TextEntry::make('portal_account')
                            ->label('Akaun portal')
                            ->state(fn (?Customer $record): string => $record?->user ? 'Ada ('.$record->user->email.')' : 'Tiada')
                            ->visibleOn('edit'),
                        Textarea::make('notes')
                            ->label('Nota')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
