<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Actions;

use App\Core\Contracts\LeadValidationCheckerInterface;
use App\Models\User;
use App\Modules\SalesFunnel\Enums\DealStatusEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealAuditLog;
use App\Modules\SalesFunnel\Services\PipelineBootstrapService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class CreateDealAction
{
    public function __construct(
        private readonly LeadValidationCheckerInterface $leadValidationChecker,
        private readonly PipelineBootstrapService $pipelineBootstrap,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(
        User $actor,
        int $leadId,
        ?string $title = null,
        float $amount = 0.0,
        ?string $expectedCloseDate = null,
    ): Deal {
        $leadSnapshot = $this->leadValidationChecker->getValidatedLeadSnapshot($leadId);

        if ($leadSnapshot === null) {
            throw new AuthorizationException(
                'No se puede incorporar al funnel de ventas un lead que no haya sido validado por un administrador.',
            );
        }

        if (! $actor->isAdmin() && ! $actor->isManager() && (int) $actor->id !== $leadSnapshot->ownerUserId) {
            throw new AuthorizationException('No tienes permiso para crear una oportunidad para este lead.');
        }

        $existing = Deal::query()->where('lead_id', $leadId)->first();
        if ($existing !== null) {
            return $existing;
        }

        $pipeline = $this->pipelineBootstrap->getOrCreateDefaultPipeline();
        $firstStage = $pipeline->stages->firstOrFail();

        return DB::transaction(static function () use ($actor, $leadSnapshot, $pipeline, $firstStage, $title, $amount, $expectedCloseDate): Deal {
            $dealTitle = $title ?: ($leadSnapshot->companyName
                ? $leadSnapshot->companyName.' — '.$leadSnapshot->contactName
                : 'Oportunidad '.$leadSnapshot->contactName);

            $deal = Deal::query()->create([
                'pipeline_id' => $pipeline->id,
                'stage_id' => $firstStage->id,
                'lead_id' => $leadSnapshot->leadId,
                'lead_ulid' => $leadSnapshot->leadUlid,
                'owner_user_id' => $leadSnapshot->ownerUserId,
                'title' => $dealTitle,
                'contact_name' => $leadSnapshot->contactName,
                'contact_email' => $leadSnapshot->email,
                'company_name' => $leadSnapshot->companyName,
                'amount' => $amount,
                'currency' => 'EUR',
                'status' => DealStatusEnum::OPEN,
                'expected_close_date' => $expectedCloseDate,
            ]);

            DealAuditLog::query()->create([
                'deal_id' => $deal->id,
                'user_id' => $actor->id,
                'action' => 'created',
                'old_values' => null,
                'new_values' => [
                    'stage_id' => $firstStage->id,
                    'stage_name' => $firstStage->name,
                    'amount' => $amount,
                ],
                'created_at' => now(),
            ]);

            return $deal->load(['stage', 'pipeline', 'owner']);
        });
    }
}

