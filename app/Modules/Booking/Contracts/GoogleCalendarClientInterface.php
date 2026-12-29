<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use App\Models\User;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\GoogleAccount;
use Carbon\CarbonImmutable;

interface GoogleCalendarClientInterface
{
    public function getAuthorizationUrl(User $user): string;

    public function handleCallback(User $user, string $code): GoogleAccount;

    /**
     * @return list<TimeSlotDto>
     */
    public function getBusyIntervals(GoogleAccount $account, CarbonImmutable $start, CarbonImmutable $end): array;

    public function createEvent(GoogleAccount $account, Appointment $appointment): string;

    public function cancelEvent(GoogleAccount $account, string $googleEventId): void;

    public function registerWebhook(GoogleAccount $account, string $webhookUrl): void;
}

