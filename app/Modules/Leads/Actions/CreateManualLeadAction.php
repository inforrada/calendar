<?php

declare(strict_types=1);

namespace App\Modules\Leads\Actions;

use App\Core\Enums\LeadStatusEnum;
use App\Models\User;
use App\Modules\Leads\Models\Lead;
use App\Modules\Leads\Services\LeadDataNormalizer;

final class CreateManualLeadAction
{
    public function __construct(
        private readonly LeadDataNormalizer $normalizer,
    ) {}

    /**
     * @param  array{
     *     contact_name: string,
     *     email: string,
     *     phone?: ?string,
     *     company_name?: ?string,
     *     website?: ?string,
     *     private_notes?: ?string,
     * }  $data
     */
    public function execute(User $owner, array $data): Lead
    {
        $email = (string) $data['email'];
        $phone = $data['phone'] ?? null;
        $companyName = $data['company_name'] ?? null;
        $website = $data['website'] ?? null;

        return Lead::query()->create([
            'owner_user_id' => $owner->id,
            'status' => LeadStatusEnum::PENDING_VALIDATION,
            'source' => 'manual',
            'contact_name' => (string) $data['contact_name'],
            'email' => trim($email),
            'phone' => $phone,
            'company_name' => $companyName,
            'website' => $website,
            'private_notes' => $data['private_notes'] ?? null,
            'normalized_email' => (string) $this->normalizer->normalizeEmail($email),
            'email_domain' => $this->normalizer->extractCorporateEmailDomain($email),
            'normalized_domain' => $this->normalizer->normalizeWebsiteDomain($website),
            'normalized_phone' => $this->normalizer->normalizePhone($phone),
            'normalized_company_name' => $this->normalizer->normalizeCompanyName($companyName),
        ]);
    }
}

