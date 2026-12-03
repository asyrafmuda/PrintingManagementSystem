<?php

namespace App\Filament\Portal\Pages\Auth;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                TextInput::make('phone')
                    ->label('No. telefon (WhatsApp)')
                    ->tel()
                    ->placeholder('012-345 6789')
                    ->required()
                    ->maxLength(30),
                Select::make('type')
                    ->label('Saya')
                    ->options([
                        CustomerType::Cikgu->value => CustomerType::Cikgu->getLabel(),
                        CustomerType::IbuBapa->value => CustomerType::IbuBapa->getLabel(),
                        CustomerType::Pelajar->value => CustomerType::Pelajar->getLabel(),
                        CustomerType::Organisasi->value => CustomerType::Organisasi->getLabel(),
                        CustomerType::Umum->value => CustomerType::Umum->getLabel(),
                    ])
                    ->default(CustomerType::Umum->value)
                    ->required(),
                TextInput::make('school')
                    ->label('Sekolah / organisasi (pilihan)')
                    ->maxLength(255),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => UserRole::Customer,
            ]);

            $user->customer()->create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'type' => $data['type'] ?? CustomerType::Umum->value,
                'school' => $data['school'] ?? null,
            ]);

            return $user;
        });
    }
}
