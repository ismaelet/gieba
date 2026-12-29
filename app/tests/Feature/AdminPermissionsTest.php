<?php

namespace Tests\Feature;

use App\Filament\Resources\Actions\ActionResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\SupplierOrders\SupplierOrderResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    }

    public function test_roles_control_panel_access_and_resource_permissions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        foreach ([[false, false], [false, true], [true, false], [true, true]] as [$admin, $superadmin]) {
            $user = new User(['admin' => $admin, 'superadmin' => $superadmin]);
            $this->actingAs($user);
            $canWrite = $admin && $superadmin;

            $this->assertSame($admin, $user->canAccessPanel(Filament::getCurrentPanel()));
            $this->assertSame($admin, is_admin());
            $this->assertSame($canWrite, is_superadmin());
            $this->assertSame($canWrite, Gate::allows('manage-admin-records'));

            foreach ([ProductResource::class, CustomerResource::class, OrderResource::class, SupplierOrderResource::class, ActionResource::class] as $resource) {
                $record = new ($resource::getModel());
                $this->assertSame($admin, $resource::canViewAny());
                $this->assertSame($admin, $resource::canView($record));
                $this->assertSame($canWrite && $resource !== ActionResource::class, $resource::canCreate());
                $this->assertSame($canWrite, $resource::canEdit($record));
                $this->assertSame($canWrite, $resource::canDelete($record));
                $this->assertSame($canWrite, $resource::canDeleteAny());
            }
        }
    }

    public function test_read_only_admin_cannot_use_emergency_exit(): void
    {
        $this->actingAs(new User(['admin' => true, 'superadmin' => false]));
        $this->get(route('admin.emergency-exit'))->assertForbidden();
    }

    public function test_migration_promotes_only_existing_admins_and_defaults_new_users_to_read_only(): void
    {
        $this->useIsolatedDatabase();
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->boolean('admin')->default(false);
        });
        DB::table('users')->insert([['admin' => true], ['admin' => false]]);

        $migration = require database_path('migrations/2026_12_26_000000_add_superadmin_to_users_table.php');
        $migration->up();

        $this->assertEquals(1, DB::table('users')->where('admin', true)->value('superadmin'));
        $this->assertEquals(0, DB::table('users')->where('admin', false)->value('superadmin'));
        $id = DB::table('users')->insertGetId(['admin' => true]);
        $this->assertEquals(0, DB::table('users')->where('id', $id)->value('superadmin'));

        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'superadmin'));
        $this->assertSame(2, DB::table('users')->where('admin', true)->count());
    }

    public function test_read_only_record_form_is_disabled_and_create_and_edit_are_forbidden(): void
    {
        $this->useIsolatedDatabase();
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('price')->default(0);
        });
        DB::table('products')->insert(['id' => 1, 'name' => 'Test product', 'price' => 10]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['admin' => true, 'superadmin' => false]));

        Livewire::test(ViewProduct::class, ['record' => 1])
            ->assertSuccessful()
            ->assertFormFieldIsDisabled('name')
            ->assertFormFieldIsDisabled('price');

        $this->get(ProductResource::getUrl('create'))->assertForbidden();
        $this->get(ProductResource::getUrl('edit', ['record' => 1]))->assertForbidden();
    }

    public function test_custom_write_actions_and_billing_toggle_require_superadmin(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        foreach ([false, true] as $superadmin) {
            $this->actingAs(new User(['admin' => true, 'superadmin' => $superadmin]));

            foreach ([OrderResource::class, CustomerResource::class, SupplierOrderResource::class, ProductResource::class] as $resource) {
                $page = $resource::getPages()['index']->getPage();
                $table = $resource::table(Table::make(new $page));
                $this->assertSame($superadmin, $table->getAction('merge')->isAuthorized());

                if ($resource === OrderResource::class) {
                    $this->assertSame(! $superadmin, $table->getColumn('billed')->isDisabled());
                }
            }
        }
    }

    private function useIsolatedDatabase(): void
    {
        config(['database.default' => 'admin_permissions_test', 'database.connections.admin_permissions_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);
        DB::purge('admin_permissions_test');
    }
}
