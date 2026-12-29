<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ProductMergeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'database.default' => 'product_merge_test',
            'database.connections.product_merge_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('product_merge_test');

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->float('price');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->decimal('price_net');
            $table->decimal('price_gross');
            $table->decimal('vat');
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            foreach (['unit_price_net', 'unit_price_gross', 'total_price_net', 'total_price_gross', 'total_vat'] as $column) {
                $table->decimal($column);
            }
            $table->boolean('has_vat');
            $table->integer('status');
            $table->text('info')->nullable();
            $table->timestamps();
        });
        Schema::create('supplier_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('supplier_order_id');
            $table->integer('quantity');
            $table->integer('status');
            $table->text('info')->nullable();
            $table->timestamps();
        });

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['admin' => true, 'superadmin' => true]));
    }

    public function test_merge_action_preserves_historical_prices_and_moves_all_references(): void
    {
        $destination = Product::create(['name' => 'Keep', 'price' => 999]);
        $source = Product::create(['name' => 'Remove', 'price' => 123]);
        $unrelated = Product::create(['name' => 'Other', 'price' => 10]);
        DB::table('orders')->insert(['id' => 1, 'price_net' => 40, 'price_gross' => 48.8, 'vat' => 8.8]);
        foreach ([$source, $source, $destination, $unrelated] as $index => $product) {
            DB::table('order_items')->insert([
                'order_id' => 1, 'product_id' => $product->id, 'quantity' => 2,
                'unit_price_net' => 5 + $index, 'unit_price_gross' => 6.1 + $index,
                'total_price_net' => 10 + $index, 'total_price_gross' => 12.2 + $index,
                'total_vat' => 2.2, 'has_vat' => true, 'status' => $index, 'info' => 'Keep line '.$index,
            ]);
            DB::table('supplier_order_items')->insert([
                'product_id' => $product->id, 'supplier_order_id' => 1,
                'quantity' => 3, 'status' => $index, 'info' => 'Keep supplier line '.$index,
            ]);
        }
        $orders = DB::table('orders')->get()->toArray();
        $items = DB::table('order_items')->orderBy('id')->get()->toArray();
        $supplierItems = DB::table('supplier_order_items')->orderBy('id')->get()->toArray();

        Livewire::test(ListProducts::class)
            ->callTableAction('merge', $destination, ['source_product_id' => $source->id])
            ->assertHasNoTableActionErrors();

        $this->assertNull($source->fresh());
        $this->assertSame('Keep', $destination->fresh()->name);
        $this->assertEquals(999, $destination->fresh()->price);
        $this->assertEquals($orders, DB::table('orders')->get()->toArray());
        foreach ([$items, $supplierItems] as $rows) {
            foreach ($rows as $row) {
                if ($row->product_id === $source->id) {
                    $row->product_id = $destination->id;
                }
            }
        }
        // Eloquent may update timestamps, but every business field must remain unchanged.
        foreach (['order_items' => $items, 'supplier_order_items' => $supplierItems] as $table => $expected) {
            $actual = DB::table($table)->orderBy('id')->get()->toArray();
            foreach ($actual as $row) {
                $row->updated_at = null;
            }
            $this->assertEquals($expected, $actual);
        }
    }

    public function test_merge_action_rejects_itself_and_missing_products(): void
    {
        $product = Product::create(['name' => 'Keep', 'price' => 10]);
        foreach ([$product->id, 999] as $sourceId) {
            Livewire::test(ListProducts::class)
                ->callTableAction('merge', $product, ['source_product_id' => $sourceId])
                ->assertHasTableActionErrors(['source_product_id']);
        }
        $this->assertNotNull($product->fresh());
    }
}
