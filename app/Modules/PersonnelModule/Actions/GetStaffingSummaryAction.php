<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\EmploymentStatus;
use App\Modules\PersonnelModule\Models\Team;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use Illuminate\Support\Facades\DB;

class GetStaffingSummaryAction
{
    public function __construct(
        private readonly ?PositionCatalogQueryInterface $positionCatalog = null,
    ) {}

    public function execute(): array
    {
        return [
            'stats' => $this->getStats(),
            'byTeam' => $this->getByTeam(),
            'byPosition' => $this->getByPosition(),
            'byStatus' => $this->getByStatus(),
        ];
    }

    private function getStats(): array
    {
        return [
            'total' => Employee::count(),
            'active' => Employee::active()->count(),
            'inactive' => Employee::where('is_active', false)->count(),
            'managers' => Employee::where('is_manager', true)->count(),
        ];
    }

    private function getByTeam(): array
    {
        return Team::withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->active()
            ->orderBy('employees_count', 'desc')
            ->get()
            ->toArray();
    }

    private function getByPosition(): array
    {
        $catalog = $this->positionCatalog ?? app(PositionCatalogQueryInterface::class);
        $counts = DB::table('employees')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->whereNotNull('position_id')
            ->selectRaw('position_id, COUNT(*) AS employees_count')
            ->groupBy('position_id')
            ->pluck('employees_count', 'position_id');

        $rows = [];
        foreach ($catalog->getAll(false) as $position) {
            $rows[] = [
                'id' => $position->id,
                'name' => $position->name,
                'position_code' => $position->positionCode,
                'employees_count' => (int) ($counts[$position->id] ?? 0),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['employees_count'] <=> $a['employees_count']);

        return $rows;
    }

    private function getByStatus(): array
    {
        return EmploymentStatus::withCount(['employees' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->toArray();
    }
}
