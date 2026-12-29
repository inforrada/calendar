<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('allows active users to login and access dashboard', function (): void {
    $user = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    $this->get('/dashboard')->assertOk();
});

it('blocks inactive users from logging in', function (): void {
    $user = User::factory()->inactive()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('assigns comercial role by default on registration', function (): void {
    $this->post('/register', [
        'name' => 'Nuevo Comercial',
        'email' => 'nuevo@calendar.local',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect('/dashboard');

    $user = User::query()->where('email', 'nuevo@calendar.local')->firstOrFail();

    expect($user->isComercial())->toBeTrue()
        ->and($user->isAdmin())->toBeFalse();
});

it('restricts admin dashboard strictly to admin role', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $manager = User::factory()->create()->assignRole(RoleEnum::MANAGER->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $this->actingAs($comercial)->get('/admin')->assertForbidden();
    $this->actingAs($manager)->get('/admin')->assertForbidden();
    $this->actingAs($admin)->get('/admin')->assertOk();
});

