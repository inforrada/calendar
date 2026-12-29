<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Listeners;

use App\Modules\Leads\Events\LeadValidated;
use App\Modules\SalesFunnel\Enums\DealStatusEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealAuditLog;
use App\Modules\SalesFunnel\Services\PipelineBootstrapService;
use Illuminate\Support\Facades\DB;

final class CreateDealFromValidatedLeadListener
{
    public function __construct(
        private readonly PipelineBootstrapService $pipelineBootstrap,
    ) {}

    public function handle(LeadValidated $event): void
    {
        $lead = $event->lead;

        if (Deal::query()->where('lead_id', $lead->leadId)->exists()) {
            return;
        }

        $pipeline = $this->pipelineBootstrap->getOrCreateDefaultPipeline();
        $firstStage = $pipeline->stages->firstOrFail();

        DB::transaction(static function () use ($lead, $pipeline, $firstStage): void {
            $title = $lead->companyName
                ? $lead->companyName.' — '.$lead->contactName
                : 'Oportunidad '.$lead->contactName;

            $deal = Deal::query()->create([
                'pipeline_id' => $pipeline->id,
                'stage_id' => $firstStage->id,
                'lead_id' => $lead->leadId,
                'lead_ulid' => $lead->leadUlid,
                'owner_user_id' => $lead->ownerUserId,
                'title' => $title,
                'contact_name' => $lead->contactName,
                'contact_email' => $lead->email,
                'company_name' => $lead->companyName,
                'amount' => 0,
                'currency' => 'EUR',
                'status' => DealStatusEnum::OPEN,
            ]);

            DealAuditLog::query()->create([
                'deal_id' => $deal->id,
                'user_id' => $lead->validatedByUserId,
                'action' => 'created_from_validated_lead',
                'old_values' => null,
                'new_values' => [
                    'lead_ulid' => $lead->leadUlid,
                    'stage_name' => $firstStage->name,
                ],
                'created_at' => now(),
            ]);
        });
    }
}

