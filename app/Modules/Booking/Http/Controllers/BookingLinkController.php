<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http\Controllers;

use App\Core\Enums\AttributionStrategyEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Booking\Actions\SaveBookingLinkAction;
use App\Modules\Booking\Models\BookingLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class BookingLinkController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', BookingLink::class);

        $user = $request->user();

        $links = BookingLink::query()
            ->with(['creator:id,name', 'assignedUsers:id,name,email'])
            ->when(
                ! $user->isAdmin() && ! $user->isManager(),
                static fn ($query) => $query->whereHas('assignedUsers', static fn ($q) => $q->where('users.id', $user->id)),
            )
            ->latest()
            ->get();

        return view('booking.links.index', [
            'links' => $links,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BookingLink::class);

        return view('booking.links.form', [
            'bookingLink' => null,
            'commercials' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'strategies' => AttributionStrategyEnum::cases(),
        ]);
    }

    public function store(Request $request, SaveBookingLinkAction $action): RedirectResponse
    {
        Gate::authorize('create', BookingLink::class);

        $validated = $this->validateLink($request);

        $assignedUsers = $this->extractAssignedUsers($validated);

        $action->execute(
            actor: $request->user(),
            attributes: $validated,
            assignedUsers: $assignedUsers,
        );

        return redirect()
            ->route('booking-links.index')
            ->with('status', 'Enlace de reserva creado correctamente.');
    }

    public function edit(BookingLink $bookingLink): View
    {
        Gate::authorize('update', $bookingLink);

        return view('booking.links.form', [
            'bookingLink' => $bookingLink->load('assignedUsers'),
            'commercials' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'strategies' => AttributionStrategyEnum::cases(),
        ]);
    }

    public function update(Request $request, BookingLink $bookingLink, SaveBookingLinkAction $action): RedirectResponse
    {
        Gate::authorize('update', $bookingLink);

        $validated = $this->validateLink($request, $bookingLink);

        $assignedUsers = $this->extractAssignedUsers($validated);

        $action->execute(
            actor: $request->user(),
            attributes: $validated,
            assignedUsers: $assignedUsers,
            bookingLink: $bookingLink,
        );

        return redirect()
            ->route('booking-links.index')
            ->with('status', 'Enlace de reserva actualizado correctamente.');
    }

    public function destroy(BookingLink $bookingLink): RedirectResponse
    {
        Gate::authorize('delete', $bookingLink);

        $bookingLink->delete();

        return redirect()
            ->route('booking-links.index')
            ->with('status', 'Enlace de reserva eliminado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLink(Request $request, ?BookingLink $bookingLink = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:120',
                'alpha_dash',
                Rule::unique('booking_links', 'slug')->ignore($bookingLink?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'buffer_before_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'buffer_after_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'min_notice_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'max_days_ahead' => ['nullable', 'integer', 'min:1', 'max:365'],
            'attribution_strategy' => ['required', Rule::in(array_column(AttributionStrategyEnum::cases(), 'value'))],
            'custom_fields' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'assigned_users' => ['required', 'array', 'min:1'],
            'assigned_users.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'assigned_users.*.weight' => ['nullable', 'integer', 'min:1', 'max:100'],
            'assigned_users.*.position' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, array{user_id: int, weight: int, position: int, is_active: bool}>
     */
    private function extractAssignedUsers(array $validated): array
    {
        $result = [];
        foreach ($validated['assigned_users'] as $index => $entry) {
            $result[] = [
                'user_id' => (int) $entry['user_id'],
                'weight' => (int) ($entry['weight'] ?? 1),
                'position' => (int) ($entry['position'] ?? $index),
                'is_active' => true,
            ];
        }

        return $result;
    }
}

