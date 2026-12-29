<?php

declare(strict_types=1);

namespace App\Modules\Booking\DTOs;

use Carbon\CarbonImmutable;

final readonly class TimeSlotDto
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public ?int $userId = null,
    ) {}

    public function overlaps(self $other): bool
    {
        return $this->startsAt->lt($other->endsAt) && $this->endsAt->gt($other->startsAt);
    }

    /**
     * @return array{starts_at: string, ends_at: string, label: string}
     */
    public function toDisplayArray(string $timezone = 'Europe/Madrid'): array
    {
        $localStart = $this->startsAt->setTimezone($timezone);
        $localEnd = $this->endsAt->setTimezone($timezone);

        return [
            'starts_at' => $this->startsAt->toIso8601String(),
            'ends_at' => $this->endsAt->toIso8601String(),
            'label' => $localStart->format('H:i').' - '.$localEnd->format('H:i'),
        ];
    }
}

