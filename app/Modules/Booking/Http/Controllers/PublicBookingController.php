<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Actions\CancelBookingAction;
use App\Modules\Booking\Actions\CreateBookingAction;
use App\Modules\Booking\DTOs\CreateBookingData;
use App\Modules\Booking\Exceptions\SlotUnavailableException;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PublicBookingController extends Controller
{
    public function show(Request $request, BookingLink $bookingLink, AvailabilityService $availabilityService): View
    {
        abort_unless($bookingLink->is_active, 404);

        $timezone = $request->string('timezone', 'Europe/Madrid')->toString();
        $dateParam = $request->string('date')->toString();
        $selectedDate = $dateParam !== ''
            ? CarbonImmutable::parse($dateParam, $timezone)
            : CarbonImmutable::today($timezone);

        $slots = $availabilityService->getAvailableSlotsForDate(
            bookingLink: $bookingLink,
            date: $selectedDate,
            viewerTimezone: $timezone,
        );

        // If no explicit date was chosen and today has no slots left, auto-select the next available day
        if ($dateParam === '' && $slots === []) {
            $maxLookahead = min(14, $bookingLink->max_days_ahead);
            for ($offset = 1; $offset <= $maxLookahead; $offset++) {
                $candidateDate = CarbonImmutable::today($timezone)->addDays($offset);
                $candidateSlots = $availabilityService->getAvailableSlotsForDate(
                    bookingLink: $bookingLink,
                    date: $candidateDate,
                    viewerTimezone: $timezone,
                );
                if ($candidateSlots !== []) {
                    $selectedDate = $candidateDate;
                    $slots = $candidateSlots;
                    break;
                }
            }
        }

        return view('booking.public.show', [
            'bookingLink' => $bookingLink,
            'selectedDate' => $selectedDate->format('Y-m-d'),
            'timezone' => $timezone,
            'slots' => $slots,
            'utmParams' => $request->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']),
        ]);
    }

    public function store(Request $request, BookingLink $bookingLink, CreateBookingAction $action): RedirectResponse
    {
        abort_unless($bookingLink->is_active, 404);

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'invitee_name' => ['required', 'string', 'max:255'],
            'invitee_email' => ['required', 'email', 'max:255'],
            'invitee_phone' => ['nullable', 'string', 'max:40'],
            'invitee_company' => ['nullable', 'string', 'max:255'],
            'invitee_website' => ['nullable', 'string', 'max:255'],
            'invitee_timezone' => ['nullable', 'string', 'timezone:all'],
            'custom_answers' => ['nullable', 'array'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
            'utm_term' => ['nullable', 'string', 'max:100'],
            'utm_content' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $appointment = $action->execute(
                bookingLink: $bookingLink,
                data: new CreateBookingData(
                    startsAt: CarbonImmutable::parse((string) $validated['starts_at'])->utc(),
                    inviteeName: (string) $validated['invitee_name'],
                    inviteeEmail: (string) $validated['invitee_email'],
                    inviteePhone: $validated['invitee_phone'] ?? null,
                    inviteeCompany: $validated['invitee_company'] ?? null,
                    inviteeWebsite: $validated['invitee_website'] ?? null,
                    inviteeTimezone: (string) ($validated['invitee_timezone'] ?? 'Europe/Madrid'),
                    customAnswers: $validated['custom_answers'] ?? [],
                    utmParams: $request->only(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']),
                ),
            );
        } catch (SlotUnavailableException $exception) {
            return back()
                ->withInput()
                ->withErrors(['starts_at' => $exception->getMessage()]);
        }

        return redirect()->route('appointments.confirmation', $appointment);
    }

    public function confirmation(Appointment $appointment): View
    {
        return view('booking.public.confirmation', [
            'appointment' => $appointment->load(['bookingLink', 'assignedUser']),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, CancelBookingAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $action->execute($appointment, $validated['reason'] ?? null);

        return redirect()
            ->route('appointments.confirmation', $appointment)
            ->with('status', 'La cita ha sido cancelada.');
    }
}

