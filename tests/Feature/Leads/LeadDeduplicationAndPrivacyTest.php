<?php

declare(strict_types=1);

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Leads\Actions\CreateManualLeadAction;
use App\Modules\Leads\Actions\VerifyLeadExistenceAction;
use App\Modules\Leads\DTOs\LeadVerificationQueryDto;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('detects duplicates across phone formats, website variants, and fuzzy company names while hiding sensitive notes from other commercials', function (): void {
    $comercialA = User::factory()->create(['name' => 'Comercial Alpha'])->assignRole(RoleEnum::COMERCIAL->value);
    $comercialB = User::factory()->create(['name' => 'Comercial Beta'])->assignRole(RoleEnum::COMERCIAL->value);

    $createLead = app(CreateManualLeadAction::class);
    $lead = $createLead->execute($comercialA, [
        'contact_name' => 'Laura Méndez',
        'email' => 'laura@innovatech.es',
        'phone' => '+34 611 222 333',
        'company_name' => 'InnovaTech Iberia, S.L.',
        'website' => 'https://www.innovatech.es/inicio',
        'private_notes' => 'Presupuesto confidencial de 45.000€ con descuento del 15%.',
    ]);

    $verifier = app(VerifyLeadExistenceAction::class);

    // 1. Comercial B searches with a different phone format and website without www
    $matchesForB = $verifier->execute($comercialB, new LeadVerificationQueryDto(
        website: 'innovatech.es/contacto',
        phone: '611-22-23-33',
    ));

    expect($matchesForB)->toHaveCount(1)
        ->and($matchesForB[0]->leadUlid)->toBe($lead->ulid)
        ->and($matchesForB[0]->ownerName)->toBe('Comercial Alpha')
        ->and($matchesForB[0]->isOwnedByActor)->toBeFalse()
        ->and($matchesForB[0]->canViewFullDetails)->toBeFalse()
        ->and($matchesForB[0]->privateNotes)->toBeNull()
        ->and($matchesForB[0]->email)->toBeNull()
        ->and($matchesForB[0]->phone)->toBeNull()
        ->and($matchesForB[0]->matchedBy)->toContain('phone', 'website_domain');

    // 2. Comercial A (the owner) searches and sees full details including private_notes
    $matchesForA = $verifier->execute($comercialA, new LeadVerificationQueryDto(
        companyName: 'INNOVATECH IBERIA SLU',
    ));

    expect($matchesForA)->toHaveCount(1)
        ->and($matchesForA[0]->isOwnedByActor)->toBeTrue()
        ->and($matchesForA[0]->canViewFullDetails)->toBeTrue()
        ->and($matchesForA[0]->privateNotes)->toBe('Presupuesto confidencial de 45.000€ con descuento del 15%.')
        ->and($matchesForA[0]->email)->toBe('laura@innovatech.es');

    // 3. Fuzzy company name match (slight typo)
    $fuzzyMatches = $verifier->execute($comercialB, new LeadVerificationQueryDto(
        companyName: 'InnovaTec Iberia S.A.',
    ));

    expect($fuzzyMatches)->toHaveCount(1)
        ->and($fuzzyMatches[0]->matchedBy)->toContain('company_name_fuzzy');

    // 4. Corporate email domain match (another person at the same company)
    $domainMatches = $verifier->execute($comercialB, new LeadVerificationQueryDto(
        email: 'director@innovatech.es',
    ));

    expect($domainMatches)->toHaveCount(1)
        ->and($domainMatches[0]->matchedBy)->toContain('corporate_email_domain');
});

