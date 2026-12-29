<?php

declare(strict_types=1);

namespace App\Modules\Leads\Events;

use App\Core\DTOs\LeadValidatedData;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LeadValidated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly LeadValidatedData $lead,
    ) {}
}

