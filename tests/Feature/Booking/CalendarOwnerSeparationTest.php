<?php

declare(strict_types=1);

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Actions\CreateBookingAction;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\DTOs\CreateBookingData;
use App\Modules\Booking\Jobs\SyncAppointmentToGoogleCalendarJob;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use App\Modules\Booking\Services\AvailabilityService;
use App\Modules\Leads\Models\Lead;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('uses the booking link creator calendar for availability and Google sync while assigning the lead to the configured commercial', function (): void {
    Queue::fake();

    $calendarOwner = User::factory()->create(['name' => 'Dueño Calendario', 'timezone' => 'UTC'])->assignRole(RoleEnum::ADMIN->value);
    $leadCommercial = User::factory()->create(['name' => 'Comercial Leads', 'timezone' => 'UTC'])->assignRole(RoleEnum::COMERCIAL->value);

    $monday = CarbonImmutable::now('UTC')->next(CarbonImmutable::MONDAY)->startOfDay();

    // ONLY the calendar owner has availability rules and a Google Account; the commercial has neither!
    AvailabilityRule::query()->create([
        'user_id' => $calendarOwner->id,
        'day_of_week' => $monday->dayOfWeekIso,
        'start_time' => '09:30:00',
        'end_time' => '11:00:00',
        'is_active' => true,
    ]);

    $ownerGoogleAccount = GoogleAccount::query()->create([
        'user_id' => $calendarOwner->id,
        'google_email' => 'agenda@inforrada.com',
        'calendar_id' => 'primary',
        'access_token' => 'owner-token',
        'is_active' => true,
    ]);

    $mockGoogle = Mockery::mock(GoogleCalendarClientInterface::class);
    $mockGoogle->shouldReceive('getBusyIntervals')->andReturn([]);
    $mockGoogle->shouldReceive('createEvent')
        ->once()
        ->withArgs(static fn (GoogleAccount $acc): bool => $acc->id === $ownerGoogleAccount->id)
        ->andReturn('gcal_owner_event_001');
    $this->app->instance(GoogleCalendarClientInterface::class, $mockGoogle);

    $link = BookingLink::query()->create([
        'slug' => 'diagnostico-separado',
        'title' => 'Diagnóstico',
        'duration_minutes' => 30,
        'min_notice_minutes' => 0,
        'max_days_ahead' => 30,
        'attribution_strategy' => AttributionStrategyEnum::FIXED,
        'is_active' => true,
        'created_by' => $calendarOwner->id,
    ]);
    $link->assignedUsers()->attach($leadCommercial->id, ['weight' => 1, 'position' => 0, 'is_active' => true]);

    // 1. Availability comes from calendar owner (09:30, 10:00, 10:30)
    $slots = app(AvailabilityService::class)->getAvailableSlotsForDate($link, $monday, 'UTC');
    expect($slots)->toHaveCount(3);

    // 2. Booking stores calendar_owner_id = calendarOwner AND assigned_user_id = leadCommercial
    $appointment = app(CreateBookingAction::class)->execute($link, new CreateBookingData(
        startsAt: $monday->setTime(9, 30),
        inviteeName: 'Cliente Interesado',
        inviteeEmail: 'cliente@prospecto.es',
        inviteeTimezone: 'UTC',
    ));

    expect($appointment->calendar_owner_id)->toBe($calendarOwner->id)
        ->and($appointment->assigned_user_id)->toBe($leadCommercial->id);

    // 3. Lead created by AppointmentBooked belongs to the commercial (NOT the calendar owner)
    $lead = Lead::query()->where('normalized_email', 'cliente@prospecto.es')->firstOrFail();
    expect($lead->owner_user_id)->toBe($leadCommercial->id);

    // 4. Google Calendar sync pushes to the calendar owner's GoogleAccount
    (new SyncAppointmentToGoogleCalendarJob($appointment->id))->handle($mockGoogle);
    expect($appointment->refresh()->google_event_id)->toBe('gcal_owner_event_001');
});

