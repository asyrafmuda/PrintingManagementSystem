<?php

namespace App\Filament\Resources\Appointments\Schemas;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Models\Appointment;
use App\Models\Customer;
use App\Services\AppointmentSlotService;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class AppointmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Janji temu')
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->columns(2)
                    ->schema([
                        Select::make('customer_id')
                            ->label('Pelanggan (jika dah berdaftar)')
                            ->relationship('customer', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Customer $record): string => $record->name.($record->phone ? ' · '.$record->phone : ''))
                            ->searchable(['name', 'phone'])
                            ->preload()
                            ->createOptionForm(CustomerForm::fields())
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($customer = Customer::query()->find($state)) {
                                    $set('name', $customer->name);
                                    $set('phone', $customer->phone);
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('No. telefon')
                            ->tel()
                            ->maxLength(30),
                        Select::make('service_id')
                            ->label('Servis')
                            ->relationship('service', 'name', fn (Builder $query) => $query->where('needs_appointment', true)->orderBy('sort'))
                            ->preload(),
                        Select::make('status')
                            ->label('Status')
                            ->options(AppointmentStatus::class)
                            ->default(AppointmentStatus::Dijadual)
                            ->required(),
                        DateTimePicker::make('scheduled_at')
                            ->label('Tarikh & masa')
                            ->seconds(false)
                            ->minutesStep(5)
                            ->native(false)
                            ->live()
                            ->required()
                            ->rule(fn (Get $get, ?Appointment $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                                if (! in_array($get('status'), [AppointmentStatus::Dijadual, AppointmentStatus::Dijadual->value, null], true)) {
                                    return;
                                }

                                if (app(AppointmentSlotService::class)->overlaps($value, (int) ($get('duration_minutes') ?: 15), $record?->id)) {
                                    $fail('Masa ni bertindih dengan janji temu lain.');
                                }
                            }),
                        TextInput::make('duration_minutes')
                            ->label('Tempoh')
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->suffix('minit')
                            ->default(fn (): int => app(AppointmentSlotService::class)->slotMinutes())
                            ->required(),
                        Textarea::make('notes')
                            ->label('Nota')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Slot kosong')
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        TextEntry::make('free_slots')
                            ->hiddenLabel()
                            ->state(fn (Get $get, ?Appointment $record): string => static::freeSlotsText($get('scheduled_at'), $record?->id)),
                    ]),
            ]);
    }

    protected static function freeSlotsText(mixed $date, ?int $ignoreId): string
    {
        $service = app(AppointmentSlotService::class);
        $day = $date ? CarbonImmutable::parse($date) : CarbonImmutable::today();
        [$open, $close] = $service->openingHours($day);

        $slots = $service->availableSlots($day, $ignoreId);

        $heading = $day->translatedFormat('l, j M').' ('.$open->format('g:i A').' – '.$close->format('g:i A').')';

        if ($slots === []) {
            return $heading.': tiada slot kosong.';
        }

        return $heading.': '.implode(', ', array_values($slots));
    }
}
