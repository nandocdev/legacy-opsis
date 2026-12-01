<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GetAssetAuditHistoryAction
{
    public function forAsset(int $assetId, int $perPage = 10): LengthAwarePaginator
    {
        return DB::table('asset_audit_items as i')
            ->join('asset_audits as a', 'a.id', '=', 'i.audit_id')
            ->leftJoin('users as verifier', 'verifier.id', '=', 'i.verified_by')
            ->where('i.asset_id', $assetId)
            ->select([
                'i.id',
                'i.result',
                'i.verified_at',
                'i.resolution_status',
                'i.observed_condition',
                'a.audit_number',
                'a.status as audit_status',
                'verifier.name as verified_by_name',
            ])
            ->orderByDesc('i.verified_at')
            ->orderByDesc('i.id')
            ->paginate($perPage);
    }
}
