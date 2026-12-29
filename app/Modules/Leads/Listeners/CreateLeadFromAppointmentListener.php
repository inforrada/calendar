<?php

declare(strict_types=1);

namespace App\Modules\Leads\Listeners;

use App\Core\Enums\LeadStatusEnum;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Leads\Models\Lead;
use App\Modules\Leads\Services\LeadDataNormalizer;

final class CreateLeadFromAppointmentListener
{
    public function __construct(
        private readonly LeadDataNormalizer $normalizer,
    ) {}

    public function handle(AppointmentBooked $event): void
    {
        $dto = $event->appointment;

        $normalizedEmail = (string) $this->normalizer->normalizeEmail($dto->inviteeEmail);
        $emailDomain = $this->normalizer->extractCorporateEmailDomain($dto->inviteeEmail);
        $normalizedDomain = $this->normalizer->normalizeWebsiteDomain($dto->inviteeWebsite);
        $normalizedPhone = $this->normalizer->normalizePhone($dto->inviteePhone);
        $normalizedCompany = $this->normalizer->normalizeCompanyName($dto->inviteeCompany);

        // Check if a lead with this normalized email or phone already exists
        $existing = Lead::query()
            ->where('normalized_email', $normalizedEmail)
            ->when($normalizedPhone !== null, static fn ($q) => $q->orWhere('normalized_phone', $normalizedPhone))
            ->first();

        if ($existing !== null && (int) $existing->owner_user_id === $dto->assignedUserId) {
            if ($existing->source_appointment_ulid === null) {
                $existing->update([
                    'source_appointment_ulid' => $dto->appointmentUlid,
                ]);
            }

            return;
        }

        $status = $existing !== null
            ? LeadStatusEnum::DUPLICATE
            : LeadStatusEnum::PENDING_VALIDATION;

        Lead::query()->create([
            'owner_user_id' => $dto->assignedUserId,
            'status' => $status,
            'source' => 'booking',
            'source_appointment_ulid' => $dto->appointmentUlid,
            'contact_name' => $dto->inviteeName,
            'email' => $dto->inviteeEmail,
            'phone' => $dto->inviteePhone,
            'company_name' => $dto->inviteeCompany,
            'website' => $dto->inviteeWebsite,
            'attribution_metadata' => $dto->attributionMetadata,
            'normalized_email' => $normalizedEmail,
            'email_domain' => $emailDomain,
            'normalized_domain' => $normalizedDomain,
            'normalized_phone' => $normalizedPhone,
            'normalized_company_name' => $normalizedCompany,
        ]);
    }
}

