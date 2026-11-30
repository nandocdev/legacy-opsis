<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExplorer extends Component
{
    use WithPagination;

    public string $table = 'fact_calls';

    public array $selectedColumns = [];

    public int $limit = 100;

    public array $filters = [];

    private const DEFAULT_TABLE = 'fact_calls';

    private const ALLOWED_OPERATORS = ['=', '!=', '<>', '>', '<', '>=', '<=', 'like', 'ilike'];

    private const MAX_PER_PAGE = 500;

    private const MAX_EXPORT_ROWS = 10000;

    /**
     * Tablas employee-level y su columna identificadora. Las tablas de este
     * mapa se restringen a los empleados visibles del scope autorizado.
     */
    private const EMPLOYEE_TABLES = [
        'fact_calls' => 'dim_employee_id',
        'fact_schedule' => 'dim_employee_id',
        'fact_quality' => 'dim_employee_id',
        'fact_absence' => 'dim_employee_id',
        'fact_agent_interval' => 'dim_employee_id',
    ];

    public function mount(): void
    {
        $this->table = $this->sanitizedTable($this->table);
        $this->initColumns();
    }

    public function updatedTable(): void
    {
        $this->table = $this->sanitizedTable($this->table);
        $this->initColumns();
        $this->filters = [];
        $this->resetPage();
    }

    public function addFilter(): void
    {
        $this->filters[] = ['column' => '', 'operator' => '=', 'value' => ''];
    }

    public function removeFilter(int $index): void
    {
        unset($this->filters[$index]);
        $this->filters = array_values($this->filters);
    }

    public function run(): void
    {
        $this->resetPage();
    }

    public function exportCsv(): StreamedResponse
    {
        $access = $this->resolveAccess();
        abort_if($access['mode'] === 'denied', 403);

        $columns = $this->getEffectiveColumns();
        $results = $this->buildQuery()->limit(self::MAX_EXPORT_ROWS)->get();

        return response()->streamDownload(function () use ($columns, $results) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_values($columns));

            foreach ($results as $row) {
                $data = [];
                $row = (array) $row;
                foreach ($columns as $col => $label) {
                    $data[] = $row[$col] ?? '';
                }
                fputcsv($handle, $data);
            }

            fclose($handle);
        }, 'explorer_'.$this->table.'_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render()
    {
        $columns = $this->getEffectiveColumns();
        $results = $this->buildQuery()->paginate($this->sanitizedLimit());

        return view('operations::livewire.data-explorer', [
            'tables' => $this->getTables(),
            'tableMeta' => $this->getTableMeta($this->sanitizedTable($this->table)),
            'columns' => $columns,
            'results' => $results,
        ])->layout('layouts.app', ['title' => 'Data Explorer']);
    }

    /**
     * Acceso efectivo del usuario autenticado según el scope organizacional
     * vigente (patrón F5.2 C1: negar por defecto, sin rol global implícito).
     *
     * @return array{mode: 'global'|'scoped'|'denied', employeeIds: array<int, int>|null}
     */
    private function resolveAccess(): array
    {
        $user = auth()->user();

        if ($user === null) {
            return ['mode' => 'denied', 'employeeIds' => []];
        }

        $scopeService = app(OperationsOrganizationalScopeService::class);
        $context = $scopeService->resolveContext((int) $user->id);

        if (! $context->isActiveUser) {
            return ['mode' => 'denied', 'employeeIds' => []];
        }

        if ($context->allowsAll()) {
            return ['mode' => 'global', 'employeeIds' => null];
        }

        $employeeId = $user->employee?->id;
        $visibleIds = $scopeService->resolveVisibleEmployeeIds((int) $user->id, $employeeId);

        if ($visibleIds === null) {
            return ['mode' => 'global', 'employeeIds' => null];
        }

        if ($visibleIds === []) {
            return ['mode' => 'denied', 'employeeIds' => []];
        }

        return ['mode' => 'scoped', 'employeeIds' => array_values(array_map('intval', $visibleIds))];
    }

    private function sanitizedTable(string $table): string
    {
        return array_key_exists($table, $this->getTables()) ? $table : self::DEFAULT_TABLE;
    }

    private function sanitizedLimit(): int
    {
        return min(max($this->limit, 1), self::MAX_PER_PAGE);
    }

    private function initColumns(): void
    {
        $meta = $this->getTableMeta($this->sanitizedTable($this->table));
        $this->selectedColumns = array_slice(array_keys($meta['columns']), 0, 8);
    }

    private function getTables(): array
    {
        return [
            'fact_calls' => 'Llamadas',
            'fact_schedule' => 'Horarios',
            'fact_quality' => 'Calidad',
            'fact_absence' => 'Ausencias',
            'fact_agent_interval' => 'Intervalos',
            'fact_forecast' => 'Forecast',
            'fact_staffing' => 'Staffing',
        ];
    }

    private function getTableMeta(string $table): array
    {
        $all = [
            'fact_calls' => [
                'label' => 'Llamadas',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_employee_id' => 'Empleado ID',
                    'dim_queue_id' => 'Cola ID',
                    'dim_team_id' => 'Equipo ID',
                    'source_call_id' => 'Llamada origen',
                    'talk_seconds' => 'Talk (s)',
                    'hold_seconds' => 'Hold (s)',
                    'wrap_seconds' => 'Wrap (s)',
                    'handle_seconds' => 'Handle (s)',
                    'is_abandoned' => 'Abandonada',
                    'is_handled' => 'Atendida',
                    'organizational_unit_id' => 'Unidad org.',
                ],
            ],
            'fact_schedule' => [
                'label' => 'Horarios',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_employee_id' => 'Empleado ID',
                    'dim_team_id' => 'Equipo ID',
                    'dim_shift_id' => 'Turno ID',
                    'scheduled_minutes' => 'Min. prog.',
                    'is_off' => 'Libre',
                    'organizational_unit_id' => 'Unidad org.',
                ],
            ],
            'fact_quality' => [
                'label' => 'Calidad',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_employee_id' => 'Empleado ID',
                    'dim_queue_id' => 'Cola ID',
                    'dim_team_id' => 'Equipo ID',
                    'source_evaluation_id' => 'Evaluación origen',
                    'score' => 'Score',
                    'score_pct' => 'Score %',
                    'has_redflag' => 'Red Flag',
                    'organizational_unit_id' => 'Unidad org.',
                ],
            ],
            'fact_absence' => [
                'label' => 'Ausencias',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_employee_id' => 'Empleado ID',
                    'dim_team_id' => 'Equipo ID',
                    'reason_name' => 'Motivo',
                    'duration_minutes' => 'Minutos',
                    'is_full_day' => 'Día completo',
                    'is_excused' => 'Justificada',
                    'organizational_unit_id' => 'Unidad org.',
                ],
            ],
            'fact_agent_interval' => [
                'label' => 'Intervalos',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_employee_id' => 'Empleado ID',
                    'dim_team_id' => 'Equipo ID',
                    'talk_seconds' => 'Talk (s)',
                    'calls_handled' => 'Llamadas',
                    'aht_seconds' => 'AHT (s)',
                    'occupancy' => 'Occupancy',
                    'adherence' => 'Adherencia',
                    'organizational_unit_id' => 'Unidad org.',
                ],
            ],
            'fact_forecast' => [
                'label' => 'Forecast',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_queue_id' => 'Cola ID',
                    'call_volume_forecast' => 'Vol. pron.',
                    'actual_call_volume' => 'Vol. real',
                    'staff_required_forecast' => 'Staff req.',
                ],
            ],
            'fact_staffing' => [
                'label' => 'Staffing',
                'columns' => [
                    'id' => 'ID',
                    'dim_date_id' => 'Fecha ID',
                    'dim_queue_id' => 'Cola ID',
                    'required_agents' => 'Req.',
                    'scheduled_agents' => 'Prog.',
                    'available_agents' => 'Disp.',
                    'coverage' => 'Cobertura',
                ],
            ],
        ];

        return $all[$table] ?? $all[self::DEFAULT_TABLE];
    }

    private function getEffectiveColumns(): array
    {
        $meta = $this->getTableMeta($this->sanitizedTable($this->table));
        $selected = array_intersect_key($meta['columns'], array_flip($this->selectedColumns));

        return $selected ?: array_slice($meta['columns'], 0, 5, true);
    }

    private function buildQuery()
    {
        $table = $this->sanitizedTable($this->table);
        $access = $this->resolveAccess();
        $meta = $this->getTableMeta($table);
        $allowedColumns = array_keys($meta['columns']);

        $query = DB::table($table);

        // Scope organizacional antes de cualquier filtro del cliente: los
        // filtros del usuario solo pueden acotar, jamás ampliar el alcance.
        $employeeColumn = self::EMPLOYEE_TABLES[$table] ?? null;
        if ($employeeColumn !== null) {
            if ($access['mode'] === 'denied') {
                return $query->whereRaw('1 = 0')->select(array_keys($this->getEffectiveColumns()));
            }

            if ($access['mode'] === 'scoped') {
                $query->whereIn($employeeColumn, $access['employeeIds'] === [] ? [0] : $access['employeeIds']);
            }
        } elseif ($access['mode'] !== 'global') {
            // Agregados sin granularidad de empleado: solo acceso global
            // explícito (sin mapeo cola↔unidad no son atribuibles al scope).
            return $query->whereRaw('1 = 0')->select(array_keys($this->getEffectiveColumns()));
        }

        foreach ($this->filters as $filter) {
            $column = (string) ($filter['column'] ?? '');
            $operator = strtolower(trim((string) ($filter['operator'] ?? '')));
            $value = $filter['value'] ?? '';

            if (! in_array($column, $allowedColumns, true)) {
                continue;
            }

            if (! in_array($operator, self::ALLOWED_OPERATORS, true)) {
                continue;
            }

            if ($value === '' || $value === null) {
                continue;
            }

            if ($operator === 'like' || $operator === 'ilike') {
                $query->where($column, $operator, '%'.$value.'%');
            } else {
                $query->where($column, $operator, $value);
            }
        }

        return $query->select(array_keys($this->getEffectiveColumns()));
    }
}
