<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\SalesFunnel\Models\DealActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $timezone = $user->timezone ?: 'Europe/Madrid';

        $todayStart = CarbonImmutable::now($timezone)->startOfDay();
        $todayEnd = $todayStart->endOfDay();
        $nextThreeDaysEnd = $todayStart->addDays(3)->endOfDay();

        $pendingActions = DealActivity::query()
            ->with(['deal.stage', 'deal.owner:id,name', 'user:id,name'])
            ->where('is_planned', true)
            ->whereNull('completed_at')
            ->whereNotNull('due_at')
            ->when(! $user->isAdmin(), static function ($query) use ($user): void {
                $query->where(static function ($sub) use ($user): void {
                    $sub->where('user_id', $user->id)
                        ->orWhereHas('deal', static fn ($d) => $d->where('owner_user_id', $user->id));
                });
            })
            ->orderBy('due_at')
            ->get();

        $todayActions = $pendingActions->filter(
            static fn (DealActivity $action): bool => $action->due_at->setTimezone($timezone)->lte($todayEnd),
        )->values();

        $nextThreeDaysActions = $pendingActions->filter(
            static fn (DealActivity $action): bool => $action->due_at->setTimezone($timezone)->gt($todayEnd)
                && $action->due_at->setTimezone($timezone)->lte($nextThreeDaysEnd),
        )->values();

        $futureActions = $pendingActions->filter(
            static fn (DealActivity $action): bool => $action->due_at->setTimezone($timezone)->gt($nextThreeDaysEnd),
        )->values();

        return view('dashboard', [
            'todayActions' => $todayActions,
            'nextThreeDaysActions' => $nextThreeDaysActions,
            'futureActions' => $futureActions,
            'todayStart' => $todayStart,
            'timezone' => $timezone,
            'isAdminView' => $user->isAdmin(),
        ]);
    }
}

