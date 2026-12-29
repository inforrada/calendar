<?php

declare(strict_types=1);

namespace App\Modules\Leads\DTOs;

use App\Core\Enums\LeadStatusEnum;
use App\Models\User;
use App\Modules\Leads\Models\Lead;

final readonly class LeadMatchDto
{
    /**
     * @param  list<string>  $matchedBy
     */
    public function __construct(
        public string $leadUlid,
        public LeadStatusEnum $status,
        public string $ownerName,
        public bool $isOwnedByActor,
        public bool $canViewFullDetails,
        public array $matchedBy,
        public ?string $companyName,
        public ?string $contactName = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $website = null,
        public ?string $privateNotes = null,
    ) {}

    /**
     * Enforces cross-commercial privacy: hides sensitive management details
     * (private_notes, contact email/phone) when the lead belongs to another commercial.
     *
     * @param  list<string>  $matchedBy
     */
    public static function fromLeadForActor(Lead $lead, User $actor, array $matchedBy): self
    {
        $isOwnedByActor = (int) $lead->owner_user_id === (int) $actor->id;
        $canViewFullDetails = $isOwnedByActor || $actor->isAdmin() || $actor->isManager();

        return new self(
            leadUlid: (string) $lead->ulid,
            status: $lead->status,
            ownerName: (string) ($lead->owner?->name ?? 'Sin asignar'),
            isOwnedByActor: $isOwnedByActor,
            canViewFullDetails: $canViewFullDetails,
            matchedBy: $matchedBy,
            companyName: $lead->company_name,
            contactName: $canViewFullDetails ? $lead->contact_name : null,
            email: $canViewFullDetails ? $lead->email : null,
            phone: $canViewFullDetails ? $lead->phone : null,
            website: $canViewFullDetails ? $lead->website : null,
            privateNotes: $canViewFullDetails ? $lead->private_notes : null,
        );
    }
}

