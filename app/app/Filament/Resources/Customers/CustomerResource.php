<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Models\Customer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    /**
     * Property: The model the resource corresponds to
     */
    protected static ?string $model = Customer::class;

    /**
     * Property: The navigation icon
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    /**
     * Property: The label of a singular resource
     */
    protected static ?string $label = 'Cliente';

    /**
     * Property: The label of a plural resource
     */
    protected static ?string $pluralLabel = 'Clienti';

    /**
     * Property: The navigation sort order
     */
    protected static ?int $navigationSort = 4;

    /**
     * Method: Configure the form schema for the resource
     */
    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    /**
     * Method: Configure the table schema for the resource
     */
    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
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
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }
}
