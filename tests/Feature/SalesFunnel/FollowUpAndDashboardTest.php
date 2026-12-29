<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Leads\Actions\CreateManualLeadAction;
use App\Modules\Leads\Actions\ValidateLeadAction;
use App\Modules\SalesFunnel\Enums\ActivityTypeEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealActivity;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('logs performed activities and planned reminders with 200-char limit and channels (call, email, whatsapp, visit, other)', function (): void {
    $admin = User::factory()->create(['timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::ADMIN->value);
    $comercial = User::factory()->create(['timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::COMERCIAL->value);

    $lead = app(CreateManualLeadAction::class)->execute($comercial, [
        'contact_name' => 'Cliente WhatsApp',
        'email' => 'wa@cliente.es',
        'company_name' => 'Cliente WA SL',
    ]);
    app(ValidateLeadAction::class)->execute($admin, $lead);

    $deal = Deal::query()->where('lead_id', $lead->id)->firstOrFail();

    // 1. Performed activity (WhatsApp)
    $this->actingAs($comercial)
        ->post(route('funnel.deals.activities.store', $deal), [
            'is_planned' => '0',
            'type' => ActivityTypeEnum::WHATSAPP->value,
            'subject' => 'Enviado catálogo inicial por WhatsApp.',
        ])
        ->assertRedirect();

    // 2. Rejects > 200 chars
    $this->actingAs($comercial)
        ->post(route('funnel.deals.activities.store', $deal), [
            'is_planned' => '1',
            'type' => ActivityTypeEnum::VISIT->value,
            'due_at' => now()->addDay()->format('Y-m-d'),
            'subject' => str_repeat('a', 201),
        ])
        ->assertSessionHasErrors('subject');

    // 3. Valid planned reminder (Visit, <= 200 chars)
    $this->actingAs($comercial)
        ->post(route('funnel.deals.activities.store', $deal), [
            'is_planned' => '1',
            'type' => ActivityTypeEnum::VISIT->value,
            'due_at' => now()->addDays(2)->format('Y-m-d'),
            'subject' => 'Visita presencial para presentar propuesta técnica.',
        ])
        ->assertRedirect();

    $performed = DealActivity::query()->where('deal_id', $deal->id)->where('is_planned', false)->firstOrFail();
    $planned = DealActivity::query()->where('deal_id', $deal->id)->where('is_planned', true)->firstOrFail();

    expect($performed->type)->toBe(ActivityTypeEnum::WHATSAPP)
        ->and($performed->stage_id)->toBe($deal->stage_id)
        ->and($performed->completed_at)->not->toBeNull()
        ->and($planned->type)->toBe(ActivityTypeEnum::VISIT)
        ->and($planned->stage_id)->toBe($deal->stage_id)
        ->and($planned->completed_at)->toBeNull();
});

it('groups planned reminders into Today, Next 3 Days, and Future on the dashboard scoped by role', function (): void {
    $admin = User::factory()->create(['timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::ADMIN->value);
    $c1 = User::factory()->create(['name' => 'Comercial Uno', 'timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::COMERCIAL->value);
    $c2 = User::factory()->create(['name' => 'Comercial Dos', 'timezone' => 'Europe/Madrid'])->assignRole(RoleEnum::COMERCIAL->value);

    $lead1 = app(CreateManualLeadAction::class)->execute($c1, ['contact_name' => 'Lead 1', 'email' => 'l1@test.es']);
    $lead2 = app(CreateManualLeadAction::class)->execute($c2, ['contact_name' => 'Lead 2', 'email' => 'l2@test.es']);
    app(ValidateLeadAction::class)->execute($admin, $lead1);
    app(ValidateLeadAction::class)->execute($admin, $lead2);

    $deal1 = Deal::query()->where('lead_id', $lead1->id)->firstOrFail();
    $deal2 = Deal::query()->where('lead_id', $lead2->id)->firstOrFail();

    $today = CarbonImmutable::now('Europe/Madrid')->setTime(12, 0);

    $actionTodayC1 = DealActivity::query()->create([
        'deal_id' => $deal1->id,
        'stage_id' => $deal1->stage_id,
        'user_id' => $c1->id,
        'type' => ActivityTypeEnum::CALL,
        'is_planned' => true,
        'subject' => 'Acción HOY C1',
        'due_at' => $today,
    ]);

    DealActivity::query()->create([
        'deal_id' => $deal1->id,
        'stage_id' => $deal1->stage_id,
        'user_id' => $c1->id,
        'type' => ActivityTypeEnum::EMAIL,
        'is_planned' => true,
        'subject' => 'Acción 3 DIAS C1',
        'due_at' => $today->addDays(2),
    ]);

    DealActivity::query()->create([
        'deal_id' => $deal1->id,
        'stage_id' => $deal1->stage_id,
        'user_id' => $c1->id,
        'type' => ActivityTypeEnum::OTHER,
        'is_planned' => true,
        'subject' => 'Acción FUTURA C1',
        'due_at' => $today->addDays(6),
    ]);

    DealActivity::query()->create([
        'deal_id' => $deal2->id,
        'stage_id' => $deal2->stage_id,
        'user_id' => $c2->id,
        'type' => ActivityTypeEnum::WHATSAPP,
        'is_planned' => true,
        'subject' => 'Acción HOY C2',
        'due_at' => $today,
    ]);

    // Comercial 1 sees only their own actions grouped in the 3 sections
    $this->actingAs($c1)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Acción HOY C1')
        ->assertSee('Acción 3 DIAS C1')
        ->assertSee('Acción FUTURA C1')
        ->assertDontSee('Acción HOY C2')
        ->assertViewHas('todayActions', static fn ($col): bool => $col->count() === 1)
        ->assertViewHas('nextThreeDaysActions', static fn ($col): bool => $col->count() === 1)
        ->assertViewHas('futureActions', static fn ($col): bool => $col->count() === 1);

    // Admin sees ALL commercials' actions
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Acción HOY C1')
        ->assertSee('Acción HOY C2')
        ->assertViewHas('todayActions', static fn ($col): bool => $col->count() === 2);

    // Completing actionTodayC1 removes it from dashboard pending actions
    $this->actingAs($c1)
        ->post(route('funnel.activities.complete', $actionTodayC1))
        ->assertRedirect();

    $this->actingAs($c1)
        ->get(route('dashboard'))
        ->assertDontSee('Acción HOY C1')
        ->assertViewHas('todayActions', static fn ($col): bool => $col->count() === 0);
});

