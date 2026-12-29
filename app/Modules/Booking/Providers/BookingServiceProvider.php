<?php

declare(strict_types=1);

namespace App\Modules\Booking\Providers;

use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Policies\AppointmentPolicy;
use App\Modules\Booking\Policies\BookingLinkPolicy;
use App\Modules\Booking\Services\GoogleCalendarService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class BookingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GoogleCalendarClientInterface::class, GoogleCalendarService::class);
    }

    public function boot(): void
    {
        Gate::policy(BookingLink::class, BookingLinkPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
    }
}
