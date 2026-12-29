<?php

declare(strict_types=1);

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Booking\Providers\BookingServiceProvider;
use App\Modules\Leads\Providers\LeadsServiceProvider;
use App\Modules\SalesFunnel\Providers\SalesFunnelServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    BookingServiceProvider::class,
    LeadsServiceProvider::class,
    SalesFunnelServiceProvider::class,
];
