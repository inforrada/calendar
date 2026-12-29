<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Actions;

use App\Models\User;
use App\Modules\SalesFunnel\Enums\DealStatusEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealAuditLog;
use App\Modules\SalesFunnel\Models\PipelineStage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MoveDealStageAction
{
    public function execute(User $actor, Deal $deal, PipelineStage $targetStage): Deal
    {
        if ((int) $targetStage->pipeline_id !== (int) $deal->pipeline_id) {
            throw new InvalidArgumentException('La etapa destino no pertenece al pipeline de la oportunidad.');
        }

        if ((int) $deal->stage_id === (int) $targetStage->id) {
            return $deal;
        }

        $previousStage = $deal->stage;

        return DB::transaction(static function () use ($actor, $deal, $previousStage, $targetStage): Deal {
            $newStatus = match (true) {
                $targetStage->is_won => DealStatusEnum::WON,
                $targetStage->is_lost => DealStatusEnum::LOST,
                default => DealStatusEnum::OPEN,
            };

            $deal->update([
                'stage_id' => $targetStage->id,
                'status' => $newStatus,
                'closed_at' => $newStatus === DealStatusEnum::OPEN ? null : now(),
            ]);

            DealAuditLog::query()->create([
                'deal_id' => $deal->id,
                'user_id' => $actor->id,
                'action' => 'stage_changed',
                'old_values' => [
                    'stage_id' => $previousStage?->id,
                    'stage_name' => $previousStage?->name,
                ],
                'new_values' => [
                    'stage_id' => $targetStage->id,
                    'stage_name' => $targetStage->name,
                    'status' => $newStatus->value,
                ],
                'created_at' => now(),
            ]);

            return $deal->refresh()->load('stage');
        });
    }
}

