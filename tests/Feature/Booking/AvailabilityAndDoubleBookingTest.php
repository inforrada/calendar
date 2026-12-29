<?php

declare(strict_types=1);

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Actions\CancelBookingAction;
use App\Modules\Booking\Actions\CreateBookingAction;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\DTOs\CreateBookingData;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Booking\Exceptions\SlotUnavailableException;
use App\Modules\Booking\Jobs\SyncAppointmentToGoogleCalendarJob;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use App\Modules\Booking\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('excludes local appointments, buffers, and mocked Google Calendar busy slots from availability', function (): void {
    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);

    // Next Monday
    $targetDate = CarbonImmutable::now('UTC')->next(CarbonImmutable::MONDAY)->startOfDay();

    AvailabilityRule::query()->create([
        'user_id' => $comercial->id,
        'day_of_week' => $targetDate->dayOfWeekIso,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
        'is_active' => true,
    ]);

    $link = BookingLink::query()->create([
        'slug' => 'demo-producto-a',
        'title' => 'Demo Producto A',
        'duration_minutes' => 30,
        'buffer_before_minutes' => 0,
        'buffer_after_minutes' => 15,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($comercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    // Local appointment 09:30 - 10:00 (+15 min buffer_after => blocks 10:00-10:15, so 10:00 slot is unavailable)
    Appointment::query()->create([
        'booking_link_id' => $link->id,
        'assigned_user_id' => $comercial->id,
        'status' => AppointmentStatusEnum::CONFIRMED,
        'starts_at' => $targetDate->setTime(9, 30),
        'ends_at' => $targetDate->setTime(10, 0),
        'invitee_name' => 'Cliente Local',
        'invitee_email' => 'local@example.com',
        'invitee_timezone' => 'UTC',
    ]);

    GoogleAccount::query()->create([
        'user_id' => $comercial->id,
        'google_email' => 'comercial@gmail.com',
        'calendar_id' => 'primary',
        'access_token' => 'fake-access-token',
        'refresh_token' => 'fake-refresh-token',
        'is_active' => true,
    ]);

    // Mock Google Calendar freeBusy returning 11:00 - 11:30 busy
    $mockGoogle = Mockery::mock(GoogleCalendarClientInterface::class);
    $mockGoogle->shouldReceive('getBusyIntervals')
        ->once()
        ->andReturn([
            new TimeSlotDto(
                startsAt: $targetDate->setTime(11, 0),
                endsAt: $targetDate->setTime(11, 30),
                userId: $comercial->id,
            ),
        ]);
    $this->app->instance(GoogleCalendarClientInterface::class, $mockGoogle);

    $service = app(AvailabilityService::class);
    $slots = $service->getAvailableSlotsForDate($link, $targetDate, 'UTC');

    $labels = array_map(
        static fn (TimeSlotDto $slot): string => $slot->startsAt->format('H:i'),
        $slots,
    );

    // 09:00 is blocked because 09:00+30+15 buffer_after overlaps 09:30!
    // 09:30 is booked locally
    // 10:00 is blocked by 09:30's 15-min buffer_after
    // 10:30 is blocked by 10:30+30+15 buffer_after overlapping 11:00 Google busy? Wait: 10:30-11:00 + 15 = 11:15 overlaps 11:00!
    // 11:00 is busy in Google Calendar
    // 11:30 is free!
    expect($labels)->toBe(['11:30']);
});

it('prevents double booking on the same slot and dispatches AppointmentBooked and Google sync job', function (): void {
    Event::fake([AppointmentBooked::class]);
    Queue::fake();

    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $slotStart = CarbonImmutable::now('UTC')->next(CarbonImmutable::TUESDAY)->setTime(10, 0);

    AvailabilityRule::query()->create([
        'user_id' => $comercial->id,
        'day_of_week' => $slotStart->dayOfWeekIso,
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'is_active' => true,
    ]);

    $link = BookingLink::query()->create([
        'slug' => 'consultoria-vip',
        'title' => 'Consultoría VIP',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($comercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    $action = app(CreateBookingAction::class);

    $first = $action->execute($link, new CreateBookingData(
        startsAt: $slotStart,
        inviteeName: 'Ana García',
        inviteeEmail: 'ana@empresa.com',
        inviteePhone: '+34 600 111 222',
        inviteeCompany: 'Empresa SL',
        inviteeWebsite: 'https://www.empresa.com',
        inviteeTimezone: 'UTC',
        utmParams: ['utm_source' => 'linkedin', 'utm_campaign' => 'q4'],
    ));

    expect($first->status)->toBe(AppointmentStatusEnum::CONFIRMED)
        ->and($first->assigned_user_id)->toBe($comercial->id)
        ->and($first->attribution_metadata['utm_source'])->toBe('linkedin');

    Event::assertDispatched(AppointmentBooked::class, static function (AppointmentBooked $event) use ($first): bool {
        return $event->appointment->appointmentId === $first->id
            && $event->appointment->inviteeEmail === 'ana@empresa.com';
    });

    Queue::assertPushed(SyncAppointmentToGoogleCalendarJob::class, static function (SyncAppointmentToGoogleCalendarJob $job) use ($first): bool {
        return $job->appointmentId === $first->id;
    });

    // Second booking on the exact same slot must fail
    expect(fn () => $action->execute($link, new CreateBookingData(
        startsAt: $slotStart,
        inviteeName: 'Carlos Ruiz',
        inviteeEmail: 'carlos@otra.com',
        inviteeTimezone: 'UTC',
    )))->toThrow(SlotUnavailableException::class);

    expect(Appointment::query()->count())->toBe(1);
});

it('rejects concurrent booking attempt when atomic Cache::lock is already held', function (): void {
    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);
    $slotStart = CarbonImmutable::now('UTC')->next(CarbonImmutable::WEDNESDAY)->setTime(11, 0);

    AvailabilityRule::query()->create([
        'user_id' => $comercial->id,
        'day_of_week' => $slotStart->dayOfWeekIso,
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
        'is_active' => true,
    ]);

    $link = BookingLink::query()->create([
        'slug' => 'slot-lock-test',
        'title' => 'Lock Test',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);
    $link->assignedUsers()->attach($comercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    $lockKey = sprintf('booking:link:%d:slot:%d', $link->id, $slotStart->utc()->timestamp);
    $lock = Cache::lock($lockKey, 10);
    expect($lock->get())->toBeTrue();

    try {
        $action = app(CreateBookingAction::class);

        expect(fn () => $action->execute($link, new CreateBookingData(
            startsAt: $slotStart,
            inviteeName: 'Concurrente',
            inviteeEmail: 'concurrente@example.com',
            inviteeTimezone: 'UTC',
        )))->toThrow(SlotUnavailableException::class);
    } finally {
        $lock->release();
    }
});

it('cancels an appointment and removes the synced Google Calendar event', function (): void {
    $comercial = User::factory()->create(['timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);

    $link = BookingLink::query()->create([
        'slug' => 'cancel-test',
        'title' => 'Cancel Test',
        'duration_minutes' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
    ]);

    GoogleAccount::query()->create([
        'user_id' => $comercial->id,
        'google_email' => 'comercial@gmail.com',
        'calendar_id' => 'primary',
        'access_token' => 'token-abc',
        'is_active' => true,
    ]);

    $appointment = Appointment::query()->create([
        'booking_link_id' => $link->id,
        'assigned_user_id' => $comercial->id,
        'status' => AppointmentStatusEnum::CONFIRMED,
        'starts_at' => CarbonImmutable::now('UTC')->addDay(),
        'ends_at' => CarbonImmutable::now('UTC')->addDay()->addMinutes(30),
        'invitee_name' => 'Cliente',
        'invitee_email' => 'cliente@example.com',
        'invitee_timezone' => 'UTC',
        'google_event_id' => 'gcal_evt_12345',
    ]);

    $mockGoogle = Mockery::mock(GoogleCalendarClientInterface::class);
    $mockGoogle->shouldReceive('cancelEvent')
        ->once()
        ->withArgs(static fn (GoogleAccount $acc, string $eventId): bool => $eventId === 'gcal_evt_12345');
    $this->app->instance(GoogleCalendarClientInterface::class, $mockGoogle);

    $cancelled = app(CancelBookingAction::class)->execute($appointment, 'Cambio de planes');

    expect($cancelled->status)->toBe(AppointmentStatusEnum::CANCELLED)
        ->and($cancelled->cancellation_reason)->toBe('Cambio de planes')
        ->and($cancelled->cancelled_at)->not->toBeNull();
});

