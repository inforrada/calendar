<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Providers;

use App\Core\Contracts\FunnelLeadLookupInterface;
use App\Modules\Leads\Events\LeadValidated;
use App\Modules\SalesFunnel\Listeners\CreateDealFromValidatedLeadListener;
use App\Modules\SalesFunnel\Models\Deal;
use App\Modules\SalesFunnel\Policies\DealPolicy;
use App\Modules\SalesFunnel\Services\FunnelLeadLookup;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class SalesFunnelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FunnelLeadLookupInterface::class, FunnelLeadLookup::class);
    }

    public function boot(): void
    {
        Gate::policy(Deal::class, DealPolicy::class);
        Event::listen(LeadValidated::class, CreateDealFromValidatedLeadListener::class);
    }
}
