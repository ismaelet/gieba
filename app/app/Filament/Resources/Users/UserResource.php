<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserResource extends Resource
{
    /**
     * Property: The model the resource corresponds to
     */
    protected static ?string $model = User::class;

    /**
     * Property: The navigation icon
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    /**
     * Property: The label of a singular resource
     */
    protected static ?string $label = 'Utente';

    /**
     * Property: The label of a plural resource
     */
    protected static ?string $pluralLabel = 'Utenti';

    /**
     * Property: The navigation sort order
     */
    protected static ?int $navigationSort = 5;

    /**
     * Method: Configure the form schema for the resource
     */
    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    /**
     * Method: Configure the table schema for the resource
     */
    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    /**
     * Method: Get the relations for the resource
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Method: Get the pages for the resource
     */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
