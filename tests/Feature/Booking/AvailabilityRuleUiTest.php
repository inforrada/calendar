<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Models\AvailabilityRule;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('allows a user to view and save their weekly availability schedule', function (): void {
    $comercial = User::factory()->create(['timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::COMERCIAL->value);

    $this->actingAs($comercial)
        ->get(route('booking.availability.edit'))
        ->assertOk()
        ->assertSee('Horario de Disponibilidad');

    $this->actingAs($comercial)
        ->put(route('booking.availability.update'), [
            'timezone' => 'Europe/Madrid',
            'days' => [
                1 => ['enabled' => '1', 'start_time' => '09:00', 'end_time' => '14:00'],
                2 => ['enabled' => '1', 'start_time' => '10:00', 'end_time' => '18:00'],
                6 => ['enabled' => '0', 'start_time' => '09:00', 'end_time' => '13:00'],
            ],
        ])
        ->assertRedirect(route('booking.availability.edit'));

    $rules = AvailabilityRule::query()->where('user_id', $comercial->id)->orderBy('day_of_week')->get();

    expect($rules)->toHaveCount(2)
        ->and($rules[0]->day_of_week)->toBe(1)
        ->and($rules[0]->start_time)->toBe('09:00:00')
        ->and($rules[1]->day_of_week)->toBe(2)
        ->and($rules[1]->end_time)->toBe('18:00:00');
});

it('prevents a comercial from overwriting another user schedule while allowing admin to manage any commercial', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial1 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $comercial2 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    // Comercial 1 tries to pass target_user_id of Comercial 2 -> ignored, updates only own schedule
    $this->actingAs($comercial1)
        ->put(route('booking.availability.update'), [
            'target_user_id' => $comercial2->id,
            'days' => [
                1 => ['enabled' => '1', 'start_time' => '08:00', 'end_time' => '12:00'],
            ],
        ])
        ->assertRedirect();

    expect(AvailabilityRule::query()->where('user_id', $comercial2->id)->count())->toBe(0)
        ->and(AvailabilityRule::query()->where('user_id', $comercial1->id)->count())->toBe(1);

    // Admin can configure Comercial 2 schedule
    $this->actingAs($admin)
        ->put(route('booking.availability.update'), [
            'target_user_id' => $comercial2->id,
            'days' => [
                3 => ['enabled' => '1', 'start_time' => '09:30', 'end_time' => '17:30'],
            ],
        ])
        ->assertRedirect(route('booking.availability.edit', ['user_id' => $comercial2->id]));

    expect(AvailabilityRule::query()->where('user_id', $comercial2->id)->count())->toBe(1);
});

