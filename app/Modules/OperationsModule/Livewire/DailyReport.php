<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\Livewire;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\OperationsModule\Actions\BuildDailyReportAction;
use App\Modules\OperationsModule\DTOs\DailyOperatorSnapshotDTO;
use App\Modules\OperationsModule\DTOs\DailyReportSummaryDTO;
use App\Modules\OperationsModule\Services\OperationsOrganizationalScopeService;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\PersonnelModule\Models\TeamMember;
use App\Modules\WfmModule\Models\TemporalAssignment;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class DailyReport extends Component
{
    private const AVAILABLE_VIEWS = ['operator', 'coordinator'];

    private const SORTABLE_FIELDS = [
        'full_name',
        'team_name',
        'scheduled_entry',
        'realtime_entry',
        'logged_in_seconds',
        'calls_handled',
        'aht_seconds',
        'occupancy_pct',
        'productivity_pct',
        'adherence_pct',
        'late_minutes',
        'has_incident',
    ];

    private const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    #[Url(as: 'vista')]
    public string $view = 'operator';

    #[Url(as: 'fecha')]
    public string $date = '';

    #[Url(as: 'equipo')]
    public ?string $teamId = null;

    #[Url(as: 'q')]
    public string $search = '';

    public string $sortField = 'full_name';

    public string $sortDirection = 'asc';

    public int $perPage = 20;

    public int $page = 1;

    #[Url(as: 'solo_incidencias')]
    public bool $onlyIncidents = false;

    public ?int $expandedEmployeeId = null;

    public ?string $loadError = null;

    public function mount(): void
    {
        if (! $this->isValidDate($this->date)) {
            $this->date = now()->toDateString();
        }

        if (! in_array($this->view, self::AVAILABLE_VIEWS, true)) {
            $this->view = 'operator';
        }
    }

    public function switchView(string $view): void
    {
        if (! in_array($view, self::AVAILABLE_VIEWS, true)) {
            return;
        }

        $this->view = $view;
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function previousDay(): void
    {
        $this->validateOnly('date');

        $this->date = Carbon::parse($this->date)->subDay()->toDateString();
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function nextDay(): void
    {
        $this->validateOnly('date');

        $this->date = Carbon::parse($this->date)->addDay()->toDateString();
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function goToToday(): void
    {
        $this->date = now()->toDateString();
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function updatedDate(): void
    {
        $this->validateOnly('date');
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function updatedTeamId(): void
    {
        $this->validateOnly('teamId');
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedOnlyIncidents(): void
    {
        $this->page = 1;
    }

    public function updatedPerPage(): void
    {
        $this->validateOnly('perPage');
        $this->page = 1;
    }

    public function clearFilters(): void
    {
        $this->teamId = null;
        $this->search = '';
        $this->onlyIncidents = false;
        $this->page = 1;
        $this->expandedEmployeeId = null;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function toggleDetails(int $employeeId): void
    {
        $this->expandedEmployeeId = $this->expandedEmployeeId === $employeeId ? null : $employeeId;
    }

    public function focusEmployee(int $employeeId, string $username): void
    {
        $this->view = 'coordinator';
        $this->search = $username;
        $this->onlyIncidents = false;
        $this->sortField = 'full_name';
        $this->sortDirection = 'asc';
        $this->page = 1;
        $this->expandedEmployeeId = $employeeId;
    }

    public function render(BuildDailyReportAction $buildDailyReport): View
    {
        $this->validateOnly('date');

        $user = auth()->user();
        $user->loadMissing('employee');

        $employee = $user->employee;
        $isPowerUser = $user->can('viewAny', CallRecord::class);
        $canViewOperatorDetail = (bool) $user->can('agent.performance.view');
        $date = Carbon::parse($this->date)->startOfDay();

        $this->loadError = null;

        try {
            if ($this->view === 'operator') {
                $employees = $employee
                    ? Employee::with('team', 'position')->whereKey($employee->id)->get()
                    : collect();

                $snapshots = $buildDailyReport->execute($employees, $date);
                $operator = $employee
                    ? ($snapshots[$employee->id] ?? null)
                    : null;

                $summary = $buildDailyReport->summarize($snapshots, $date);
                $pagination = null;
            } else {
                $employees = $this->resolveTeamEmployees($employee, $isPowerUser, $date);

                $snapshots = $buildDailyReport->execute($employees, $date);
                $snapshots = $this->filterSnapshots($snapshots);
                $operator = null;
                $summary = $buildDailyReport->summarize($snapshots, $date);
                $pagination = $this->prepareRows($snapshots);
            }
        } catch (\Throwable $exception) {
            report($exception);

            $snapshots = [];
            $operator = null;
            $summary = DailyReportSummaryDTO::empty();
            $pagination = $this->view === 'coordinator'
                ? $this->emptyPagination()
                : null;
            $this->loadError = 'No fue posible cargar el reporte. Intenta actualizar la información.';
        }

        return view('operations::livewire.daily-report', [
            'operator' => $operator?->toArray(),
            'summary' => $summary,
            'rows' => $pagination['items'] ?? [],
            'pagination' => $pagination,
            'teams' => $isPowerUser ? Team::orderBy('name')->get() : collect(),
            'employee' => $employee,
            'canViewOperatorDetail' => $canViewOperatorDetail,
            'generatedAt' => now(),
        ])->layout('layouts.app', ['title' => 'Reporte Diario']);
    }

    protected function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'teamId' => ['nullable', 'integer', 'exists:teams,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'perPage' => ['integer', 'in:'.implode(',', self::PER_PAGE_OPTIONS)],
        ];
    }

    /**
     * Empleados visibles en la vista de coordinador.
     *
     * Un usuario sin permiso global solo ve los equipos que supervisa; si no
     * supervisa ninguno, la colección queda vacía (no se filtra al equipo solicitado).
     *
     * @return Collection<int, Employee>
     */
    private function resolveTeamEmployees(?Employee $employee, bool $isPowerUser, Carbon $date): Collection
    {
        $userId = (int) auth()->id();
        $scopeService = app(OperationsOrganizationalScopeService::class);
        $scopeContext = $scopeService->resolveContext($userId);
        $hasGlobal = $isPowerUser || $scopeContext->allowsAll();

        $allowedTeamIds = $hasGlobal
            ? Team::pluck('id')->map(fn ($id) => (int) $id)->all()
            : array_values(array_unique(array_merge(
                $scopeService->resolveOperationalTeamIds($userId, $employee?->id),
                Team::where('supervisor_id', $userId)->pluck('id')->map(fn ($id) => (int) $id)->all(),
            )));

        if ($this->teamId !== null && $this->teamId !== '') {
            $requestedTeamId = (int) $this->teamId;
            if (! $hasGlobal && ! in_array($requestedTeamId, $allowedTeamIds, true)) {
                return collect();
            }
            $teamIds = [$requestedTeamId];
        } else {
            $teamIds = $allowedTeamIds;
        }

        $scopedUnitEmployeeIds = (! $hasGlobal && ($this->teamId === null || $this->teamId === ''))
            ? ($scopeService->resolveVisibleEmployeeIds($userId, $employee?->id, null, $date->toDateString()) ?? [])
            : [];

        if (empty($teamIds) && empty($scopedUnitEmployeeIds)) {
            return collect();
        }

        $currentTeamEmployeeIds = empty($teamIds)
            ? []
            : Employee::whereIn('team_id', $teamIds)->pluck('id')->all();

        $historicalEmployeeIds = empty($teamIds)
            ? []
            : TeamMember::query()
                ->whereIn('team_id', $teamIds)
                ->whereDate('joined_at', '<=', $date->toDateString())
                ->where(fn ($query) => $query
                    ->whereNull('left_at')
                    ->orWhereDate('left_at', '>=', $date->toDateString()))
                ->pluck('employee_id')
                ->all();

        $employeeIds = $hasGlobal
            ? array_values(array_unique(array_merge($currentTeamEmployeeIds, $historicalEmployeeIds)))
            : array_values(array_unique(array_merge($currentTeamEmployeeIds, $historicalEmployeeIds, $scopedUnitEmployeeIds)));

        $teamEmployees = Employee::with('team', 'position')
            ->whereIn('id', $employeeIds)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->get();

        $supervisorIds = Team::whereIn('id', $teamIds)
            ->whereNotNull('supervisor_id')
            ->pluck('supervisor_id')
            ->all();

        $tempEmployeeIds = [];

        foreach ($supervisorIds as $supervisorId) {
            $tempEmployeeIds = array_merge(
                $tempEmployeeIds,
                TemporalAssignment::subordinateIdsFor((int) $supervisorId, $date)
            );
        }

        if (empty($tempEmployeeIds)) {
            return $teamEmployees;
        }

        $tempEmployees = Employee::with('team', 'position')
            ->whereIn('id', array_unique($tempEmployeeIds))
            ->where('is_active', true)
            ->get();

        return $teamEmployees->concat($tempEmployees)->unique('id')->values();
    }

    /**
     * Aplica búsqueda y filtro de incidencias al alcance completo del reporte,
     * de modo que KPI, gráficos y tabla reflejen el mismo conjunto de operadores.
     *
     * @param  array<int, DailyOperatorSnapshotDTO>  $snapshots
     * @return array<int, DailyOperatorSnapshotDTO>
     */
    private function filterSnapshots(array $snapshots): array
    {
        if ($this->search !== '') {
            $needle = Str::of($this->search)->trim()->lower()->ascii()->toString();

            $snapshots = array_filter($snapshots, function (DailyOperatorSnapshotDTO $snapshot) use ($needle): bool {
                $haystack = Str::of(implode(' ', [
                    $snapshot->fullName,
                    $snapshot->username ?? '',
                    $snapshot->teamName ?? '',
                    $snapshot->positionName ?? '',
                ]))->lower()->ascii()->toString();

                return str_contains($haystack, $needle);
            });
        }

        if ($this->onlyIncidents) {
            $snapshots = array_filter($snapshots, fn (DailyOperatorSnapshotDTO $snapshot): bool => $snapshot->hasIncident());
        }

        return $snapshots;
    }

    /**
     * @param  array<int, DailyOperatorSnapshotDTO>  $snapshots
     * @return array{items: array<int, array<string, mixed>>, total: int, last_page: int, page: int, per_page: int, from: int, to: int}
     */
    private function prepareRows(array $snapshots): array
    {
        $rows = array_map(
            fn ($snapshot): array => $snapshot->toArray(),
            array_values($snapshots)
        );

        $field = in_array($this->sortField, self::SORTABLE_FIELDS, true)
            ? $this->sortField
            : 'full_name';
        $direction = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        usort($rows, function (array $left, array $right) use ($field, $direction): int {
            $leftValue = $left[$field] ?? null;
            $rightValue = $right[$field] ?? null;

            if ($leftValue === null && $rightValue === null) {
                return 0;
            }

            if ($leftValue === null) {
                return 1;
            }

            if ($rightValue === null) {
                return -1;
            }

            if (is_string($leftValue) || is_string($rightValue)) {
                $comparison = strnatcasecmp(
                    Str::of((string) $leftValue)->ascii()->toString(),
                    Str::of((string) $rightValue)->ascii()->toString(),
                );
            } else {
                $comparison = $leftValue <=> $rightValue;
            }

            return $direction === 'asc' ? $comparison : -$comparison;
        });

        $total = count($rows);
        $perPage = in_array($this->perPage, self::PER_PAGE_OPTIONS, true) ? $this->perPage : 20;
        $lastPage = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        $offset = ($this->page - 1) * $perPage;
        $items = array_slice($rows, $offset, $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'last_page' => $lastPage,
            'page' => $this->page,
            'per_page' => $perPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($total, $offset + $perPage),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, last_page: int, page: int, per_page: int, from: int, to: int}
     */
    private function isValidDate(string $date): bool
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $date)?->format('Y-m-d') === $date;
        } catch (\Throwable) {
            return false;
        }
    }

    private function emptyPagination(): array
    {
        return [
            'items' => [],
            'total' => 0,
            'last_page' => 1,
            'page' => 1,
            'per_page' => $this->perPage,
            'from' => 0,
            'to' => 0,
        ];
    }
}
