<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

it('seeds roles and permissions idempotently', function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(RoleAndPermissionSeeder::class);

    expect(Role::query()->pluck('name')->all())
        ->toEqualCanonicalizing(RoleEnum::values());

    $adminRole = Role::findByName(RoleEnum::ADMIN->value, 'web');
    $comercialRole = Role::findByName(RoleEnum::COMERCIAL->value, 'web');

    expect($adminRole->hasPermissionTo('leads.validate'))->toBeTrue()
        ->and($comercialRole->hasPermissionTo('leads.validate'))->toBeFalse()
        ->and($comercialRole->hasPermissionTo('leads.verify'))->toBeTrue();
});

it('automatically assigns a valid public ulid to users', function (): void {
    $user = User::factory()->create(['ulid' => null]);

    expect(Str::isUlid($user->ulid))->toBeTrue()
        ->and($user->getRouteKeyName())->toBe('ulid');
});

it('enforces user policy according to roles', function (): void {
    $this->seed(RoleAndPermissionSeeder::class);

    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $manager = User::factory()->create()->assignRole(RoleEnum::MANAGER->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $otherComercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    expect($admin->can('create', User::class))->toBeTrue()
        ->and($manager->can('viewAny', User::class))->toBeTrue()
        ->and($manager->can('create', User::class))->toBeFalse()
        ->and($comercial->can('viewAny', User::class))->toBeFalse()
        ->and($comercial->can('view', $comercial))->toBeTrue()
        ->and($comercial->can('view', $otherComercial))->toBeFalse();
});

