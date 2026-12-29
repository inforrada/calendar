<?php

declare(strict_types=1);

namespace App\Modules\Booking\Enums;

enum AppointmentStatusEnum: string
{
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';
    case NO_SHOW = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::CONFIRMED => 'Confirmada',
            self::CANCELLED => 'Cancelada',
            self::COMPLETED => 'Completada',
            self::NO_SHOW => 'No presentado',
        };
    }

    public function blocksSlot(): bool
    {
        return $this === self::CONFIRMED;
    }
}

