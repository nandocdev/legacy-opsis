<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GetAssetDisposalHistoryAction
{
    public function forAsset(int $assetId, int $perPage = 10): LengthAwarePaginator
    {
        return DB::table('asset_disposals as d')
            ->leftJoin('users as req', 'req.id', '=', 'd.requested_by')
            ->leftJoin('users as exe', 'exe.id', '=', 'd.executed_by')
            ->where('d.asset_id', $assetId)
            ->select([
                'd.id',
                'd.disposal_number',
                'd.status',
                'd.reason',
                'd.method',
                'd.requested_at',
                'd.executed_at',
                'req.name as requested_by_name',
                'exe.name as executed_by_name',
            ])
            ->orderByDesc('d.requested_at')
            ->orderByDesc('d.id')
            ->paginate($perPage);
    }
}
