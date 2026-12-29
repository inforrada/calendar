<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SalesFunnel\Actions\CreateDealAction;
use App\Modules\SalesFunnel\Actions\LogDealActivityAction;
use App\Modules\SalesFunnel\Actions\MoveDealStageAction;
use App\Modules\SalesFunnel\Enums\ActivityTypeEnum;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Models\DealActivity;
use App\Modules\SalesFunnel\Models\PipelineStage;
use App\Modules\SalesFunnel\Services\PipelineBootstrapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class FunnelController extends Controller
{
    public function index(Request $request, PipelineBootstrapService $pipelineBootstrap): View
    {
        Gate::authorize('viewAny', Deal::class);

        $user = $request->user();
        $pipeline = $pipelineBootstrap->getOrCreateDefaultPipeline();

        $deals = Deal::query()
            ->with([
                'owner:id,name',
                'stage',
                'activities' => static fn ($q) => $q->with('user:id,name')->latest()->limit(5),
            ])
            ->where('pipeline_id', $pipeline->id)
            ->when(
                ! $user->isAdmin() && ! $user->isManager(),
                static fn ($q) => $q->where('owner_user_id', $user->id),
            )
            ->latest()
            ->get()
            ->groupBy('stage_id');

        return view('funnel.index', [
            'pipeline' => $pipeline,
            'dealsByStage' => $deals,
            'channels' => ActivityTypeEnum::commercialChannels(),
        ]);
    }

    public function store(Request $request, CreateDealAction $action): RedirectResponse
    {
        Gate::authorize('create', Deal::class);

        $validated = $request->validate([
            'lead_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'expected_close_date' => ['nullable', 'date'],
        ]);

        $deal = $action->execute(
            actor: $request->user(),
            leadId: (int) $validated['lead_id'],
            title: $validated['title'] ?? null,
            amount: (float) ($validated['amount'] ?? 0),
            expectedCloseDate: $validated['expected_close_date'] ?? null,
        );

        return redirect()
            ->route('funnel.deals.show', $deal)
            ->with('status', 'Oportunidad creada en el funnel de ventas.');
    }

    public function show(Deal $deal): View
    {
        Gate::authorize('view', $deal);

        $deal->load([
            'pipeline.stages',
            'stage',
            'owner:id,name,email',
            'activities.user:id,name',
            'activities.stage:id,name',
            'auditLogs.user:id,name',
        ]);

        return view('funnel.show', [
            'deal' => $deal,
            'channels' => ActivityTypeEnum::commercialChannels(),
        ]);
    }

    public function update(Request $request, Deal $deal): RedirectResponse
    {
        Gate::authorize('update', $deal);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'expected_close_date' => ['nullable', 'date'],
        ]);

        $deal->update($validated);

        return back()->with('status', 'Oportunidad actualizada.');
    }

    public function moveStage(Request $request, Deal $deal, MoveDealStageAction $action): RedirectResponse
    {
        Gate::authorize('update', $deal);

        $validated = $request->validate([
            'stage_id' => ['required', 'integer', 'exists:pipeline_stages,id'],
        ]);

        $targetStage = PipelineStage::query()->findOrFail((int) $validated['stage_id']);

        $action->execute($request->user(), $deal, $targetStage);

        return back()->with('status', 'Etapa actualizada a '.$targetStage->name.'.');
    }

    public function logActivity(Request $request, Deal $deal, LogDealActivityAction $action): RedirectResponse
    {
        Gate::authorize('update', $deal);

        $isPlanned = $request->boolean('is_planned');

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_column(ActivityTypeEnum::cases(), 'value'))],
            'is_planned' => ['sometimes', 'boolean'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
            'due_at' => [$isPlanned ? 'required' : 'nullable', 'date'],
            'appointment_ulid' => ['nullable', 'string', 'max:26'],
        ]);

        $validated['is_planned'] = $isPlanned;

        $action->execute($request->user(), $deal, $validated);

        return back()->with('status', $isPlanned
            ? 'Recordatorio de siguiente acción planificada guardado.'
            : 'Actividad realizada registrada.');
    }

    public function completeActivity(DealActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity->deal);

        if ($activity->completed_at === null) {
            $activity->update([
                'completed_at' => now(),
            ]);
        }

        return back()->with('status', 'Acción marcada como completada.');
    }
}
