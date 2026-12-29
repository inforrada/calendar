<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Services;

use App\Core\Contracts\FunnelLeadLookupInterface;
use App\Modules\SalesFunnel\Models\Deal;

final class FunnelLeadLookup implements FunnelLeadLookupInterface
{
    /**
     * @param  list<int>  $leadIds
     * @return array<int, string>
     */
    public function getDealUlidsByLeadIds(array $leadIds): array
    {
        if ($leadIds === []) {
            return [];
        }

        /** @var array<int, string> $map */
        $map = Deal::query()
            ->whereIn('lead_id', $leadIds)
            ->pluck('ulid', 'lead_id')
            ->all();

        return $map;
    }
}

