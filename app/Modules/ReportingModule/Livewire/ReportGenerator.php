<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Livewire;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\ReportingModule\Actions\ExportAgentPerformanceAction;
use App\Modules\ReportingModule\Actions\ExportAttendanceSummaryAction;
use App\Modules\ReportingModule\Actions\ExportIntradayActivitiesAction;
use App\Modules\ReportingModule\Actions\ExportLeavesAction;
use App\Modules\ReportingModule\Actions\ExportPeriodActivitiesAction;
use App\Modules\ReportingModule\Actions\ExportRankingAction;
use App\Modules\ReportingModule\Actions\ExportRawAbsenteeismAction;
use App\Modules\ReportingModule\Actions\ExportTardinessAction;
use App\Modules\ReportingModule\Actions\ExportTeamPerformanceAction;
use App\Modules\ReportingModule\Actions\ExportVacationsAction;
use App\Modules\ReportingModule\Actions\ExportVolumeByIntervalAction;
use App\Modules\ReportingModule\Actions\ExportVolumeDetailAction;
use App\Modules\ReportingModule\Actions\ExportVolumeSummaryAction;
use App\Modules\ReportingModule\Actions\FetchReportDataAction;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Enums\ReportFormatEnum;
use App\Modules\ReportingModule\Livewire\Forms\ReportGeneratorForm;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use App\Shared\Contracts\Employees\EmployeeOrganizationalAssignmentQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportGenerator extends Component
{
    public string $category = 'attendance';

    public string $subReport = 'absenteeism';

    public ReportGeneratorForm $form;

    public ?array $preview = null;

    public ?string $previewError = null;

    public ?string $previewSignature = null;

    public bool $loading = false;

    /** @var list<array{id: int, name: string}> */
    public array $employeeOptions = [];

    public function mount(?string $category = null, ?string $subReport = null): void
    {
        $user = $this->authorizedUser();
        $this->assertCanAccessReports($user);

        if ($category === null) {
            $category = $this->defaultCategoryFor($user);
            $subReport = $this->defaultSubReport($category);
        } else {
            $subReport = $subReport ?? $this->defaultSubReport($category);
        }

        $this->assertReportIsValid($user, $category, $subReport);
        $this->category = $category;
        $this->subReport = $subReport;

        $this->applyTeamScope($user);
        $this->loadEmployeeOptions();
    }

    public function updatedFormTeamId(): void
    {
        $this->form->employeeId = null;
        $this->applyTeamScope($this->authorizedUser());
        $this->loadEmployeeOptions();
    }

    public function selectCategory(string $category): void
    {
        $user = $this->authorizedUser();
        $this->assertReportIsValid($user, $category, $this->defaultSubReport($category));

        $this->category = $category;
        $this->subReport = $this->defaultSubReport($category);
        $this->preview = null;
        $this->previewError = null;
        $this->previewSignature = null;
    }

    public function selectSubReport(string $subReport): void
    {
        $user = $this->authorizedUser();
        $this->assertReportIsValid($user, $this->category, $subReport);

        $this->subReport = $subReport;
        $this->preview = null;
        $this->previewError = null;
        $this->previewSignature = null;
    }

    private function authorizedUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function policy(): ReportPolicy
    {
        return app(ReportPolicy::class);
    }

    private function assertCanAccessReports(User $user): void
    {
        abort_unless($this->policy()->canAccessReports($user), 403);
    }

    private function assertReportIsValid(User $user, string $category, string $subReport): void
    {
        abort_unless(in_array($category, ReportPolicy::CATEGORIES, true), 404);
        abort_unless(in_array($subReport, ReportPolicy::SUB_REPORTS[$category] ?? [], true), 404);
        abort_unless($this->policy()->canViewSubReport($user, $category, $subReport), 403);
    }

    private function defaultCategoryFor(User $user): string
    {
        foreach (ReportPolicy::CATEGORIES as $category) {
            if ($this->policy()->canViewCategory($user, $category)) {
                return $category;
            }
        }

        abort(403);
    }

    private function defaultSubReport(string $category): string
    {
        return match ($category) {
            'attendance' => 'absenteeism',
            'activities' => 'intraday',
            'volume' => 'queue',
            'performance' => 'agent',
            default => 'absenteeism',
        };
    }

    private function applyTeamScope(User $user): void
    {
        $unitIds = $this->policy()->accessibleOrganizationalUnitIds($user);
        if ($unitIds === null) {
            return;
        }

        $scope = $this->policy()->teamScopeId($user);

        abort_if($unitIds === [] && $scope === 0, 403);

        if ($scope > 0) {
            $this->form->teamId = $scope;
        }

        if ($this->form->employeeId !== null) {
            $belongsToTeam = $scope > 0 && Employee::query()
                ->whereKey($this->form->employeeId)
                ->where('team_id', $scope)
                ->exists();

            $belongsToUnit = false;
            if (! $belongsToTeam && $unitIds !== []) {
                $assignmentQuery = app(EmployeeOrganizationalAssignmentQueryInterface::class);
                foreach ($unitIds as $unitId) {
                    if (in_array((int) $this->form->employeeId, $assignmentQuery->getEmployeeIdsByUnit((int) $unitId, false), true)) {
                        $belongsToUnit = true;
                        break;
                    }
                }
            }

            abort_unless($belongsToTeam || $belongsToUnit, 403);
        }
    }

    private function loadEmployeeOptions(): void
    {
        $user = $this->authorizedUser();
        $teamId = $this->form->teamId ?? $this->policy()->teamScopeId($user);
        $unitIds = $this->policy()->accessibleOrganizationalUnitIds($user);

        if ($teamId) {
            $query = Employee::where('team_id', $teamId);
        } elseif ($unitIds !== null && $unitIds !== []) {
            $assignmentQuery = app(EmployeeOrganizationalAssignmentQueryInterface::class);
            $scopedEmployeeIds = [];
            foreach ($unitIds as $unitId) {
                $scopedEmployeeIds = array_merge($scopedEmployeeIds, $assignmentQuery->getEmployeeIdsByUnit((int) $unitId, true));
            }
            $scopedEmployeeIds = array_values(array_unique($scopedEmployeeIds));

            if ($scopedEmployeeIds === []) {
                $this->employeeOptions = [];

                return;
            }

            $query = Employee::whereIn('id', $scopedEmployeeIds);
        } else {
            $this->employeeOptions = [];

            return;
        }

        $this->employeeOptions = $query
            ->active()
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name'])
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => "{$employee->first_name} {$employee->last_name}",
            ])
            ->values()
            ->toArray();
    }

    #[Computed]
    public function reportTitle(): string
    {
        return match ("{$this->category}.{$this->subReport}") {
            'attendance.absenteeism' => 'Ausentismo',
            'attendance.tardiness' => 'Tardanzas',
            'attendance.leaves' => 'Permisos',
            'attendance.vacations' => 'Vacaciones',
            'attendance.summary' => 'Resumen Global de Asistencia',
            'activities.intraday' => 'Actividades Intradía',
            'activities.period' => 'Actividades por Período',
            'volume.queue' => 'Volumen por Cola',
            'volume.interval' => 'Volumen por Intervalo',
            'volume.summary' => 'Volumen Consolidado',
            'performance.agent' => 'Desempeño por Agente',
            'performance.team' => 'Desempeño por Equipo',
            'performance.ranking' => 'Ranking de Agentes',
            default => 'Reporte',
        };
    }

    #[Computed]
    public function reportDescription(): string
    {
        return match ("{$this->category}.{$this->subReport}") {
            'attendance.absenteeism' => 'Detalle de ausencias no justificadas por agente, fecha y causa.',
            'attendance.tardiness' => 'Registro de tardanzas detectadas, con hora programada vs real y minutos de retraso.',
            'attendance.leaves' => 'Permisos registrados (trimestral, compensatorio, licencias, duelos, etc.).',
            'attendance.vacations' => 'Períodos de vacaciones registrados como excepciones de horario.',
            'attendance.summary' => 'Métrica consolidada de asistencia: ausencias, tardanzas, permisos y vacaciones por agente.',
            'activities.intraday' => 'Actividades no telefónicas ejecutadas por el agente durante la jornada.',
            'activities.period' => 'Horas acumuladas por tipo de actividad en el rango de fechas seleccionado.',
            'volume.queue' => 'Métricas de llamadas por cola y fecha: ofrecidas, atendidas, abandonadas, AHT, ASA y SLA.',
            'volume.interval' => 'Volumen de llamadas segmentado en intervalos fijos de 30 minutos.',
            'volume.summary' => 'Resumen de tráfico telefónico agregado por cola en el período.',
            'performance.agent' => 'KPIs individuales: llamadas atendidas, AHT, ocupación, talk time, disponible y ACW.',
            'performance.team' => 'Métricas agregadas por equipo: llamadas, AHT promedio, ocupación y adherencia.',
            'performance.ranking' => 'Agentes ordenados por score compuesto (50% llamadas + 30% AHT inverso + 20% ocupación).',
            default => '',
        };
    }

    #[Computed]
    public function categories(): array
    {
        $user = $this->authorizedUser();

        return collect([
            'attendance' => ['label' => 'Asistencia', 'icon' => 'clipboard-document-check'],
            'activities' => ['label' => 'Actividades', 'icon' => 'arrow-right-circle'],
            'volume' => ['label' => 'Volumen', 'icon' => 'phone'],
            'performance' => ['label' => 'Rendimiento', 'icon' => 'chart-bar'],
        ])->filter(fn (array $category, string $key): bool => $this->policy()->canViewCategory($user, $key))
            ->all();
    }

    #[Computed]
    public function subReports(): array
    {
        $user = $this->authorizedUser();

        $reports = match ($this->category) {
            'attendance' => [
                'absenteeism' => 'Ausentismo',
                'tardiness' => 'Tardanzas',
                'leaves' => 'Permisos',
                'vacations' => 'Vacaciones',
                'summary' => 'Resumen',
            ],
            'activities' => [
                'intraday' => 'Actividades Intradía',
                'period' => 'Actividades por Período',
            ],
            'volume' => [
                'queue' => 'Volumen por Cola',
                'interval' => 'Volumen por Intervalo',
                'summary' => 'Consolidado',
            ],
            'performance' => [
                'agent' => 'Desempeño por Agente',
                'team' => 'Desempeño por Equipo',
                'ranking' => 'Ranking',
            ],
            default => [],
        };

        return collect($reports)
            ->filter(fn (string $label, string $key): bool => $this->policy()->canViewSubReport($user, $this->category, $key))
            ->all();
    }

    #[Computed]
    public function teams(): array
    {
        $scope = $this->policy()->teamScopeId($this->authorizedUser());

        if ($scope === 0) {
            return [];
        }

        return Team::active()
            ->when($scope !== null, fn ($query) => $query->whereKey($scope))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->toArray();
    }

    #[Computed]
    public function organizationalUnits(): array
    {
        $allowed = $this->policy()->accessibleOrganizationalUnitIds($this->authorizedUser());
        $tree = app(OrganizationalStructureQueryInterface::class)->getTree(true);

        $items = [];
        $walk = static function (array $nodes) use (&$walk, &$items, $allowed): void {
            foreach ($nodes as $node) {
                if ($allowed === null || in_array($node->unit->id, $allowed, true)) {
                    $items[] = [
                        'id' => $node->unit->id,
                        'code' => $node->unit->code,
                        'name' => $node->unit->name,
                        'type' => $node->unit->type,
                    ];
                }
                if ($node->children !== []) {
                    $walk($node->children);
                }
            }
        };
        $walk($tree->roots);

        return $items;
    }

    #[Computed]
    public function canViewCurrentReport(): bool
    {
        return $this->policy()->canViewSubReport($this->authorizedUser(), $this->category, $this->subReport);
    }

    #[Computed]
    public function canExportReports(): bool
    {
        return $this->authorizedUser()->checkPermissionTo('reports.export');
    }

    public function generate(): void
    {
        $user = $this->authorizedUser();
        $this->assertReportIsValid($user, $this->category, $this->subReport);
        $this->applyTeamScope($user);
        $this->form->validate();
        $this->assertReasonableRange();

        $this->loading = true;
        $this->previewError = null;

        try {
            $result = app(FetchReportDataAction::class)->execute(
                $this->category,
                $this->subReport,
                $this->buildFilters(ReportFormatEnum::Pdf),
            );

            $this->preview = [
                'title' => $result->title,
                'description' => $result->description,
                'rows' => $result->rows->map(fn ($row) => json_decode(json_encode($row), true))->toArray(),
                'columns' => $result->columns,
                'summary' => $result->summary,
                'chartConfig' => $result->chartConfig,
            ];
            $this->previewSignature = $this->filtersSignature();
        } catch (\Throwable $exception) {
            report($exception);
            $this->preview = null;
            $this->previewSignature = null;
            $this->previewError = 'No fue posible generar el reporte con los filtros seleccionados.';
        } finally {
            $this->loading = false;
        }
    }

    public function exportPdf(): StreamedResponse
    {
        return $this->export(ReportFormatEnum::Pdf);
    }

    public function exportXls(): StreamedResponse
    {
        return $this->export(ReportFormatEnum::Xls);
    }

    private function export(ReportFormatEnum $format): StreamedResponse
    {
        Gate::authorize('reports.export', User::class);

        $user = $this->authorizedUser();
        $this->assertReportIsValid($user, $this->category, $this->subReport);
        $this->applyTeamScope($user);
        $this->form->validate();
        $this->assertReasonableRange();

        // Garantiza que la exportación use exactamente los filtros de la vista previa.
        if ($this->previewSignature !== $this->filtersSignature()) {
            $this->generate();
        }

        abort_if($this->previewError !== null, 500, $this->previewError);

        return $this->resolveExportAction()->execute(
            $this->buildFilters($format),
        );
    }

    private function assertReasonableRange(): void
    {
        $days = Carbon::parse($this->form->dateFrom)
            ->startOfDay()
            ->diffInDays(Carbon::parse($this->form->dateTo)->startOfDay()) + 1;

        if ($days > 366) {
            throw ValidationException::withMessages([
                'form.dateTo' => 'El rango máximo permitido es de 366 días.',
            ]);
        }
    }

    private function buildFilters(ReportFormatEnum $format): ReportFilterDTO
    {
        $dto = new ReportFilterDTO(
            dateFrom: $this->form->dateFrom,
            dateTo: $this->form->dateTo,
            format: $format,
            teamId: $this->form->teamId,
            employeeId: $this->form->employeeId,
            queueId: $this->form->queueId,
            interval: $this->form->interval,
        );

        return $this->policy()->scopeFilters($this->authorizedUser(), $dto);
    }

    private function filtersSignature(): string
    {
        return hash('sha256', json_encode([
            $this->category,
            $this->subReport,
            $this->form->dateFrom,
            $this->form->dateTo,
            $this->form->teamId,
            $this->form->employeeId,
            $this->form->queueId,
            $this->form->interval,
        ]));
    }

    private function resolveExportAction(): object
    {
        return match ("{$this->category}.{$this->subReport}") {
            'attendance.absenteeism' => app(ExportRawAbsenteeismAction::class),
            'attendance.tardiness' => app(ExportTardinessAction::class),
            'attendance.leaves' => app(ExportLeavesAction::class),
            'attendance.vacations' => app(ExportVacationsAction::class),
            'attendance.summary' => app(ExportAttendanceSummaryAction::class),
            'activities.intraday' => app(ExportIntradayActivitiesAction::class),
            'activities.period' => app(ExportPeriodActivitiesAction::class),
            'volume.queue' => app(ExportVolumeDetailAction::class),
            'volume.interval' => app(ExportVolumeByIntervalAction::class),
            'volume.summary' => app(ExportVolumeSummaryAction::class),
            'performance.agent' => app(ExportAgentPerformanceAction::class),
            'performance.team' => app(ExportTeamPerformanceAction::class),
            'performance.ranking' => app(ExportRankingAction::class),
            default => throw new \InvalidArgumentException("Reporte no válido: {$this->category}.{$this->subReport}"),
        };
    }

    public function render(): View
    {
        return view('reporting::livewire.report-generator');
    }
}
