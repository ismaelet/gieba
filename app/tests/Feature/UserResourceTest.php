<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'database.default' => 'user_resource_test',
            'database.connections.user_resource_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('user_resource_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 50)->nullable();
            $table->string('email', 50)->unique();
            $table->string('password', 128);
            $table->boolean('admin')->default(false);
            $table->boolean('superadmin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['admin' => true, 'superadmin' => true]));
    }

    #[DataProvider('roles')]
    public function test_superadmin_can_create_users_with_roles_and_hashed_passwords(string $role, bool $admin, bool $superadmin): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'username' => 'Test user',
                'email' => 'new@example.com',
                'role' => $role,
                'password' => 'secure-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertSame('Test user', $user->username);
        $this->assertSame('Test user', $user->name);
        $this->assertSame($admin, $user->admin);
        $this->assertSame($superadmin, $user->superadmin);
        $this->assertTrue(Hash::check('secure-password', $user->password));
    }

    #[DataProvider('roles')]
    public function test_edit_loads_the_role_and_preserves_a_blank_password(string $role, bool $admin, bool $superadmin): void
    {
        $user = User::create(['username' => 'Existing', 'email' => 'existing@example.com', 'password' => 'original-password', 'admin' => $admin, 'superadmin' => $superadmin]);
        $hash = $user->password;

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertFormSet(['role' => $role, 'password' => null])
            ->fillForm(['username' => 'Updated', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Updated', $user->username);
        $this->assertSame('Updated', $user->name);
        $this->assertSame($hash, $user->password);
        $this->assertSame($admin, $user->admin);
        $this->assertSame($superadmin, $user->superadmin);
    }

    public function test_superadmin_can_change_roles_and_reset_passwords(): void
    {
        $user = User::create(['email' => 'existing@example.com', 'password' => 'original-password']);

        foreach (['superadmin' => [true, true], 'admin' => [true, false], 'user' => [false, false]] as $role => [$admin, $superadmin]) {
            Livewire::test(EditUser::class, ['record' => $user->id])
                ->fillForm(['role' => $role, 'password' => 'replacement-password'])
                ->call('save')
                ->assertHasNoFormErrors();

            $user->refresh();
            $this->assertSame($admin, $user->admin);
            $this->assertSame($superadmin, $user->superadmin);
            $this->assertTrue(Hash::check('replacement-password', $user->password));
        }
    }

    public function test_creation_validates_email_role_and_password(): void
    {
        User::create(['email' => 'existing@example.com', 'password' => 'original-password']);

        Livewire::test(CreateUser::class)
            ->fillForm(['email' => 'existing@example.com', 'role' => 'invalid', 'password' => ''])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique', 'role', 'password' => 'required']);

        Livewire::test(CreateUser::class)
            ->fillForm(['email' => 'invalid-email', 'role' => 'admin', 'password' => 'short'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'email', 'password']);

        $this->assertSame(1, User::count());
    }

    public function test_read_only_admin_can_view_roles_but_cannot_manage_users_or_see_passwords(): void
    {
        $users = collect();
        foreach (self::roles() as [$role, $admin, $superadmin]) {
            $users->push(User::create(['email' => $role.'@example.com', 'password' => 'secret-password', 'admin' => $admin, 'superadmin' => $superadmin]));
        }
        $this->actingAs(new User(['admin' => true, 'superadmin' => false]));

        $table = Livewire::test(ListUsers::class)->assertCanSeeTableRecords($users);
        foreach ($users as $user) {
            $table->assertTableColumnStateSet('admin', $user->admin, $user)
                ->assertTableColumnStateSet('superadmin', $user->superadmin, $user);
        }

        Livewire::test(ViewUser::class, ['record' => $users->last()->id])
            ->assertFormSet(['role' => 'superadmin'])
            ->assertFormFieldIsDisabled('role')
            ->assertFormFieldIsHidden('password')
            ->assertSet('data.password', null);

        $this->get(UserResource::getUrl('create'))->assertForbidden();
        $this->get(UserResource::getUrl('edit', ['record' => $users->last()->id]))->assertForbidden();
        $this->assertFalse(UserResource::canDelete($users->last()));
        $this->assertFalse(UserResource::canDeleteAny());
    }

    public function test_creation_without_a_username_uses_the_email_as_display_name(): void
    {
        Livewire::test(CreateUser::class)
            ->assertFormFieldDoesNotExist('name')
            ->fillForm([
                'email' => 'unnamed@example.com',
                'role' => 'admin',
                'password' => 'secure-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'unnamed@example.com')->sole();
        $this->assertNull($user->username);
        $this->assertSame($user->email, $user->name);
    }

    public function test_creation_rejects_values_longer_than_legacy_column_limits(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'username' => str_repeat('a', 51),
                'email' => str_repeat('a', 39).'@example.com',
                'role' => 'admin',
                'password' => 'secure-password',
            ])
            ->call('create')
            ->assertHasFormErrors(['username' => 'max', 'email' => 'max']);

        $this->assertSame(0, User::count());
    }

    public static function roles(): array
    {
        return [
            'user' => ['user', false, false],
            'admin' => ['admin', true, false],
            'superadmin' => ['superadmin', true, true],
        ];
    }
}
