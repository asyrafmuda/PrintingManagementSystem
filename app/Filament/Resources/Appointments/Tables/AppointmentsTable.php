<?php

namespace App\Filament\Resources\Appointments\Tables;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\AppointmentActions;
use App\Models\Appointment;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppointmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('scheduled_at')
            ->columns([
                TextColumn::make('scheduled_at')
                    ->label('Masa')
                    ->dateTime()
                    ->description(fn (Appointment $record): string => $record->scheduled_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (Appointment $record): ?string => $record->phone)
                    ->searchable(['name', 'phone']),
                TextColumn::make('service.name')
                    ->label('Servis')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('order.code')
                    ->label('Order')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(AppointmentStatus::class),
            ])
            ->recordActions([
                AppointmentActions::createOrder(),
                ActionGroup::make([
                    AppointmentActions::whatsApp(),
                    AppointmentActions::setStatus(AppointmentStatus::Selesai),
                    AppointmentActions::setStatus(AppointmentStatus::TakDatang),
                    AppointmentActions::setStatus(AppointmentStatus::Batal),
                    AppointmentActions::viewOrder(),
                    EditAction::make(),
                ]),
            ]);
    }
}
