<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Leads\Actions\CreateManualLeadAction;
use App\Modules\Leads\Actions\ValidateLeadAction;
use App\Modules\SalesFunnel\Actions\CreateDealAction;
use App\Modules\SalesFunnel\Enums\ActivityTypeEnum;
use App\Modules\SalesFunnel\Enums\DealStatusEnum;
use App\Modules\SalesFunnel\Models\Deal;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('forbids a commercial from entering an unvalidated lead into the sales funnel', function (): void {
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $pendingLead = app(CreateManualLeadAction::class)->execute($comercial, [
        'contact_name' => 'No Validado',
        'email' => 'pendiente@empresa.es',
        'company_name' => 'Pendiente SL',
    ]);

    expect(fn () => app(CreateDealAction::class)->execute($comercial, $pendingLead->id))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($comercial)
        ->post(route('funnel.deals.store'), [
            'lead_id' => $pendingLead->id,
            'amount' => 5000,
        ])
        ->assertForbidden();

    expect(Deal::query()->count())->toBe(0);
});

it('automatically activates a deal in the default pipeline when an admin validates a lead', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $lead = app(CreateManualLeadAction::class)->execute($comercial, [
        'contact_name' => 'Elena Torres',
        'email' => 'elena@corporacion.es',
        'company_name' => 'Corporación Torres S.L.',
    ]);

    app(ValidateLeadAction::class)->execute($admin, $lead);

    $deal = Deal::query()->where('lead_id', $lead->id)->with(['stage', 'auditLogs'])->first();

    expect($deal)->not->toBeNull()
        ->and($deal->owner_user_id)->toBe($comercial->id)
        ->and($deal->status)->toBe(DealStatusEnum::OPEN)
        ->and($deal->stage->slug)->toBe('contacto-inicial')
        ->and($deal->stage->win_probability)->toBe(10)
        ->and($deal->auditLogs)->toHaveCount(1);
});

it('tracks stage moves, commercial activities, audit logs, and enforces deal ownership', function (): void {
    $admin = User::factory()->create()->assignRole(RoleEnum::ADMIN->value);
    $owner = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);
    $otherComercial = User::factory()->create()->assignRole(RoleEnum::COMERCIAL->value);

    $lead = app(CreateManualLeadAction::class)->execute($owner, [
        'contact_name' => 'Javier Ruiz',
        'email' => 'javier@negocio.es',
        'company_name' => 'Negocio Digital S.A.',
    ]);

    app(ValidateLeadAction::class)->execute($admin, $lead);

    $deal = Deal::query()->where('lead_id', $lead->id)->with('pipeline.stages')->firstOrFail();
    $wonStage = $deal->pipeline->stages->firstWhere('slug', 'ganado');

    // Another commercial cannot view or modify this deal
    $this->actingAs($otherComercial)->get(route('funnel.deals.show', $deal))->assertForbidden();
    $this->actingAs($otherComercial)->post(route('funnel.deals.move', $deal), ['stage_id' => $wonStage->id])->assertForbidden();

    // Owner logs an activity
    $this->actingAs($owner)
        ->post(route('funnel.deals.activities.store', $deal), [
            'type' => ActivityTypeEnum::CALL->value,
            'subject' => 'Llamada de cierre',
            'body' => 'Cliente confirma presupuesto final.',
        ])
        ->assertRedirect();

    // Owner moves deal to Ganado
    $this->actingAs($owner)
        ->post(route('funnel.deals.move', $deal), [
            'stage_id' => $wonStage->id,
        ])
        ->assertRedirect();

    $deal->refresh();

    expect($deal->status)->toBe(DealStatusEnum::WON)
        ->and($deal->closed_at)->not->toBeNull()
        ->and($deal->activities()->count())->toBe(1)
        ->and($deal->auditLogs()->pluck('action')->all())
        ->toContain('created_from_validated_lead', 'activity_logged', 'stage_changed');
});

