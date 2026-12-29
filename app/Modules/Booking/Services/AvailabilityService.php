<?php

declare(strict_types=1);

namespace App\Modules\Booking\Services;

use App\Models\User;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\AvailabilityOverride;
use App\Modules\Booking\Models\AvailabilityRule;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Models\GoogleAccount;
use Carbon\CarbonImmutable;

final class AvailabilityService
{
    public function __construct(
        private readonly GoogleCalendarClientInterface $googleCalendar,
    ) {}

    /**
     * Returns deduplicated available slots for a BookingLink on a specific local date (YYYY-MM-DD).
     *
     * @return list<TimeSlotDto>
     */
    public function getAvailableSlotsForDate(
        BookingLink $bookingLink,
        CarbonImmutable $date,
        string $viewerTimezone = 'Europe/Madrid',
    ): array {
        $calendarOwners = $bookingLink->created_by !== null
            ? collect([$bookingLink->creator])->filter(static fn (?User $u): bool => $u !== null && $u->is_active)
            : $bookingLink->activeAssignedUsers()->get();

        if ($calendarOwners->isEmpty()) {
            return [];
        }

        $nowUtc = CarbonImmutable::now('UTC');
        $earliestAllowed = $nowUtc->addMinutes($bookingLink->min_notice_minutes);
        $latestAllowed = $nowUtc->addDays($bookingLink->max_days_ahead)->endOfDay();

        $dayStartUtc = $date->setTimezone($viewerTimezone)->startOfDay()->utc();
        $dayEndUtc = $date->setTimezone($viewerTimezone)->endOfDay()->utc();

        if ($dayStartUtc->gt($latestAllowed)) {
            return [];
        }

        /** @var array<string, TimeSlotDto> $uniqueSlots */
        $uniqueSlots = [];

        foreach ($calendarOwners as $user) {
            $userSlots = $this->getAvailableSlotsForUser(
                user: $user,
                bookingLink: $bookingLink,
                rangeStartUtc: $dayStartUtc,
                rangeEndUtc: $dayEndUtc,
                earliestAllowedUtc: $earliestAllowed,
                latestAllowedUtc: $latestAllowed,
            );

            foreach ($userSlots as $slot) {
                $key = $slot->startsAt->toIso8601String();
                if (! isset($uniqueSlots[$key])) {
                    $uniqueSlots[$key] = new TimeSlotDto(
                        startsAt: $slot->startsAt,
                        endsAt: $slot->endsAt,
                    );
                }
            }
        }

        ksort($uniqueSlots);

        return array_values($uniqueSlots);
    }

    public function isUserAvailableForSlot(
        User $user,
        BookingLink $bookingLink,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
    ): bool {
        $nowUtc = CarbonImmutable::now('UTC');
        $earliestAllowed = $nowUtc->addMinutes($bookingLink->min_notice_minutes);
        $latestAllowed = $nowUtc->addDays($bookingLink->max_days_ahead)->endOfDay();

        if ($startsAtUtc->lt($earliestAllowed) || $startsAtUtc->gt($latestAllowed)) {
            return false;
        }

        if (! $this->fallsWithinWorkingHours($user, $startsAtUtc, $endsAtUtc)) {
            return false;
        }

        $bufferedSlot = new TimeSlotDto(
            startsAt: $startsAtUtc->subMinutes($bookingLink->buffer_before_minutes),
            endsAt: $endsAtUtc->addMinutes($bookingLink->buffer_after_minutes),
            userId: (int) $user->id,
        );

        $busyIntervals = $this->getBusyIntervalsForUser(
            user: $user,
            rangeStartUtc: $bufferedSlot->startsAt->subHours(2),
            rangeEndUtc: $bufferedSlot->endsAt->addHours(2),
        );

        foreach ($busyIntervals as $busy) {
            if ($bufferedSlot->overlaps($busy)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<TimeSlotDto>
     */
    private function getAvailableSlotsForUser(
        User $user,
        BookingLink $bookingLink,
        CarbonImmutable $rangeStartUtc,
        CarbonImmutable $rangeEndUtc,
        CarbonImmutable $earliestAllowedUtc,
        CarbonImmutable $latestAllowedUtc,
    ): array {
        $userTimezone = $user->timezone ?: 'Europe/Madrid';
        $busyIntervals = $this->getBusyIntervalsForUser(
            user: $user,
            rangeStartUtc: $rangeStartUtc->subMinutes($bookingLink->buffer_before_minutes),
            rangeEndUtc: $rangeEndUtc->addMinutes($bookingLink->buffer_after_minutes),
        );

        $localCursor = $rangeStartUtc->setTimezone($userTimezone)->startOfDay();
        $localLimit = $rangeEndUtc->setTimezone($userTimezone)->endOfDay();

        $rulesByDay = AvailabilityRule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get()
            ->groupBy('day_of_week');

        $overridesByDate = AvailabilityOverride::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$localCursor->format('Y-m-d'), $localLimit->format('Y-m-d')])
            ->get()
            ->keyBy(static fn (AvailabilityOverride $override): string => $override->date->format('Y-m-d'));

        $slots = [];
        $stepMinutes = $bookingLink->duration_minutes;

        while ($localCursor->lte($localLimit)) {
            $dateKey = $localCursor->format('Y-m-d');
            /** @var AvailabilityOverride|null $override */
            $override = $overridesByDate->get($dateKey);

            $windows = $this->resolveDailyWindows($localCursor, $userTimezone, $rulesByDay->get($localCursor->dayOfWeekIso, collect()), $override);

            foreach ($windows as [$windowStart, $windowEnd]) {
                $slotStart = $windowStart;

                while ($slotStart->addMinutes($bookingLink->duration_minutes)->lte($windowEnd)) {
                    $slotEnd = $slotStart->addMinutes($bookingLink->duration_minutes);

                    if (
                        $slotStart->gte($rangeStartUtc)
                        && $slotStart->lte($rangeEndUtc)
                        && $slotStart->gte($earliestAllowedUtc)
                        && $slotStart->lte($latestAllowedUtc)
                    ) {
                        $bufferedCandidate = new TimeSlotDto(
                            startsAt: $slotStart->subMinutes($bookingLink->buffer_before_minutes),
                            endsAt: $slotEnd->addMinutes($bookingLink->buffer_after_minutes),
                            userId: (int) $user->id,
                        );

                        $hasConflict = false;
                        foreach ($busyIntervals as $busy) {
                            if ($bufferedCandidate->overlaps($busy)) {
                                $hasConflict = true;
                                break;
                            }
                        }

                        if (! $hasConflict) {
                            $slots[] = new TimeSlotDto(
                                startsAt: $slotStart,
                                endsAt: $slotEnd,
                                userId: (int) $user->id,
                            );
                        }
                    }

                    $slotStart = $slotStart->addMinutes($stepMinutes);
                }
            }

            $localCursor = $localCursor->addDay();
        }

        return $slots;
    }

    /**
     * Resolves UTC [start, end] windows for a single local day, prioritizing date-specific overrides over weekly rules.
     *
     * @param  \Illuminate\Support\Collection<int, AvailabilityRule>  $dayRules
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function resolveDailyWindows(
        CarbonImmutable $localDay,
        string $userTimezone,
        \Illuminate\Support\Collection $dayRules,
        ?AvailabilityOverride $override,
    ): array {
        $dateString = $localDay->format('Y-m-d');

        if ($override !== null) {
            if ($override->is_unavailable || $override->start_time === null || $override->end_time === null) {
                return [];
            }

            return [[
                CarbonImmutable::parse($dateString.' '.$override->start_time, $userTimezone)->utc(),
                CarbonImmutable::parse($dateString.' '.$override->end_time, $userTimezone)->utc(),
            ]];
        }

        $windows = [];
        foreach ($dayRules as $rule) {
            $windows[] = [
                CarbonImmutable::parse($dateString.' '.$rule->start_time, $userTimezone)->utc(),
                CarbonImmutable::parse($dateString.' '.$rule->end_time, $userTimezone)->utc(),
            ];
        }

        return $windows;
    }

    private function fallsWithinWorkingHours(User $user, CarbonImmutable $startsAtUtc, CarbonImmutable $endsAtUtc): bool
    {
        $userTimezone = $user->timezone ?: 'Europe/Madrid';
        $localStart = $startsAtUtc->setTimezone($userTimezone);
        $localEnd = $endsAtUtc->setTimezone($userTimezone);

        if ($localStart->format('Y-m-d') !== $localEnd->format('Y-m-d')) {
            return false;
        }

        $dateString = $localStart->format('Y-m-d');

        $override = AvailabilityOverride::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $dateString)
            ->first();

        if ($override !== null) {
            if ($override->is_unavailable || $override->start_time === null || $override->end_time === null) {
                return false;
            }

            $windowStart = CarbonImmutable::parse($dateString.' '.$override->start_time, $userTimezone);
            $windowEnd = CarbonImmutable::parse($dateString.' '.$override->end_time, $userTimezone);

            return $localStart->gte($windowStart) && $localEnd->lte($windowEnd);
        }

        $rules = AvailabilityRule::query()
            ->where('user_id', $user->id)
            ->where('day_of_week', $localStart->dayOfWeekIso)
            ->where('is_active', true)
            ->get();

        foreach ($rules as $rule) {
            $windowStart = CarbonImmutable::parse($dateString.' '.$rule->start_time, $userTimezone);
            $windowEnd = CarbonImmutable::parse($dateString.' '.$rule->end_time, $userTimezone);

            if ($localStart->gte($windowStart) && $localEnd->lte($windowEnd)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Combines local confirmed appointments + Google Calendar freeBusy intervals.
     *
     * @return list<TimeSlotDto>
     */
    private function getBusyIntervalsForUser(
        User $user,
        CarbonImmutable $rangeStartUtc,
        CarbonImmutable $rangeEndUtc,
    ): array {
        $busy = [];

        $localAppointments = Appointment::query()
            ->with('bookingLink:id,buffer_before_minutes,buffer_after_minutes')
            ->where(static function ($query) use ($user): void {
                $query->where('calendar_owner_id', $user->id)
                    ->orWhere(static function ($sub) use ($user): void {
                        $sub->whereNull('calendar_owner_id')
                            ->where('assigned_user_id', $user->id);
                    });
            })
            ->where('status', AppointmentStatusEnum::CONFIRMED->value)
            ->where('starts_at', '<', $rangeEndUtc)
            ->where('ends_at', '>', $rangeStartUtc)
            ->get();

        foreach ($localAppointments as $appointment) {
            $bufferBefore = (int) ($appointment->bookingLink?->buffer_before_minutes ?? 0);
            $bufferAfter = (int) ($appointment->bookingLink?->buffer_after_minutes ?? 0);

            $busy[] = new TimeSlotDto(
                startsAt: CarbonImmutable::parse($appointment->starts_at)->utc()->subMinutes($bufferBefore),
                endsAt: CarbonImmutable::parse($appointment->ends_at)->utc()->addMinutes($bufferAfter),
                userId: (int) $user->id,
            );
        }

        $googleAccount = GoogleAccount::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if ($googleAccount !== null) {
            $googleBusy = $this->googleCalendar->getBusyIntervals($googleAccount, $rangeStartUtc, $rangeEndUtc);
            foreach ($googleBusy as $slot) {
                $busy[] = $slot;
            }
        }

        return $busy;
    }
}
