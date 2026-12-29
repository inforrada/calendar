<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Actions;

use App\Models\User;
use App\Modules\SalesFunnel\Enums\ActivityTypeEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealActivity;
use App\Modules\SalesFunnel\Models\DealAuditLog;
use Illuminate\Support\Facades\DB;

final class LogDealActivityAction
{
    /**
     * @param  array{
     *     type: string,
     *     subject: string,
     *     body?: ?string,
     *     due_at?: ?string,
     *     is_planned?: bool,
     *     appointment_ulid?: ?string,
     * }  $data
     */
    public function execute(User $actor, Deal $deal, array $data): DealActivity
    {
        $type = ActivityTypeEnum::from((string) $data['type']);
        $isPlanned = (bool) ($data['is_planned'] ?? false);

        return DB::transaction(static function () use ($actor, $deal, $type, $isPlanned, $data): DealActivity {
            $activity = DealActivity::query()->create([
                'deal_id' => $deal->id,
                'stage_id' => $deal->stage_id,
                'user_id' => $actor->id,
                'type' => $type,
                'is_planned' => $isPlanned,
                'subject' => mb_substr(trim((string) $data['subject']), 0, 200),
                'body' => $data['body'] ?? null,
                'due_at' => $data['due_at'] ?? null,
                'completed_at' => $isPlanned ? null : now(),
                'appointment_ulid' => $data['appointment_ulid'] ?? null,
            ]);

            DealAuditLog::query()->create([
                'deal_id' => $deal->id,
                'user_id' => $actor->id,
                'action' => $isPlanned ? 'reminder_scheduled' : 'activity_logged',
                'old_values' => null,
                'new_values' => [
                    'activity_id' => $activity->id,
                    'stage_id' => $deal->stage_id,
                    'type' => $type->value,
                    'is_planned' => $isPlanned,
                    'subject' => $activity->subject,
                    'due_at' => $activity->due_at?->toIso8601String(),
                ],
                'created_at' => now(),
            ]);

            return $activity;
        });
    }
}
