<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    protected static ?string $title = 'Janji temu';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scheduled_at')->label('Masa')->dateTime()->sortable(),
                TextColumn::make('service.name')->label('Servis'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->defaultSort('scheduled_at', 'desc')
            ->recordUrl(fn (Appointment $record): string => AppointmentResource::getUrl('edit', ['record' => $record]));
    }
}
