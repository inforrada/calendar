<?php

declare(strict_types=1);

namespace App\Modules\Leads\Services;

use App\Models\User;
use App\Modules\Leads\DTOs\LeadMatchDto;
use App\Modules\Leads\DTOs\LeadVerificationQueryDto;
use App\Modules\Leads\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LeadVerificationService
{
    private const COMPANY_SIMILARITY_THRESHOLD = 85.0;

    public function __construct(
        private readonly LeadDataNormalizer $normalizer,
    ) {}

    /**
     * @return list<LeadMatchDto>
     */
    public function verify(User $actor, LeadVerificationQueryDto $query): array
    {
        $normalizedEmail = $this->normalizer->normalizeEmail($query->email);
        $corporateEmailDomain = $query->matchCorporateEmailDomain
            ? $this->normalizer->extractCorporateEmailDomain($query->email)
            : null;
        $normalizedDomain = $this->normalizer->normalizeWebsiteDomain($query->website);
        $normalizedPhone = $this->normalizer->normalizePhone($query->phone);
        $normalizedCompany = $this->normalizer->normalizeCompanyName($query->companyName);

        if (
            $normalizedEmail === null
            && $corporateEmailDomain === null
            && $normalizedDomain === null
            && $normalizedPhone === null
            && $normalizedCompany === null
        ) {
            return [];
        }

        /** @var array<int, array{lead: Lead, reasons: list<string>}> $matchedMap */
        $matchedMap = [];

        // 1. Fast indexed B-Tree query for exact normalized matches
        $exactCandidates = Lead::query()
            ->with('owner:id,name')
            ->when($query->excludeLeadId !== null, static fn (Builder $q) => $q->where('id', '!=', $query->excludeLeadId))
            ->where(function (Builder $q) use ($normalizedEmail, $corporateEmailDomain, $normalizedDomain, $normalizedPhone, $normalizedCompany): void {
                if ($normalizedEmail !== null) {
                    $q->orWhere('normalized_email', $normalizedEmail);
                }
                if ($normalizedPhone !== null) {
                    $q->orWhere('normalized_phone', $normalizedPhone);
                }
                if ($normalizedDomain !== null) {
                    $q->orWhere('normalized_domain', $normalizedDomain)
                        ->orWhere('email_domain', $normalizedDomain);
                }
                if ($corporateEmailDomain !== null) {
                    $q->orWhere('email_domain', $corporateEmailDomain)
                        ->orWhere('normalized_domain', $corporateEmailDomain);
                }
                if ($normalizedCompany !== null) {
                    $q->orWhere('normalized_company_name', $normalizedCompany);
                }
            })
            ->get();

        foreach ($exactCandidates as $lead) {
            $reasons = [];

            if ($normalizedEmail !== null && $lead->normalized_email === $normalizedEmail) {
                $reasons[] = 'email';
            }
            if ($normalizedPhone !== null && $lead->normalized_phone === $normalizedPhone) {
                $reasons[] = 'phone';
            }
            if ($normalizedDomain !== null && ($lead->normalized_domain === $normalizedDomain || $lead->email_domain === $normalizedDomain)) {
                $reasons[] = 'website_domain';
            }
            if ($corporateEmailDomain !== null && ($lead->email_domain === $corporateEmailDomain || $lead->normalized_domain === $corporateEmailDomain)) {
                $reasons[] = 'corporate_email_domain';
            }
            if ($normalizedCompany !== null && $lead->normalized_company_name === $normalizedCompany) {
                $reasons[] = 'company_name';
            }

            if ($reasons !== []) {
                $matchedMap[(int) $lead->id] = [
                    'lead' => $lead,
                    'reasons' => array_values(array_unique($reasons)),
                ];
            }
        }

        // 2. Fuzzy company name similarity search (scoped by prefix token to keep it fast)
        if ($normalizedCompany !== null && mb_strlen($normalizedCompany) >= 4) {
            $prefix = mb_substr($normalizedCompany, 0, 3);

            /** @var Collection<int, Lead> $fuzzyCandidates */
            $fuzzyCandidates = Lead::query()
                ->with('owner:id,name')
                ->whereNotNull('normalized_company_name')
                ->where('normalized_company_name', 'like', $prefix.'%')
                ->when($query->excludeLeadId !== null, static fn (Builder $q) => $q->where('id', '!=', $query->excludeLeadId))
                ->limit(100)
                ->get();

            foreach ($fuzzyCandidates as $lead) {
                if (isset($matchedMap[(int) $lead->id])) {
                    continue;
                }

                $percent = 0.0;
                similar_text($normalizedCompany, (string) $lead->normalized_company_name, $percent);

                if ($percent >= self::COMPANY_SIMILARITY_THRESHOLD) {
                    $matchedMap[(int) $lead->id] = [
                        'lead' => $lead,
                        'reasons' => ['company_name_fuzzy'],
                    ];
                }
            }
        }

        $results = [];
        foreach ($matchedMap as $entry) {
            $results[] = LeadMatchDto::fromLeadForActor(
                lead: $entry['lead'],
                actor: $actor,
                matchedBy: $entry['reasons'],
            );
        }

        return $results;
    }
}

