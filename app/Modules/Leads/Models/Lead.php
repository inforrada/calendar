<?php

declare(strict_types=1);

namespace App\Modules\Leads\Models;

use App\Core\DTOs\LeadValidatedData;
use App\Core\Enums\LeadStatusEnum;
use App\Core\Traits\HasPublicUlid;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ulid',
    'owner_user_id',
    'status',
    'source',
    'source_appointment_ulid',
    'contact_name',
    'email',
    'phone',
    'company_name',
    'website',
    'private_notes',
    'attribution_metadata',
    'normalized_email',
    'email_domain',
    'normalized_domain',
    'normalized_phone',
    'normalized_company_name',
    'validated_by',
    'validated_at',
    'rejection_reason',
])]
class Lead extends Model
{
    use HasPublicUlid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeadStatusEnum::class,
            'attribution_metadata' => 'array',
            'validated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isValidated(): bool
    {
        return $this->status === LeadStatusEnum::VALIDATED;
    }

    public function toValidatedEventData(): LeadValidatedData
    {
        return new LeadValidatedData(
            leadId: (int) $this->id,
            leadUlid: (string) $this->ulid,
            ownerUserId: (int) $this->owner_user_id,
            validatedByUserId: (int) $this->validated_by,
            contactName: (string) $this->contact_name,
            email: (string) $this->email,
            companyName: $this->company_name,
            validatedAt: CarbonImmutable::parse($this->validated_at ?? now())->utc(),
        );
    }
}

