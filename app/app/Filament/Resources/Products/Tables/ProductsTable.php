<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->query(
                Product::query()->withSum('order_items', 'quantity')
            )
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('name')
                    ->label('Nome')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('price')
                    ->label('Prezzo di default')
                    ->sortable()
                    ->money('eur')
                    ->default(0),

                TextColumn::make('order_items_sum_quantity')
                    ->label('Unità vendute')
                    ->sortable()
                    ->numeric(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->visible(fn (): bool => ! is_superadmin()),
                    EditAction::make(),
                    Action::make('merge')
                        ->authorize('manage-admin-records')
                        ->label('Unisci a questo prodotto')
                        ->color('amber')
                        ->icon(Heroicon::ArrowsPointingIn)
                        ->modalHeading('Unisci prodotti')
                        ->modalSubmitActionLabel('Unisci prodotti')
                        ->schema(fn (Product $record): array => [
                            Select::make('source_product_id')
                                ->label('Unisci con prodotto')
                                ->aboveContent('Gli articoli degli ordini cliente e fornitore del prodotto selezionato verranno trasferiti a questo prodotto. Verranno mantenuti il nome e il prezzo di default di questo prodotto. I prezzi negli ordini esistenti non cambieranno. Il prodotto selezionato verrà eliminato.')
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => Product::query()
                                    ->whereKeyNot($record->id)
                                    ->where(function ($query) use ($search): void {
                                        $query->where('name', 'like', '%'.$search.'%')
                                            ->orWhere('id', $search);
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn (Product $product): array => [
                                        $product->id => $product->idCode().' — '.$product->name,
                                    ])
                                    ->all())
                                ->getOptionLabelUsing(function ($value): ?string {
                                    $product = Product::find($value);

                                    return $product ? $product->idCode().' — '.$product->name : null;
                                })
                                ->rules([
                                    Rule::exists('products', 'id')->whereNot('id', $record->id),
                                ])
                                ->required(),
                        ])
                        ->action(fn (Product $record, array $data) => $record->mergeFrom((int) $data['source_product_id'])),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
