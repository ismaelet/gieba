<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('username')
                    ->label('Nome utente')
                    ->maxLength(50),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Ruolo')
                    ->options([
                        'user' => 'Utente',
                        'admin' => 'Admin (sola lettura)',
                        'superadmin' => 'Superadmin',
                    ])
                    ->default('user')
                    ->required()
                    ->in(['user', 'admin', 'superadmin'])
                    ->native(false),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->rule(Password::defaults())
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->hiddenOn('view')
                    ->helperText('In modifica, lascia vuoto per mantenere la password attuale.'),
            ]);
    }

    public static function withRole(array $data): array
    {
        $role = $data['role'];
        unset($data['role']);

        $data['admin'] = in_array($role, ['admin', 'superadmin'], true);
        $data['superadmin'] = $role === 'superadmin';

        return $data;
    }

    public static function fillRole(array $data): array
    {
        $data['role'] = ($data['admin'] ?? false)
            ? (($data['superadmin'] ?? false) ? 'superadmin' : 'admin')
            : 'user';

        return $data;
    }
}
