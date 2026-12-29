<?php

declare(strict_types=1);

namespace App\Modules\Booking\Services;

use App\Models\User;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\DTOs\TimeSlotDto;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\GoogleAccount;
use Carbon\CarbonImmutable;
use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Calendar\Channel;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventAttendee;
use Google\Service\Calendar\EventDateTime;
use Google\Service\Calendar\FreeBusyRequest;
use Google\Service\Calendar\FreeBusyRequestItem;
use Google\Service\Oauth2;
use Illuminate\Support\Str;
use RuntimeException;

final class GoogleCalendarService implements GoogleCalendarClientInterface
{
    public function getAuthorizationUrl(User $user): string
    {
        $client = $this->makeBaseClient();
        $client->setState((string) $user->ulid);

        return $client->createAuthUrl();
    }

    public function handleCallback(User $user, string $code): GoogleAccount
    {
        $client = $this->makeBaseClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new RuntimeException('Error en autenticación OAuth con Google: '.($token['error_description'] ?? $token['error']));
        }

        $client->setAccessToken($token);
        $oauth2 = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        $expiresIn = (int) ($token['expires_in'] ?? 3600);

        return GoogleAccount::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'google_email' => $userInfo->getEmail(),
                'calendar_id' => 'primary',
                'access_token' => (string) $token['access_token'],
                'refresh_token' => $token['refresh_token'] ?? GoogleAccount::query()->where('user_id', $user->id)->value('refresh_token'),
                'token_expires_at' => now()->addSeconds($expiresIn),
                'is_active' => true,
            ],
        );
    }

    /**
     * @return list<TimeSlotDto>
     */
    public function getBusyIntervals(GoogleAccount $account, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $calendar = $this->makeCalendarService($account);

        $request = new FreeBusyRequest;
        $request->setTimeMin($start->utc()->toRfc3339String());
        $request->setTimeMax($end->utc()->toRfc3339String());
        $request->setTimeZone('UTC');

        $item = new FreeBusyRequestItem;
        $item->setId($account->calendar_id);
        $request->setItems([$item]);

        $response = $calendar->freebusy->query($request);
        $calendars = $response->getCalendars();

        if (! isset($calendars[$account->calendar_id])) {
            return [];
        }

        $busySlots = [];
        foreach ($calendars[$account->calendar_id]->getBusy() as $period) {
            $busySlots[] = new TimeSlotDto(
                startsAt: CarbonImmutable::parse((string) $period->getStart())->utc(),
                endsAt: CarbonImmutable::parse((string) $period->getEnd())->utc(),
                userId: (int) $account->user_id,
            );
        }

        return $busySlots;
    }

    public function createEvent(GoogleAccount $account, Appointment $appointment): string
    {
        $calendar = $this->makeCalendarService($account);

        $event = new Event;
        $event->setSummary(sprintf('%s — %s', $appointment->bookingLink->title, $appointment->invitee_name));
        $event->setDescription(sprintf(
            "Reserva confirmada\nCliente: %s (%s)\nEmpresa: %s\nTeléfono: %s",
            $appointment->invitee_name,
            $appointment->invitee_email,
            $appointment->invitee_company ?? 'N/A',
            $appointment->invitee_phone ?? 'N/A',
        ));

        $start = new EventDateTime;
        $start->setDateTime($appointment->starts_at->utc()->toRfc3339String());
        $start->setTimeZone('UTC');
        $event->setStart($start);

        $end = new EventDateTime;
        $end->setDateTime($appointment->ends_at->utc()->toRfc3339String());
        $end->setTimeZone('UTC');
        $event->setEnd($end);

        $attendee = new EventAttendee;
        $attendee->setEmail($appointment->invitee_email);
        $attendee->setDisplayName($appointment->invitee_name);
        $event->setAttendees([$attendee]);

        $created = $calendar->events->insert($account->calendar_id, $event, ['sendUpdates' => 'all']);

        return (string) $created->getId();
    }

    public function cancelEvent(GoogleAccount $account, string $googleEventId): void
    {
        $calendar = $this->makeCalendarService($account);
        $calendar->events->delete($account->calendar_id, $googleEventId, ['sendUpdates' => 'all']);
    }

    public function registerWebhook(GoogleAccount $account, string $webhookUrl): void
    {
        $calendar = $this->makeCalendarService($account);

        $channel = new Channel;
        $channelId = (string) Str::uuid();
        $channel->setId($channelId);
        $channel->setType('web_hook');
        $channel->setAddress($webhookUrl);

        $watchResponse = $calendar->events->watch($account->calendar_id, $channel);

        $account->update([
            'webhook_channel_id' => $channelId,
            'webhook_resource_id' => $watchResponse->getResourceId(),
            'webhook_expires_at' => $watchResponse->getExpiration()
                ? CarbonImmutable::createFromTimestampMs((int) $watchResponse->getExpiration())
                : now()->addDays(7),
        ]);
    }

    private function makeBaseClient(): GoogleClient
    {
        $client = new GoogleClient;
        $client->setClientId((string) config('google_calendar.client_id'));
        $client->setClientSecret((string) config('google_calendar.client_secret'));
        $client->setRedirectUri((string) config('google_calendar.redirect_uri'));
        $client->setScopes((array) config('google_calendar.scopes'));
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    private function makeCalendarService(GoogleAccount $account): Calendar
    {
        $client = $this->makeBaseClient();
        $client->setAccessToken([
            'access_token' => $account->access_token,
            'refresh_token' => $account->refresh_token,
            'expires_in' => $account->token_expires_at ? max(0, now()->diffInSeconds($account->token_expires_at, false)) : 0,
        ]);

        if ($account->isTokenExpired() && ! empty($account->refresh_token)) {
            $refreshed = $client->fetchAccessTokenWithRefreshToken($account->refresh_token);
            if (! isset($refreshed['error']) && isset($refreshed['access_token'])) {
                $account->update([
                    'access_token' => (string) $refreshed['access_token'],
                    'token_expires_at' => now()->addSeconds((int) ($refreshed['expires_in'] ?? 3600)),
                ]);
            }
        }

        return new Calendar($client);
    }
}

