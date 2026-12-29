<?php

declare(strict_types=1);

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Actions\CreateBookingAction;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\DTOs\CreateBookingData;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
    Event::fake([AppointmentBooked::class]);
    Queue::fake();
});

it('rotates commercials equitably in ROUND_ROBIN and skips busy commercials', function (): void {
    $c1 = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $c2 = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $c3 = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);

    $slot1 = CarbonImmutable::now('UTC')->next(CarbonImmutable::THURSDAY)->setTime(10, 0);
    $slot2 = $slot1->addHour();
    $slot3 = $slot1->addHours(2);

    foreach ([$c1, $c2, $c3] as $user) {
        AvailabilityRule::query()->create([
            'user_id' => $user->id,
            'day_of_week' => $slot1->dayOfWeekIso,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
        ]);
    }

    // Mark c2 as busy in Google Calendar during slot2
    GoogleAccount::query()->create([
        'user_id' => $c2->id,
        'google_email' => 'c2@gmail.com',
        'calendar_id' => 'primary',
        'access_token' => 'token-c2',
        'is_active' => true,
    ]);

    $mockGoogle = Mockery::mock(GoogleCalendarClientInterface::class);
    $mockGoogle->shouldReceive('getBusyIntervals')
        ->andReturn([
            new TimeSlotDto(
                startsAt: $slot2,
                endsAt: $slot2->addMinutes(30),
                userId: $c2->id,
            ),
        ]);
    $this->app->instance(GoogleCalendarClientInterface::class, $mockGoogle);

    $link = BookingLink::query()->create([
        'slug' => 'demo-round-robin',
        'title' => 'Demo Round Robin',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::ROUND_ROBIN,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($c1->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);
    $link->assignedUsers()->attach($c2->id, ['weight' => 1, 'position' => 1, 'is_active' => true]);
    $link->assignedUsers()->attach($c3->id, ['weight' => 1, 'position' => 2, 'is_active' => true]);

    $action = app(CreateBookingAction::class);

    // 1st booking -> c1
    $a1 = $action->execute($link->refresh(), new CreateBookingData(
        startsAt: $slot1,
        inviteeName: 'Lead 1',
        inviteeEmail: 'lead1@example.com',
        inviteeTimezone: 'UTC',
    ));

    // 2nd booking -> c2 is busy at slot2, so it skips c2 and assigns c3!
    $a2 = $action->execute($link->refresh(), new CreateBookingData(
        startsAt: $slot2,
        inviteeName: 'Lead 2',
        inviteeEmail: 'lead2@example.com',
        inviteeTimezone: 'UTC',
    ));

    // 3rd booking -> wraps around to c1
    $a3 = $action->execute($link->refresh(), new CreateBookingData(
        startsAt: $slot3,
        inviteeName: 'Lead 3',
        inviteeEmail: 'lead3@example.com',
        inviteeTimezone: 'UTC',
    ));

    expect($a1->assigned_user_id)->toBe($c1->id)
        ->and($a2->assigned_user_id)->toBe($c3->id)
        ->and($a3->assigned_user_id)->toBe($c1->id)
        ->and($a2->attribution_metadata['strategy_applied'])->toBe('round_robin');
});

it('assigns proportionally to weights in WEIGHTED attribution strategy', function (): void {
    $senior = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $junior = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);

    $baseSlot = CarbonImmutable::now('UTC')->next(CarbonImmutable::FRIDAY)->setTime(9, 0);

    foreach ([$senior, $junior] as $user) {
        AvailabilityRule::query()->create([
            'user_id' => $user->id,
            'day_of_week' => $baseSlot->dayOfWeekIso,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
        ]);
    }

    $link = BookingLink::query()->create([
        'slug' => 'demo-weighted',
        'title' => 'Demo Weighted',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::WEIGHTED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($senior->id, ['weight' => 3, 'position' => 0, 'is_active' => true]);
    $link->assignedUsers()->attach($junior->id, ['weight' => 1, 'position' => 1, 'is_active' => true]);

    $action = app(CreateBookingAction::class);

    $assigned = [];
    for ($i = 0; $i < 4; $i++) {
        $appointment = $action->execute($link->refresh(), new CreateBookingData(
            startsAt: $baseSlot->addHours($i),
            inviteeName: "Lead {$i}",
            inviteeEmail: "lead{$i}@example.com",
            inviteeTimezone: 'UTC',
        ));
        $assigned[] = $appointment->assigned_user_id;
    }

    $counts = array_count_values($assigned);

    expect($counts[$senior->id] ?? 0)->toBe(3)
        ->and($counts[$junior->id] ?? 0)->toBe(1);
});
