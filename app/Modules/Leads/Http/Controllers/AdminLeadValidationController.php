<?php

declare(strict_types=1);

namespace App\Modules\Leads\Http\Controllers;

use App\Core\Contracts\FunnelLeadLookupInterface;
use App\Core\Enums\LeadStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Leads\Actions\ReassignLeadAction;
use App\Modules\Leads\Actions\RejectLeadAction;
use App\Modules\Leads\Actions\ValidateLeadAction;
use App\Modules\Leads\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AdminLeadValidationController extends Controller
{
    public function index(FunnelLeadLookupInterface $funnelLookup): View
    {
        $leads = Lead::query()
            ->with(['owner:id,name', 'validator:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending_validation' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $commercials = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $dealUlidsByLeadId = $funnelLookup->getDealUlidsByLeadIds(
            $leads->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
        );

        return view('admin.leads.index', [
            'leads' => $leads,
            'commercials' => $commercials,
            'dealUlidsByLeadId' => $dealUlidsByLeadId,
        ]);
    }

    public function validateLead(Request $request, Lead $lead, ValidateLeadAction $action): RedirectResponse
    {
        Gate::authorize('validate', $lead);

        $action->execute($request->user(), $lead);

        return back()->with('status', 'Lead validado correctamente.');
    }

    public function rejectLead(Request $request, Lead $lead, RejectLeadAction $action): RedirectResponse
    {
        Gate::authorize('validate', $lead);

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([LeadStatusEnum::REJECTED->value, LeadStatusEnum::DUPLICATE->value])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetStatus = LeadStatusEnum::from((string) ($validated['status'] ?? LeadStatusEnum::REJECTED->value));

        $action->execute($request->user(), $lead, $targetStatus, $validated['reason'] ?? null);

        return back()->with('status', 'Estado del lead actualizado.');
    }

    public function reassignLead(Request $request, Lead $lead, ReassignLeadAction $action): RedirectResponse
    {
        Gate::authorize('reassign', $lead);

        $validated = $request->validate([
            'owner_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $newOwner = User::query()->findOrFail((int) $validated['owner_user_id']);

        $action->execute($request->user(), $lead, $newOwner);

        return back()->with('status', 'Propietario del lead reasignado.');
    }
}

