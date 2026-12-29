<?php

declare(strict_types=1);

namespace App\Core\Contracts;

interface FunnelLeadLookupInterface
{
    /**
     * Returns map of [lead_id => deal_ulid] for leads already in the sales funnel.
     *
     * @param  list<int>  $leadIds
     * @return array<int, string>
     */
    public function getDealUlidsByLeadIds(array $leadIds): array;
}

