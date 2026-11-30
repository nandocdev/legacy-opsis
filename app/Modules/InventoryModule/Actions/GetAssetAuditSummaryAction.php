<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Actions;

use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use Illuminate\Support\Facades\DB;

class GetAssetAuditSummaryAction
{
    /** @return array<string, int> */
    public function execute(int $auditId): array
    {
        $base = DB::table('asset_audit_items')->where('audit_id', $auditId);

        $byResult = (clone $base)
            ->selectRaw('result, COUNT(*) as total')
            ->groupBy('result')
            ->pluck('total', 'result')
            ->toArray();

        $counts = array_map('intval', $byResult);

        $mismatches = 0;
        foreach ([
            AssetAuditItemResult::LocationMismatch->value,
            AssetAuditItemResult::CustodianMismatch->value,
            AssetAuditItemResult::ConditionMismatch->value,
            AssetAuditItemResult::IdentificationMismatch->value,
            AssetAuditItemResult::MultipleMismatches->value,
        ] as $key) {
            $mismatches += $counts[$key] ?? 0;
        }

        $openResolutions = (clone $base)
            ->whereNotIn('result', [AssetAuditItemResult::Verified->value])
            ->where('resolution_status', AssetAuditResolutionStatus::Open->value)
            ->count();

        $findings = (clone $base)->whereNull('asset_id')->count();

        return [
            'expected' => array_sum($counts),
            'verified' => $counts[AssetAuditItemResult::Verified->value] ?? 0,
            'pending' => $counts[AssetAuditItemResult::Pending->value] ?? 0,
            'not_found' => $counts[AssetAuditItemResult::NotFound->value] ?? 0,
            'mismatches' => $mismatches,
            'findings' => $findings,
            'open_resolutions' => $openResolutions,
        ];
    }
}
