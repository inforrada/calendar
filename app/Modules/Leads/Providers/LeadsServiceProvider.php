<?php

declare(strict_types=1);

namespace App\Modules\Leads\Providers;

use App\Core\Contracts\LeadValidationCheckerInterface;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Leads\Listeners\CreateLeadFromAppointmentListener;
use App\Modules\Leads\Models\Lead;
use App\Modules\Leads\Policies\LeadPolicy;
use App\Modules\Leads\Services\LeadValidationChecker;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class LeadsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LeadValidationCheckerInterface::class, LeadValidationChecker::class);
    }

    public function boot(): void
    {
        Gate::policy(Lead::class, LeadPolicy::class);
        Event::listen(AppointmentBooked::class, CreateLeadFromAppointmentListener::class);
    }
}
