<?php

declare(strict_types=1);

use App\Core\Enums\AttributionStrategyEnum;
use App\Core\Enums\LeadStatusEnum;
use App\Core\Enums\RoleEnum;

it('exposes expected core role values', function (): void {
    expect(RoleEnum::values())->toBe(['admin', 'manager', 'comercial']);
});

it('only allows validated leads into the sales funnel', function (): void {
    expect(LeadStatusEnum::PENDING_VALIDATION->canEnterSalesFunnel())->toBeFalse()
        ->and(LeadStatusEnum::REJECTED->canEnterSalesFunnel())->toBeFalse()
        ->and(LeadStatusEnum::DUPLICATE->canEnterSalesFunnel())->toBeFalse()
        ->and(LeadStatusEnum::VALIDATED->canEnterSalesFunnel())->toBeTrue();
});

it('exposes attribution strategies defined in architecture', function (): void {
    expect(array_column(AttributionStrategyEnum::cases(), 'value'))
        ->toBe(['fixed', 'round_robin', 'weighted']);
});

