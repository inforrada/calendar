<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Enums;

enum ActivityTypeEnum: string
{
    case CALL = 'call';
    case EMAIL = 'email';
    case WHATSAPP = 'whatsapp';
    case VISIT = 'visit';
    case OTHER = 'other';
    case MEETING = 'meeting';
    case NOTE = 'note';
    case TASK = 'task';

    public function label(): string
    {
        return match ($this) {
            self::CALL => 'Llamada',
            self::EMAIL => 'Email',
            self::WHATSAPP => 'WhatsApp',
            self::VISIT => 'Visita',
            self::OTHER => 'Otros',
            self::MEETING => 'Reunión',
            self::NOTE => 'Nota',
            self::TASK => 'Tarea',
        };
    }

    /**
     * Primary commercial channels displayed in activity and reminder forms.
     *
     * @return list<self>
     */
    public static function commercialChannels(): array
    {
        return [
            self::CALL,
            self::EMAIL,
            self::WHATSAPP,
            self::VISIT,
            self::OTHER,
        ];
    }
}
