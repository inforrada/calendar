<?php

declare(strict_types=1);

namespace App\Core\Enums;

enum LeadStatusEnum: string
{
    case PENDING_VALIDATION = 'pending_validation';
    case VALIDATED = 'validated';
    case REJECTED = 'rejected';
    case DUPLICATE = 'duplicate';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VALIDATION => 'Pendiente de Validación',
            self::VALIDATED => 'Validado',
            self::REJECTED => 'Rechazado',
            self::DUPLICATE => 'Duplicado',
        };
    }

    public function canEnterSalesFunnel(): bool
    {
        return $this === self::VALIDATED;
    }
}

