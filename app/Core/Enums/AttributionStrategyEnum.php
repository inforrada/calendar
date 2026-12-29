<?php

declare(strict_types=1);

namespace App\Core\Enums;

enum AttributionStrategyEnum: string
{
    case FIXED = 'fixed';
    case ROUND_ROBIN = 'round_robin';
    case WEIGHTED = 'weighted';

    public function label(): string
    {
        return match ($this) {
            self::FIXED => 'Asignación Fija',
            self::ROUND_ROBIN => 'Round Robin (Rotación)',
            self::WEIGHTED => 'Asignación Ponderada',
        };
    }
}

