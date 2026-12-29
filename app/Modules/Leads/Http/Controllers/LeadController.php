<?php

declare(strict_types=1);

namespace App\Modules\Leads\Http\Controllers;

use App\Core\Contracts\FunnelLeadLookupInterface;
use App\Http\Controllers\Controller;
use App\Modules\Leads\Actions\CreateManualLeadAction;
use App\Modules\Leads\Actions\VerifyLeadExistenceAction;
use App\Modules\Leads\DTOs\LeadVerificationQueryDto;
use App\Modules\Leads\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class LeadController extends Controller
{
    public function index(Request $request, FunnelLeadLookupInterface $funnelLookup): View
    {
        Gate::authorize('viewAny', Lead::class);

        $user = $request->user();

        $leads = Lead::query()
            ->with(['owner:id,name', 'validator:id,name'])
            ->when(
                ! $user->isAdmin() && ! $user->isManager(),
                static fn ($q) => $q->where('owner_user_id', $user->id),
            )
            ->latest()
            ->get();

        $dealUlidsByLeadId = $funnelLookup->getDealUlidsByLeadIds(
            $leads->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
        );

        return view('leads.index', [
            'leads' => $leads,
            'dealUlidsByLeadId' => $dealUlidsByLeadId,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Lead::class);

        return view('leads.create');
    }

    public function store(Request $request, CreateManualLeadAction $action): RedirectResponse
    {
        Gate::authorize('create', Lead::class);

        $validated = $request->validate([
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'private_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $action->execute($request->user(), $validated);

        return redirect()
            ->route('leads.index')
            ->with('status', 'Lead registrado y enviado a validación del administrador.');
    }

    public function verify(Request $request, VerifyLeadExistenceAction $action): View
    {
        Gate::authorize('create', Lead::class);

        $matches = [];
        $hasQuery = $request->anyFilled(['company_name', 'website', 'email', 'phone']);

        if ($hasQuery) {
            $matches = $action->execute(
                actor: $request->user(),
                query: new LeadVerificationQueryDto(
                    companyName: $request->string('company_name')->toString() ?: null,
                    website: $request->string('website')->toString() ?: null,
                    email: $request->string('email')->toString() ?: null,
                    phone: $request->string('phone')->toString() ?: null,
                ),
            );
        }

        return view('leads.verify', [
            'hasQuery' => $hasQuery,
            'matches' => $matches,
            'filters' => $request->only(['company_name', 'website', 'email', 'phone']),
        ]);
    }
}

