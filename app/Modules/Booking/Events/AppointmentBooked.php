<?php

declare(strict_types=1);

namespace App\Modules\Booking\Events;

use App\Core\DTOs\AppointmentBookedData;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentBooked
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly AppointmentBookedData $appointment,
    ) {}
}

