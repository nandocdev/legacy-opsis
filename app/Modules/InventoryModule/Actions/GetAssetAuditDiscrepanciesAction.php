<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetAssetAuditDiscrepanciesAction
{
    /** @param array<string, mixed> $filters */
    public function execute(int $auditId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return (new GetAssetAuditItemsAction)->execute($auditId, array_merge($filters, [
            'only_discrepancies' => true,
        ]), $perPage);
    }
}
