<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Tetapan';

    protected static ?string $navigationLabel = 'Tetapan bisnes';

    protected static ?string $title = 'Tetapan bisnes';

    protected static ?string $slug = 'tetapan';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::allValues());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Bisnes')
                        ->description('Dipapar di resit, mesej WhatsApp dan portal pelanggan.')
                        ->columns(2)
                        ->schema([
                            TextInput::make('business_name')
                                ->label('Nama bisnes')
                                ->required()
                                ->maxLength(100),
                            TextInput::make('business_whatsapp')
                                ->label('No. WhatsApp bisnes')
                                ->tel()
                                ->placeholder('012-345 6789'),
                            Textarea::make('pickup_location')
                                ->label('Lokasi ambil barang')
                                ->rows(2),
                            Textarea::make('payment_instructions')
                                ->label('Cara bayar')
                                ->helperText('cth: DuitNow 012-3456789 (Nama), Maybank 1234...')
                                ->rows(2),
                            Textarea::make('receipt_footer')
                                ->label('Nota bawah resit')
                                ->rows(2)
                                ->columnSpanFull(),
                        ]),
                    Section::make('Janji temu ambil gambar')
                        ->description('Slot yang pelanggan boleh tempah di portal.')
                        ->columns(3)
                        ->schema([
                            TimePicker::make('weekday_start')
                                ->label('Hari biasa: mula')
                                ->seconds(false)
                                ->format('H:i')
                                ->required(),
                            TimePicker::make('weekday_end')
                                ->label('Hari biasa: tamat')
                                ->seconds(false)
                                ->format('H:i')
                                ->required(),
                            TextInput::make('slot_minutes')
                                ->label('Tempoh satu slot')
                                ->numeric()
                                ->integer()
                                ->minValue(5)
                                ->maxValue(120)
                                ->suffix('minit')
                                ->required(),
                            TimePicker::make('weekend_start')
                                ->label('Sabtu & Ahad: mula')
                                ->seconds(false)
                                ->format('H:i')
                                ->required(),
                            TimePicker::make('weekend_end')
                                ->label('Sabtu & Ahad: tamat')
                                ->seconds(false)
                                ->format('H:i')
                                ->required(),
                            TextInput::make('booking_days_ahead')
                                ->label('Boleh tempah sehingga')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(90)
                                ->suffix('hari ke depan')
                                ->required(),
                        ]),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::setMany(array_map(fn ($value) => $value ?? '', $data));

        Notification::make()
            ->title('Tetapan disimpan')
            ->success()
            ->send();
    }
}
