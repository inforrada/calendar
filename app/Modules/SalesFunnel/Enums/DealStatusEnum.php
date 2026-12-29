<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Enums;

enum DealStatusEnum: string
{
    case OPEN = 'open';
    case WON = 'won';
    case LOST = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Abierta',
            self::WON => 'Ganada',
            self::LOST => 'Perdida',
        };
    }
}

