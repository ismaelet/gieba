<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    /**
     * Property: The attributes that are mass assignable
     */
    protected $fillable = [
        'name',
        'price',
    ];

    /**
     * Relationship: The orders items for the product
     */
    public function order_items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function mergeFrom(int $sourceProductId): void
    {
        if ($sourceProductId === $this->id) {
            throw ValidationException::withMessages([
                'source_product_id' => 'Seleziona un prodotto diverso da quello corrente.',
            ]);
        }

        DB::transaction(function () use ($sourceProductId): void {
            $products = self::query()
                ->whereKey([$this->id, $sourceProductId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $products->findOrFail($this->id);
            $source = $products->findOrFail($sourceProductId);

            // Reassign references only: historical prices and individual lines stay intact.
            OrderItem::where('product_id', $source->id)->update(['product_id' => $this->id]);
            Supplier\OrderItem::where('product_id', $source->id)->update(['product_id' => $this->id]);

            $source->delete();
        });
    }

    /**
     * Get the ID code of the product
     */
    public function idCode()
    {
        return '#'.str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }
}
