<?php

declare(strict_types=1);

namespace App\Modules\Booking\Exceptions;

use RuntimeException;

final class SlotUnavailableException extends RuntimeException
{
    public static function alreadyBooked(): self
    {
        return new self('El horario seleccionado ya no está disponible.');
    }

    public static function lockTimeout(): self
    {
        return new self('El horario está siendo reservado en este momento. Inténtalo de nuevo.');
    }

    public static function noAvailableCommercial(): self
    {
        return new self('No hay ningún comercial disponible para el horario seleccionado.');
    }
}

