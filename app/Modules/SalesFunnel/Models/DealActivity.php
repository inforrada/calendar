<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Models;

use App\Models\User;
use App\Modules\SalesFunnel\Enums\ActivityTypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'deal_id',
    'stage_id',
    'user_id',
    'type',
    'is_planned',
    'subject',
    'body',
    'due_at',
    'completed_at',
    'appointment_ulid',
])]
class DealActivity extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityTypeEnum::class,
            'is_planned' => 'boolean',
            'due_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<PipelineStage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    /**
     * @return BelongsTo<Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

