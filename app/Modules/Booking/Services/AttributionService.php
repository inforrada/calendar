<?php

declare(strict_types=1);

namespace App\Modules\Booking\Services;

use App\Core\Enums\AttributionStrategyEnum;
use App\Models\User;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use App\Modules\Booking\Exceptions\SlotUnavailableException;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\BookingLink;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class AttributionService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function resolveCommercialForSlot(
        BookingLink $bookingLink,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
    ): User {
        /** @var Collection<int, User> $candidates */
        $candidates = $bookingLink->activeAssignedUsers()->get();

        if ($candidates->isEmpty()) {
            throw SlotUnavailableException::noAvailableCommercial();
        }

        // If the booking link has a calendar owner (created_by), availability belongs to the calendar owner,
        // while the assigned commercial receives the lead attribution without needing their own calendar rules.
        $calendarOwner = $bookingLink->created_by !== null ? $bookingLink->creator : null;
        if ($calendarOwner !== null) {
            if (! $calendarOwner->is_active || ! $this->availabilityService->isUserAvailableForSlot($calendarOwner, $bookingLink, $startsAtUtc, $endsAtUtc)) {
                throw SlotUnavailableException::alreadyBooked();
            }
        }

        $checkCandidateAvailability = $calendarOwner === null;

        return match ($bookingLink->attribution_strategy) {
            AttributionStrategyEnum::FIXED => $this->resolveFixed($bookingLink, $candidates, $startsAtUtc, $endsAtUtc, $checkCandidateAvailability),
            AttributionStrategyEnum::ROUND_ROBIN => $this->resolveRoundRobin($bookingLink, $candidates, $startsAtUtc, $endsAtUtc, $checkCandidateAvailability),
            AttributionStrategyEnum::WEIGHTED => $this->resolveWeighted($bookingLink, $candidates, $startsAtUtc, $endsAtUtc, $checkCandidateAvailability),
        };
    }

    /**
     * @param  array<string, mixed>  $utmParams
     * @return array<string, mixed>
     */
    public function buildAttributionMetadata(
        BookingLink $bookingLink,
        User $assignedUser,
        array $utmParams = [],
        ?User $calendarOwner = null,
    ): array {
        return [
            'booking_link_slug' => $bookingLink->slug,
            'strategy_applied' => $bookingLink->attribution_strategy->value,
            'calendar_owner_id' => $calendarOwner?->id ?? $bookingLink->created_by ?? $assignedUser->id,
            'assigned_user_id' => $assignedUser->id,
            'assigned_user_ulid' => $assignedUser->ulid,
            'utm_source' => $utmParams['utm_source'] ?? null,
            'utm_medium' => $utmParams['utm_medium'] ?? null,
            'utm_campaign' => $utmParams['utm_campaign'] ?? null,
            'utm_term' => $utmParams['utm_term'] ?? null,
            'utm_content' => $utmParams['utm_content'] ?? null,
        ];
    }

    /**
     * @param  Collection<int, User>  $candidates
     */
    private function resolveFixed(
        BookingLink $bookingLink,
        Collection $candidates,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        bool $checkCandidateAvailability,
    ): User {
        $primary = $candidates->first();

        if ($primary === null) {
            throw SlotUnavailableException::noAvailableCommercial();
        }

        if ($checkCandidateAvailability && ! $this->availabilityService->isUserAvailableForSlot($primary, $bookingLink, $startsAtUtc, $endsAtUtc)) {
            throw SlotUnavailableException::noAvailableCommercial();
        }

        return $primary;
    }

    /**
     * @param  Collection<int, User>  $candidates
     */
    private function resolveRoundRobin(
        BookingLink $bookingLink,
        Collection $candidates,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        bool $checkCandidateAvailability,
    ): User {
        $ordered = $candidates->values();
        $lastId = $bookingLink->last_assigned_user_id;

        if ($lastId !== null) {
            $lastIndex = $ordered->search(static fn (User $u): bool => $u->id === $lastId);
            if ($lastIndex !== false) {
                $ordered = $ordered->slice($lastIndex + 1)->concat($ordered->slice(0, $lastIndex + 1))->values();
            }
        }

        foreach ($ordered as $candidate) {
            if (! $checkCandidateAvailability || $this->availabilityService->isUserAvailableForSlot($candidate, $bookingLink, $startsAtUtc, $endsAtUtc)) {
                return $candidate;
            }
        }

        throw SlotUnavailableException::noAvailableCommercial();
    }

    /**
     * @param  Collection<int, User>  $candidates
     */
    private function resolveWeighted(
        BookingLink $bookingLink,
        Collection $candidates,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        bool $checkCandidateAvailability,
    ): User {
        $available = $checkCandidateAvailability
            ? $candidates->filter(
                fn (User $candidate): bool => $this->availabilityService->isUserAvailableForSlot(
                    $candidate,
                    $bookingLink,
                    $startsAtUtc,
                    $endsAtUtc,
                ),
            )
            : $candidates;

        if ($available->isEmpty()) {
            throw SlotUnavailableException::noAvailableCommercial();
        }

        $recentCounts = Appointment::query()
            ->selectRaw('assigned_user_id, COUNT(*) as total')
            ->where('booking_link_id', $bookingLink->id)
            ->where('status', '!=', AppointmentStatusEnum::CANCELLED->value)
            ->where('created_at', '>=', now()->subDays(30))
            ->whereIn('assigned_user_id', $available->pluck('id'))
            ->groupBy('assigned_user_id')
            ->pluck('total', 'assigned_user_id');

        /** @var User|null $selected */
        $selected = $available->sortBy(static function (User $candidate) use ($recentCounts): float {
            $weight = max(1, (int) ($candidate->pivot->weight ?? 1));
            $count = (int) ($recentCounts[$candidate->id] ?? 0);

            return $count / $weight;
        })->first();

        if ($selected === null) {
            throw SlotUnavailableException::noAvailableCommercial();
        }

        return $selected;
    }
}
