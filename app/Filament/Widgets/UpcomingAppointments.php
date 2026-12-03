<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Appointments\AppointmentActions;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingAppointments extends TableWidget
{
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Janji temu 3 hari ni')
            ->query(fn () => Appointment::query()
                ->upcoming()
                ->where('scheduled_at', '<=', now()->addDays(3)->endOfDay())
                ->with('service'))
            ->columns([
                TextColumn::make('scheduled_at')->label('Masa')->dateTime(),
                TextColumn::make('name')->label('Nama')->description(fn (Appointment $record): ?string => $record->phone),
                TextColumn::make('service.name')->label('Servis')->placeholder('-'),
            ])
            ->recordActions([
                AppointmentActions::whatsApp()->iconButton(),
                AppointmentActions::createOrder()->iconButton(),
            ])
            ->recordUrl(fn (Appointment $record): string => AppointmentResource::getUrl('edit', ['record' => $record]))
            ->emptyStateHeading('Tiada janji temu')
            ->paginated(false);
    }
}
