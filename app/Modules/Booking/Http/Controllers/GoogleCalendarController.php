<?php

declare(strict_types=1);

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\Models\GoogleAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

final class GoogleCalendarController extends Controller
{
    public function __construct(
        private readonly GoogleCalendarClientInterface $googleCalendar,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (
            (string) config('google_calendar.client_id') === ''
            || (string) config('google_calendar.client_secret') === ''
        ) {
            return redirect()
                ->route('booking.availability.edit')
                ->withErrors([
                    'google' => 'Faltan las credenciales GOOGLE_CALENDAR_CLIENT_ID y GOOGLE_CALENDAR_CLIENT_SECRET en el archivo .env.',
                ]);
        }

        $url = $this->googleCalendar->getAuthorizationUrl($request->user());

        return redirect()->away($url);
    }

    public function callback(Request $request): RedirectResponse
    {
        $code = $request->string('code')->toString();

        if ($code === '') {
            return redirect()
                ->route('booking.availability.edit')
                ->withErrors(['google' => 'Autorización con Google Calendar cancelada o inválida.']);
        }

        $account = $this->googleCalendar->handleCallback($request->user(), $code);

        $webhookUrl = (string) config('google_calendar.webhook_url');
        if ($webhookUrl !== '' && str_starts_with($webhookUrl, 'https://')) {
            $this->googleCalendar->registerWebhook($account, $webhookUrl);
        }

        return redirect()
            ->route('booking.availability.edit')
            ->with('status', 'Google Calendar conectado correctamente ('.$account->google_email.').');
    }

    public function updateCalendar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'calendar_id' => ['required', 'string', 'max:255'],
        ]);

        GoogleAccount::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->update([
                'calendar_id' => trim((string) $validated['calendar_id']),
            ]);

        return redirect()
            ->route('booking.availability.edit')
            ->with('status', 'Calendario de Google actualizado.');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        GoogleAccount::query()
            ->where('user_id', $request->user()->id)
            ->update(['is_active' => false]);

        return redirect()
            ->route('booking.availability.edit')
            ->with('status', 'Google Calendar desconectado.');
    }

    public function webhook(Request $request): Response
    {
        $channelId = $request->header('X-Goog-Channel-ID');
        $resourceId = $request->header('X-Goog-Resource-ID');
        $resourceState = $request->header('X-Goog-Resource-State');

        if (! is_string($channelId) || $channelId === '') {
            return response('', 400);
        }

        $account = GoogleAccount::query()
            ->where('webhook_channel_id', $channelId)
            ->where('is_active', true)
            ->first();

        if ($account === null) {
            return response('', 404);
        }

        Log::info('Google Calendar webhook received', [
            'user_id' => $account->user_id,
            'channel_id' => $channelId,
            'resource_id' => $resourceId,
            'resource_state' => $resourceState,
        ]);

        return response('', 204);
    }
}
