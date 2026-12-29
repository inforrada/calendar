<?php

declare(strict_types=1);

use App\Core\DTOs\AppointmentBookedData;
use App\Core\Enums\LeadStatusEnum;
use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Leads\Actions\CreateManualLeadAction;
use App\Modules\Leads\Actions\ReassignLeadAction;
use App\Modules\Leads\Actions\ValidateLeadAction;
use App\Modules\Leads\Events\LeadValidated;
use App\Modules\Leads\Models\Lead;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('automatically captures a normalized lead in PENDING_VALIDATION when AppointmentBooked is dispatched', function (): void {
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    AppointmentBooked::dispatch(new AppointmentBookedData(
        appointmentId: 99,
        appointmentUlid: '01JTESTAPPOINTMENTULID0001',
        bookingLinkId: 1,
        bookingLinkSlug: 'demo-producto-a',
        assignedUserId: $comercial->id,
        startsAt: CarbonImmutable::now('UTC')->addDay(),
        endsAt: CarbonImmutable::now('UTC')->addDay()->addMinutes(30),
        inviteeName: 'Pedro López',
        inviteeEmail: 'Pedro@TechCorp.es',
        inviteePhone: '655 444 333',
        inviteeCompany: 'TechCorp España, S.L.',
        inviteeWebsite: 'https://www.techcorp.es/demo',
        inviteeTimezone: 'Europe/Madrid',
        attributionMetadata: ['utm_source' => 'google', 'strategy_applied' => 'round_robin'],
    ));

    $lead = Lead::query()->where('normalized_email', 'pedro@techcorp.es')->first();

    expect($lead)->not->toBeNull()
        ->and($lead->owner_user_id)->toBe($comercial->id)
        ->and($lead->status)->toBe(LeadStatusEnum::PENDING_VALIDATION)
        ->and($lead->source)->toBe('booking')
        ->and($lead->source_appointment_ulid)->toBe('01JTESTAPPOINTMENTULID0001')
        ->and($lead->normalized_phone)->toBe('+34655444333')
        ->and($lead->normalized_domain)->toBe('techcorp.es')
        ->and($lead->normalized_company_name)->toBe('techcorp espana')
        ->and($lead->attribution_metadata['utm_source'])->toBe('google');
});

it('restricts lead validation and reassignment strictly to admin role and dispatches LeadValidated', function (): void {
    Event::fake([LeadValidated::class]);

    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $manager = User::factory()->create()->assignRole(RoleEnum::MANAGER->value);
    $comercial1 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $comercial2 = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $lead = app(CreateManualLeadAction::class)->execute($comercial1, [
        'contact_name' => 'Marta Soler',
        'email' => 'marta@cliente.es',
        'company_name' => 'Cliente S.A.',
    ]);

    // Comercial and Manager cannot validate via HTTP or Action
    $this->actingAs($comercial1)->post(route('admin.leads.validate', $lead))->assertForbidden();
    $this->actingAs($manager)->post(route('admin.leads.validate', $lead))->assertForbidden();

    expect(fn () => app(ValidateLeadAction::class)->execute($comercial1, $lead))
        ->toThrow(AuthorizationException::class);

    // Admin validates lead via HTTP
    $this->actingAs($admin)->post(route('admin.leads.validate', $lead))->assertRedirect();

    $lead->refresh();
    expect($lead->status)->toBe(LeadStatusEnum::VALIDATED)
        ->and($lead->validated_by)->toBe($admin->id)
        ->and($lead->validated_at)->not->toBeNull();

    Event::assertDispatched(LeadValidated::class, static function (LeadValidated $event) use ($lead, $admin): bool {
        return $event->lead->leadId === $lead->id
            && $event->lead->validatedByUserId === $admin->id;
    });

    // Admin can reassign lead in case of dispute
    $reassigned = app(ReassignLeadAction::class)->execute($admin, $lead, $comercial2);
    expect($reassigned->owner_user_id)->toBe($comercial2->id);
});

