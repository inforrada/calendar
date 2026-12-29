<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Models\AvailabilityOverride;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\GoogleAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class AvailabilityRuleController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public function edit(Request $request): View
    {
        $actor = $request->user();
        $canManageOthers = $actor->isAdmin() || $actor->isManager();

        $targetUser = $actor;
        if ($canManageOthers && $request->filled('user_id')) {
            $targetUser = User::query()->findOrFail($request->integer('user_id'));
        }

        $existingRules = AvailabilityRule::query()
            ->where('user_id', $targetUser->id)
            ->get()
            ->keyBy('day_of_week');

        $overrides = AvailabilityOverride::query()
            ->where('user_id', $targetUser->id)
            ->orderBy('date')
            ->get();

        $googleAccount = GoogleAccount::query()
            ->where('user_id', $targetUser->id)
            ->where('is_active', true)
            ->first();

        $googleConfigured = (string) config('google_calendar.client_id') !== ''
            && (string) config('google_calendar.client_secret') !== '';

        return view('booking.availability.edit', [
            'days' => self::DAYS,
            'targetUser' => $targetUser,
            'isOwnSchedule' => (int) $targetUser->id === (int) $actor->id,
            'canManageOthers' => $canManageOthers,
            'users' => $canManageOthers
                ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
                : collect(),
            'existingRules' => $existingRules,
            'overrides' => $overrides,
            'googleAccount' => $googleAccount,
            'googleConfigured' => $googleConfigured,
            'googleRedirectUri' => (string) config('google_calendar.redirect_uri'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $canManageOthers = $actor->isAdmin() || $actor->isManager();

        $targetUserId = (int) $actor->id;
        if ($canManageOthers && $request->filled('target_user_id')) {
            $targetUserId = (int) User::query()->findOrFail($request->integer('target_user_id'))->id;
        }

        $validated = $request->validate([
            'timezone' => ['sometimes', 'string', 'timezone:all'],
            'days' => ['required', 'array'],
            'days.*.enabled' => ['sometimes', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
        ]);

        $rulesToSave = [];
        foreach (array_keys(self::DAYS) as $dayNumber) {
            $entry = $validated['days'][$dayNumber] ?? null;
            if (! is_array($entry) || empty($entry['enabled'])) {
                continue;
            }

            $start = (string) ($entry['start_time'] ?? '');
            $end = (string) ($entry['end_time'] ?? '');

            if ($start === '' || $end === '' || $end <= $start) {
                return back()
                    ->withInput()
                    ->withErrors(["days.{$dayNumber}.end_time" => 'La hora de fin debe ser posterior a la hora de inicio.']);
            }

            $rulesToSave[] = [
                'day_of_week' => $dayNumber,
                'start_time' => $start.':00',
                'end_time' => $end.':00',
                'is_active' => true,
            ];
        }

        DB::transaction(static function () use ($targetUserId, $validated, $rulesToSave): void {
            if (! empty($validated['timezone'])) {
                User::query()->where('id', $targetUserId)->update([
                    'timezone' => (string) $validated['timezone'],
                ]);
            }

            AvailabilityRule::query()->where('user_id', $targetUserId)->delete();

            foreach ($rulesToSave as $rule) {
                AvailabilityRule::query()->create([
                    'user_id' => $targetUserId,
                    'day_of_week' => $rule['day_of_week'],
                    'start_time' => $rule['start_time'],
                    'end_time' => $rule['end_time'],
                    'is_active' => true,
                ]);
            }
        });

        $params = $canManageOthers && $targetUserId !== (int) $actor->id
            ? ['user_id' => $targetUserId]
            : [];

        return redirect()
            ->route('booking.availability.edit', $params)
            ->with('status', 'Horario de disponibilidad guardado correctamente.');
    }

    public function storeOverride(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $canManageOthers = $actor->isAdmin() || $actor->isManager();

        $targetUserId = (int) $actor->id;
        if ($canManageOthers && $request->filled('target_user_id')) {
            $targetUserId = (int) User::query()->findOrFail($request->integer('target_user_id'))->id;
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01'],
            'mode' => ['required', 'in:unavailable,custom'],
            'start_time' => ['nullable', 'required_if:mode,custom', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:mode,custom', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $isUnavailable = $validated['mode'] === 'unavailable';

        AvailabilityOverride::query()->updateOrCreate(
            [
                'user_id' => $targetUserId,
                'date' => $validated['date'],
            ],
            [
                'is_unavailable' => $isUnavailable,
                'start_time' => $isUnavailable ? null : $validated['start_time'].':00',
                'end_time' => $isUnavailable ? null : $validated['end_time'].':00',
                'reason' => $validated['reason'] ?? null,
            ],
        );

        $params = $canManageOthers && $targetUserId !== (int) $actor->id
            ? ['user_id' => $targetUserId]
            : [];

        return redirect()
            ->route('booking.availability.edit', $params)
            ->with('status', 'Horario excepcional guardado correctamente.');
    }

    public function destroyOverride(Request $request, AvailabilityOverride $override): RedirectResponse
    {
        $actor = $request->user();
        $canManageOthers = $actor->isAdmin() || $actor->isManager();

        abort_unless($canManageOthers || (int) $override->user_id === (int) $actor->id, 403);

        $targetUserId = (int) $override->user_id;
        $override->delete();

        $params = $canManageOthers && $targetUserId !== (int) $actor->id
            ? ['user_id' => $targetUserId]
            : [];

        return redirect()
            ->route('booking.availability.edit', $params)
            ->with('status', 'Horario excepcional eliminado.');
    }
}
