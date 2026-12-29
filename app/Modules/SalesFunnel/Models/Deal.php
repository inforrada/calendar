<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Models;

use App\Core\Traits\HasPublicUlid;
use App\Models\User;
use App\Modules\SalesFunnel\Enums\DealStatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ulid',
    'pipeline_id',
    'stage_id',
    'lead_id',
    'lead_ulid',
    'owner_user_id',
    'title',
    'contact_name',
    'contact_email',
    'company_name',
    'amount',
    'currency',
    'status',
    'expected_close_date',
    'closed_at',
])]
class Deal extends Model
{
    use HasPublicUlid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lead_id' => 'integer',
            'amount' => 'decimal:2',
            'status' => DealStatusEnum::class,
            'expected_close_date' => 'immutable_date',
            'closed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Pipeline, $this>
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    /**
     * @return BelongsTo<PipelineStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return HasMany<DealActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(DealActivity::class)->latest();
    }

    /**
     * @return HasMany<DealAuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(DealAuditLog::class)->latest('created_at');
    }
}

