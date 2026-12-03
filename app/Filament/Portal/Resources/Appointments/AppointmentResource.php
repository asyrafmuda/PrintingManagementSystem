<?php

namespace App\Filament\Portal\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Filament\Portal\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Portal\Resources\Appointments\Pages\ListAppointments;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\AppointmentSlotService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'janji temu';

    protected static ?string $pluralModelLabel = 'janji temu ambil gambar';

    protected static ?string $navigationLabel = 'Tempah ambil gambar';

    protected static ?string $slug = 'janji-temu';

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

    public static function form(Schema $schema): Schema
    {
        $slots = app(AppointmentSlotService::class);

        return $schema
            ->columns(1)
            ->components([
                Section::make('Pilih slot')
                    ->description(fn (): string => static::hoursDescription())
                    ->columns(2)
                    ->schema([
                        Select::make('service_id')
                            ->label('Servis')
                            ->options(fn (): array => Service::query()
                                ->public()
                                ->where('needs_appointment', true)
                                ->with('priceTiers')
                                ->orderBy('sort')
                                ->get()
                                ->mapWithKeys(fn (Service $service): array => [$service->id => $service->labelWithPrice()])
                                ->all())
                            ->required()
                            ->columnSpanFull(),
                        DatePicker::make('date')
                            ->label('Tarikh')
                            ->native(false)
                            ->minDate(today())
                            ->maxDate(today()->addDays($slots->daysAhead()))
                            ->default(today())
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('scheduled_at', null))
                            ->required(),
                        Select::make('scheduled_at')
                            ->label('Masa')
                            ->options(fn (Get $get): array => $get('date') ? $slots->availableSlots($get('date')) : [])
                            ->placeholder(fn (Get $get): string => $get('date') && $slots->availableSlots($get('date')) === []
                                ? 'Penuh / tutup — cuba tarikh lain'
                                : 'Pilih masa')
                            ->required(),
                        Textarea::make('notes')
                            ->label('Nota (pilihan)')
                            ->placeholder('cth: gambar untuk 2 orang anak')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),
                Section::make('Lokasi')
                    ->schema([
                        TextEntry::make('location')
                            ->hiddenLabel()
                            ->state(fn (): ?string => Setting::get('pickup_location')),
                    ]),
            ]);
    }

    protected static function hoursDescription(): string
    {
        $settings = Setting::allValues();

        return sprintf(
            'Isnin–Jumaat %s–%s, Sabtu & Ahad %s–%s. Setiap slot %s minit.',
            $settings['weekday_start'],
            $settings['weekday_end'],
            $settings['weekend_start'],
            $settings['weekend_end'],
            $settings['slot_minutes'],
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('service'))
            ->defaultSort('scheduled_at', 'desc')
            ->columns([
                TextColumn::make('scheduled_at')->label('Masa')->dateTime(),
                TextColumn::make('service.name')->label('Servis')->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Batal')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Appointment $record): bool => $record->status === AppointmentStatus::Dijadual && $record->scheduled_at->isFuture())
                    ->action(function (Appointment $record): void {
                        $record->update(['status' => AppointmentStatus::Batal]);

                        Notification::make()->title('Janji temu dibatalkan')->success()->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada tempahan')
            ->emptyStateDescription('Tempah slot untuk ambil gambar passport / IC.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'create' => CreateAppointment::route('/create'),
        ];
    }
}
