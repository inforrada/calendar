<?php

declare(strict_types=1);

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Models\AvailabilityOverride;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use App\Modules\Booking\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('blocks a normally available weekday when marked unavailable via AvailabilityOverride', function (): void {
    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $monday = CarbonImmutable::now('UTC')->next(CarbonImmutable::MONDAY)->startOfDay();

    AvailabilityRule::query()->create([
        'user_id' => $comercial->id,
        'day_of_week' => $monday->dayOfWeekIso,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'is_active' => true,
    ]);

    AvailabilityOverride::query()->create([
        'user_id' => $comercial->id,
        'date' => $monday->format('Y-m-d'),
        'is_unavailable' => true,
        'reason' => 'Festivo local',
    ]);

    $link = BookingLink::query()->create([
        'slug' => 'override-block-test',
        'title' => 'Override Block Test',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($comercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    $service = app(AvailabilityService::class);

    expect($service->getAvailableSlotsForDate($link, $monday, 'UTC'))->toBeEmpty()
        ->and($service->isUserAvailableForSlot($comercial, $link, $monday->setTime(9, 0), $monday->setTime(9, 30)))->toBeFalse();
});

it('uses custom hours from AvailabilityOverride instead of weekly rules (even on weekends)', function (): void {
    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $saturday = CarbonImmutable::now('UTC')->next(CarbonImmutable::SATURDAY)->startOfDay();

    // No weekly rule on Saturday, but an exceptional custom window 10:00-11:00
    AvailabilityOverride::query()->create([
        'user_id' => $comercial->id,
        'date' => $saturday->format('Y-m-d'),
        'is_unavailable' => false,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
        'reason' => 'Jornada especial sábado',
    ]);

    $link = BookingLink::query()->create([
        'slug' => 'override-custom-test',
        'title' => 'Override Custom Test',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($comercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    $service = app(AvailabilityService::class);
    $slots = $service->getAvailableSlotsForDate($link, $saturday, 'UTC');

    $labels = array_map(static fn (TimeSlotDto $slot): string => $slot->startsAt->format('H:i'), $slots);

    expect($labels)->toBe(['10:00', '10:30'])
        ->and($service->isUserAvailableForSlot($comercial, $link, $saturday->setTime(10, 0), $saturday->setTime(10, 30)))->toBeTrue()
        ->and($service->isUserAvailableForSlot($comercial, $link, $saturday->setTime(9, 0), $saturday->setTime(9, 30)))->toBeFalse();
});

it('creates and deletes overrides via HTTP and enforces ownership', function (): void {
    $c1 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $c2 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $date = CarbonImmutable::now('UTC')->addDays(5)->format('Y-m-d');

    $this->actingAs($c1)
        ->post(route('booking.availability.overrides.store'), [
            'date' => $date,
            'mode' => 'custom',
            'start_time' => '10:00',
            'end_time' => '13:00',
            'reason' => 'Horario reducido',
        ])
        ->assertRedirect(route('booking.availability.edit'));

    $override = AvailabilityOverride::query()->where('user_id', $c1->id)->firstOrFail();

    // Another commercial cannot delete c1's override
    $this->actingAs($c2)
        ->delete(route('booking.availability.overrides.destroy', $override))
        ->assertForbidden();

    // Owner can delete
    $this->actingAs($c1)
        ->delete(route('booking.availability.overrides.destroy', $override))
        ->assertRedirect(route('booking.availability.edit'));

    expect(AvailabilityOverride::query()->count())->toBe(0);
});

it('validates missing Google OAuth env credentials gracefully and allows updating calendar_id', function (): void {
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    config()->set('google_calendar.client_id', '');
    config()->set('google_calendar.client_secret', '');

    $this->actingAs($comercial)
        ->get(route('booking.google.connect'))
        ->assertRedirect(route('booking.availability.edit'))
        ->assertSessionHasErrors('google');

    $account = GoogleAccount::query()->create([
        'user_id' => $comercial->id,
        'google_email' => 'comercial@gmail.com',
        'calendar_id' => 'primary',
        'access_token' => 'tok',
        'is_active' => true,
    ]);

    $this->actingAs($comercial)
        ->put(route('booking.google.calendar.update'), [
            'calendar_id' => 'ventas@group.calendar.google.com',
        ])
        ->assertRedirect(route('booking.availability.edit'));

    expect($account->refresh()->calendar_id)->toBe('ventas@group.calendar.google.com');
});

