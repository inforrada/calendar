<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('shows grouped navigation menus and restricts Admin and Validación items strictly to admin role', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $this->actingAs($comercial)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Calendario')
        ->assertSee('Clientes')
        ->assertSee('Verificador')
        ->assertSee('Configuración')
        ->assertSee('Perfil de usuario')
        ->assertDontSee(route('admin.dashboard'))
        ->assertDontSee(route('admin.leads.index'));

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('admin.dashboard'))
        ->assertSee(route('admin.leads.index'))
        ->assertSee('Perfil de usuario');
});

it('allows authenticated users to change their password from profile', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ])->assignRole(RoleEnum::COMERCIAL->value);

    // Wrong current password rejected
    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'WrongPassword!',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])
        ->assertSessionHasErrors('current_password');

    // Correct current password updates password
    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Hash::check('NewPassword456!', $user->refresh()->password))->toBeTrue();
});

it('allows admin to edit users and forbids comercial from accessing admin user edit', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create(['name' => 'Antiguo Nombre', 'is_active' => true])->assignRole(RoleEnum::COMERCIAL->value);

    // Comercial gets 403
    $this->actingAs($comercial)->get(route('admin.users.edit', $comercial))->assertForbidden();
    $this->actingAs($comercial)->put(route('admin.users.update', $comercial), ['name' => 'Hack'])->assertForbidden();

    // Admin edits comercial (name, role -> manager, inactive, new password)
    $this->actingAs($admin)
        ->put(route('admin.users.update', $comercial), [
            'name' => 'Nuevo Nombre',
            'email' => $comercial->email,
            'role' => RoleEnum::MANAGER->value,
            'timezone' => 'UTC',
            'is_active' => '0',
            'password' => 'AdminReset789!',
            'password_confirmation' => 'AdminReset789!',
        ])
        ->assertRedirect(route('admin.dashboard'));

    $comercial->refresh();

    expect($comercial->name)->toBe('Nuevo Nombre')
        ->and($comercial->isManager())->toBeTrue()
        ->and($comercial->is_active)->toBeFalse()
        ->and($comercial->timezone)->toBe('UTC')
        ->and(Hash::check('AdminReset789!', $comercial->password))->toBeTrue();
});

it('allows admin to create new users and forbids comercial from creating users', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $this->actingAs($comercial)->get(route('admin.users.create'))->assertForbidden();
    $this->actingAs($comercial)->post(route('admin.users.store'), [
        'name' => 'Intento',
        'email' => 'intento@calendar.local',
    ])->assertForbidden();

    $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Nuevo Comercial',
            'email' => 'nuevo.comercial@calendar.local',
            'role' => RoleEnum::COMERCIAL->value,
            'timezone' => 'Europe/Madrid',
            'is_active' => '1',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])
        ->assertRedirect(route('admin.dashboard'));

    $created = User::query()->where('email', 'nuevo.comercial@calendar.local')->firstOrFail();

    expect($created->name)->toBe('Nuevo Comercial')
        ->and($created->isComercial())->toBeTrue()
        ->and($created->is_active)->toBeTrue()
        ->and(Hash::check('SecretPass123!', $created->password))->toBeTrue();
});

it('allows admin to delete other users but prevents self-deletion and forbids comercial', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $target = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    // Comercial cannot delete
    $this->actingAs($comercial)->delete(route('admin.users.destroy', $target))->assertForbidden();

    // Admin cannot delete themselves
    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
    expect(User::query()->whereKey($admin->id)->exists())->toBeTrue();

    // Admin deletes target user
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $target))
        ->assertRedirect(route('admin.dashboard'));

    expect(User::query()->whereKey($target->id)->exists())->toBeFalse();
});

