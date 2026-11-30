<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Actions;

use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\DTOs\ReportPreviewResult;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use App\Modules\ReportingModule\Repositories\EloquentReportDataRepository;
use Illuminate\Support\Collection;

final class FetchReportDataAction
{
    public function __construct(
        private readonly EloquentReportDataRepository $repository,
    ) {}

    public function execute(string $category, string $subReport, ReportFilterDTO $filters): ReportPreviewResult
    {
        if (auth()->check()) {
            $user = auth()->user();
            $policy = app(ReportPolicy::class);
            abort_unless($policy->canViewSubReport($user, $category, $subReport), 403);
            $filters = $policy->scopeFilters($user, $filters);
        }

        return match ("{$category}.{$subReport}") {
            'attendance.absenteeism' => $this->absenteeism($filters),
            'attendance.tardiness' => $this->tardiness($filters),
            'attendance.leaves' => $this->leaves($filters),
            'attendance.vacations' => $this->vacations($filters),
            'attendance.summary' => $this->attendanceSummary($filters),
            'activities.intraday' => $this->intradayActivities($filters),
            'activities.period' => $this->periodActivities($filters),
            'volume.queue' => $this->volumeDetail($filters),
            'volume.interval' => $this->volumeInterval($filters),
            'volume.summary' => $this->volumeSummary($filters),
            'performance.agent' => $this->agentPerformance($filters),
            'performance.team' => $this->teamPerformance($filters),
            'performance.ranking' => $this->ranking($filters),
            default => throw new \InvalidArgumentException("Reporte no válido: {$category}.{$subReport}"),
        };
    }

    private function absenteeism(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getRawAbsenteeismData($filters);

        $totalMinutes = $rows->sum(fn ($r) => $r->minutesAbsent ?? 0);
        $uniqueEmployees = $rows->pluck('employeeId')->unique()->count();

        return new ReportPreviewResult(
            title: 'Ausentismo',
            description: 'Empleados programados que no iniciaron sesión en el rango de fechas seleccionado.',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Fecha', 'key' => 'date'],
                ['label' => 'Programado', 'key' => 'startAt'],
                ['label' => 'Salida', 'key' => 'endAt'],
                ['label' => 'Minutos', 'key' => 'minutesAbsent'],
            ],
            summary: [
                ['label' => 'Total Registros', 'value' => (string) $rows->count(), 'icon' => 'clipboard-document-list'],
                ['label' => 'Empleados Afectados', 'value' => (string) $uniqueEmployees, 'icon' => 'users'],
                ['label' => 'Minutos Perdidos', 'value' => $this->formatDuration($totalMinutes), 'icon' => 'clock'],
                ['label' => 'Minutos Promedio', 'value' => $rows->count() > 0 ? round($totalMinutes / $rows->count()).' min' : '0 min', 'icon' => 'chart-bar'],
            ],
        );
    }

    private function tardiness(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getTardinessData($filters);

        $avgMinutes = $rows->avg(fn ($r) => $r->minutesLate ?? 0);
        $uniqueEmployees = $rows->pluck('employeeId')->unique()->count();

        return new ReportPreviewResult(
            title: 'Tardanzas',
            description: 'Registro de tardanzas detectadas, con hora programada vs real y minutos de retraso.',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Fecha', 'key' => 'date'],
                ['label' => 'Minutos', 'key' => 'minutesLate'],
                ['label' => 'Justificación', 'key' => 'justification'],
            ],
            summary: [
                ['label' => 'Total Tardanzas', 'value' => (string) $rows->count(), 'icon' => 'exclamation-triangle'],
                ['label' => 'Empleados', 'value' => (string) $uniqueEmployees, 'icon' => 'users'],
                ['label' => 'Promedio Retraso', 'value' => round($avgMinutes ?? 0).' min', 'icon' => 'clock'],
            ],
        );
    }

    private function leaves(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getLeavesData($filters);

        $totalMinutes = $rows->sum(fn ($r) => $r->minutes ?? 0);
        $uniqueEmployees = $rows->pluck('employeeId')->unique()->count();
        $excused = $rows->where('isExcused', true)->count();

        return new ReportPreviewResult(
            title: 'Permisos',
            description: 'Permisos registrados (trimestral, compensatorio, licencias, duelos, etc.).',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Fecha', 'key' => 'date'],
                ['label' => 'Tipo', 'key' => 'leaveType'],
                ['label' => 'Justificado', 'key' => 'isExcused'],
                ['label' => 'Estado', 'key' => 'status'],
            ],
            summary: [
                ['label' => 'Total Permisos', 'value' => (string) $rows->count(), 'icon' => 'document-text'],
                ['label' => 'Empleados', 'value' => (string) $uniqueEmployees, 'icon' => 'users'],
                ['label' => 'Justificados', 'value' => $rows->count() > 0 ? round($excused / $rows->count() * 100).'%' : '0%', 'icon' => 'check-badge'],
            ],
        );
    }

    private function vacations(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getVacationsData($filters);

        $totalDays = $rows->sum(fn ($r) => $r->daysTaken ?? 0);
        $uniqueEmployees = $rows->pluck('employeeId')->unique()->count();

        return new ReportPreviewResult(
            title: 'Vacaciones',
            description: 'Períodos de vacaciones registrados como excepciones de horario.',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Inicio', 'key' => 'startDate'],
                ['label' => 'Fin', 'key' => 'endDate'],
                ['label' => 'Días', 'key' => 'daysTaken'],
            ],
            summary: [
                ['label' => 'Registros', 'value' => (string) $rows->count(), 'icon' => 'calendar-days'],
                ['label' => 'Empleados', 'value' => (string) $uniqueEmployees, 'icon' => 'users'],
                ['label' => 'Total Días', 'value' => (string) $totalDays, 'icon' => 'sun'],
            ],
        );
    }

    private function attendanceSummary(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getAttendanceSummaryData($filters);

        $avgAttendance = $rows->avg(fn ($r) => $r->attendanceRate ?? 0);
        $avgTardiness = $rows->avg(fn ($r) => $r->tardinessRate ?? 0);

        return new ReportPreviewResult(
            title: 'Resumen Global de Asistencia',
            description: 'Métrica consolidada de asistencia: ausencias, tardanzas, permisos y vacaciones por agente.',
            rows: $rows,
            columns: [
                ['label' => 'Entidad', 'key' => 'entityName'],
                ['label' => 'Tipo', 'key' => 'entityType'],
                ['label' => 'Días Programados', 'key' => 'totalScheduledDays'],
                ['label' => 'Ausencias', 'key' => 'totalAbsences'],
                ['label' => 'Tardanzas', 'key' => 'totalTardiness'],
                ['label' => 'Permisos', 'key' => 'totalLeaves'],
                ['label' => 'Vacaciones', 'key' => 'totalVacationDays'],
                ['label' => '% Asistencia', 'key' => 'attendanceRate'],
            ],
            summary: [
                ['label' => '% Asistencia Promedio', 'value' => round($avgAttendance ?? 0, 1).'%', 'icon' => 'check-circle'],
                ['label' => '% Tardanza Promedio', 'value' => round($avgTardiness ?? 0, 1).'%', 'icon' => 'exclamation-triangle'],
                ['label' => 'Total Registros', 'value' => (string) $rows->count(), 'icon' => 'clipboard-document-list'],
            ],
        );
    }

    private function intradayActivities(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getIntradayActivitiesData($filters);

        $productiveMinutes = $rows->where('isProductive', true)->sum(fn ($r) => $r->totalMinutes ?? 0);
        $nonProductiveMinutes = $rows->where('isProductive', false)->sum(fn ($r) => $r->totalMinutes ?? 0);
        $uniqueEmployees = $rows->pluck('employeeId')->unique()->count();

        return new ReportPreviewResult(
            title: 'Actividades Intradía',
            description: 'Actividades no telefónicas ejecutadas por el agente durante la jornada.',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Fecha', 'key' => 'date'],
                ['label' => 'Actividad', 'key' => 'activityName'],
                ['label' => 'Inicio', 'key' => 'startTime'],
                ['label' => 'Fin', 'key' => 'endTime'],
                ['label' => 'Minutos', 'key' => 'totalMinutes'],
                ['label' => 'Productivo', 'key' => 'isProductive'],
            ],
            summary: [
                ['label' => 'Registros', 'value' => (string) $rows->count(), 'icon' => 'clipboard-document-list'],
                ['label' => 'Empleados', 'value' => (string) $uniqueEmployees, 'icon' => 'users'],
                ['label' => 'T. Productivo', 'value' => $this->formatDuration($productiveMinutes), 'icon' => 'check-circle'],
                ['label' => 'T. No Productivo', 'value' => $this->formatDuration($nonProductiveMinutes), 'icon' => 'x-circle'],
            ],
        );
    }

    private function periodActivities(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getPeriodActivitiesData($filters);

        $productiveMinutes = $rows->where('isProductive', true)->sum(fn ($r) => $r->totalMinutes ?? 0);
        $nonProductiveMinutes = $rows->where('isProductive', false)->sum(fn ($r) => $r->totalMinutes ?? 0);

        return new ReportPreviewResult(
            title: 'Actividades por Período',
            description: 'Horas acumuladas por tipo de actividad en el rango de fechas seleccionado.',
            rows: $rows,
            columns: [
                ['label' => 'Entidad', 'key' => 'entityName'],
                ['label' => 'Tipo', 'key' => 'entityType'],
                ['label' => 'Actividad', 'key' => 'activityName'],
                ['label' => 'Total Minutos', 'key' => 'totalMinutes'],
                ['label' => 'Productivo', 'key' => 'isProductive'],
            ],
            summary: [
                ['label' => 'Registros', 'value' => (string) $rows->count(), 'icon' => 'clipboard-document-list'],
                ['label' => 'T. Productivo', 'value' => $this->formatDuration($productiveMinutes), 'icon' => 'check-circle'],
                ['label' => 'T. No Productivo', 'value' => $this->formatDuration($nonProductiveMinutes), 'icon' => 'x-circle'],
            ],
        );
    }

    private function volumeDetail(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getVolumeDetailData($filters);

        $totalReceived = $rows->sum(fn ($r) => $r->received ?? 0);
        $totalHandled = $rows->sum(fn ($r) => $r->handled ?? 0);
        $totalAbandoned = $rows->sum(fn ($r) => $r->abandoned ?? 0);
        $weightedSla = $this->weightedAverage($rows, 'slaPercentage', 'received');

        return new ReportPreviewResult(
            title: 'Volumen por Cola',
            description: 'Métricas de llamadas por cola y fecha: ofrecidas, atendidas, abandonadas, AHT, ASA y SLA.',
            rows: $rows,
            columns: [
                ['label' => 'Cola', 'key' => 'queueName'],
                ['label' => 'Fecha', 'key' => 'date'],
                ['label' => 'Ofrecidas', 'key' => 'received'],
                ['label' => 'Atendidas', 'key' => 'handled'],
                ['label' => 'Abandonadas', 'key' => 'abandoned'],
                ['label' => '% Abandono', 'key' => 'abandonmentRate'],
                ['label' => 'AHT', 'key' => 'aht'],
                ['label' => 'ASA', 'key' => 'asa'],
                ['label' => 'Espera Máx', 'key' => 'maxWaitTime'],
                ['label' => 'Abandono Prom', 'key' => 'avgAbandonTime'],
                ['label' => 'SLA', 'key' => 'slaPercentage'],
            ],
            summary: [
                ['label' => 'Total Ofrecidas', 'value' => (string) $totalReceived, 'icon' => 'phone'],
                ['label' => 'Atendidas', 'value' => (string) $totalHandled, 'icon' => 'phone-arrow-up-right'],
                ['label' => 'Abandonadas', 'value' => (string) $totalAbandoned, 'icon' => 'phone-x-mark'],
                ['label' => 'SLA Ponderado', 'value' => round($weightedSla, 1).'%', 'icon' => 'chart-bar'],
            ],
        );
    }

    private function volumeInterval(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getVolumeByIntervalData($filters);

        $totalOffered = $rows->sum(fn ($r) => $r->offered ?? 0);
        $totalHandled = $rows->sum(fn ($r) => $r->handled ?? 0);
        $totalAbandoned = $rows->sum(fn ($r) => $r->abandoned ?? 0);

        $chartRows = $rows
            ->groupBy('interval')
            ->map(fn (Collection $group, string $interval): array => [
                'interval' => $interval,
                'offered' => (int) $group->sum('offered'),
                'handled' => (int) $group->sum('handled'),
                'abandoned' => (int) $group->sum('abandoned'),
            ])
            ->sortKeys()
            ->values();

        $peakInterval = $chartRows->sortByDesc('offered')->first();

        $chartData = [
            'categories' => $chartRows->pluck('interval')->values()->toArray(),
            'series' => [
                ['name' => 'Ofrecidas', 'data' => $chartRows->pluck('offered')->values()->toArray()],
                ['name' => 'Atendidas', 'data' => $chartRows->pluck('handled')->values()->toArray()],
                ['name' => 'Abandonadas', 'data' => $chartRows->pluck('abandoned')->values()->toArray()],
            ],
        ];

        return new ReportPreviewResult(
            title: 'Volumen por Intervalo',
            description: 'Volumen de llamadas segmentado en intervalos fijos de 30 minutos.',
            rows: $rows,
            columns: [
                ['label' => 'Intervalo', 'key' => 'interval'],
                ['label' => 'Ofrecidas', 'key' => 'offered'],
                ['label' => 'Atendidas', 'key' => 'handled'],
                ['label' => 'Abandonadas', 'key' => 'abandoned'],
                ['label' => '% Abandono', 'key' => 'abandonmentRate'],
                ['label' => 'AHT', 'key' => 'aht'],
                ['label' => 'ASA', 'key' => 'asa'],
            ],
            summary: [
                ['label' => 'Total Ofrecidas', 'value' => (string) $totalOffered, 'icon' => 'phone'],
                ['label' => 'Atendidas', 'value' => (string) $totalHandled, 'icon' => 'phone-arrow-up-right'],
                ['label' => 'Abandonadas', 'value' => (string) $totalAbandoned, 'icon' => 'phone-x-mark'],
                ['label' => 'Pico', 'value' => data_get($peakInterval, 'interval', '—'), 'icon' => 'arrow-trending-up'],
            ],
            chartConfig: [
                'type' => 'bar',
                'data' => $chartData,
            ],
        );
    }

    private function volumeSummary(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getVolumeSummaryData($filters);

        $totalReceived = $rows->sum(fn ($r) => $r->received ?? 0);
        $totalHandled = $rows->sum(fn ($r) => $r->handled ?? 0);
        $totalAbandoned = $rows->sum(fn ($r) => $r->abandoned ?? 0);
        $weightedSla = $this->weightedAverage($rows, 'slaPercentage', 'received');

        return new ReportPreviewResult(
            title: 'Volumen Consolidado',
            description: 'Resumen de tráfico telefónico agregado por cola en el período.',
            rows: $rows,
            columns: [
                ['label' => 'Cola', 'key' => 'queueName'],
                ['label' => 'Ofrecidas', 'key' => 'received'],
                ['label' => 'Atendidas', 'key' => 'handled'],
                ['label' => 'Abandonadas', 'key' => 'abandoned'],
                ['label' => '% Abandono', 'key' => 'abandonmentRate'],
                ['label' => 'AHT', 'key' => 'aht'],
                ['label' => 'ASA', 'key' => 'asa'],
                ['label' => 'SLA', 'key' => 'slaPercentage'],
            ],
            summary: [
                ['label' => 'Total Ofrecidas', 'value' => (string) $totalReceived, 'icon' => 'phone'],
                ['label' => 'Atendidas', 'value' => (string) $totalHandled, 'icon' => 'phone-arrow-up-right'],
                ['label' => 'Abandonadas', 'value' => (string) $totalAbandoned, 'icon' => 'phone-x-mark'],
                ['label' => 'SLA Ponderado', 'value' => round($weightedSla, 1).'%', 'icon' => 'chart-bar'],
            ],
        );
    }

    private function agentPerformance(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getAgentPerformanceData($filters);

        $avgCalls = $rows->avg(fn ($r) => $r->callsHandled ?? 0);
        $weightedAht = $this->weightedAverage($rows, 'aht', 'callsHandled');
        $occupancyWeight = $rows->sum(fn ($r): float => (float) $r->talkTime + (float) $r->readyTime + (float) $r->acwTime);
        $weightedOccupancy = $occupancyWeight > 0
            ? $rows->sum(fn ($r): float => (float) $r->occupancy * ((float) $r->talkTime + (float) $r->readyTime + (float) $r->acwTime)) / $occupancyWeight
            : 0.0;

        return new ReportPreviewResult(
            title: 'Desempeño por Agente',
            description: 'KPIs individuales: llamadas atendidas, AHT, ocupación, talk time, disponible y ACW.',
            rows: $rows,
            columns: [
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Llamadas', 'key' => 'callsHandled'],
                ['label' => 'AHT', 'key' => 'aht'],
                ['label' => 'Ocupación', 'key' => 'occupancy'],
                ['label' => 'T. Hablado', 'key' => 'talkTime'],
                ['label' => 'Disponible', 'key' => 'readyTime'],
                ['label' => 'ACW', 'key' => 'acwTime'],
            ],
            summary: [
                ['label' => 'Agentes', 'value' => (string) $rows->count(), 'icon' => 'users'],
                ['label' => 'Prom. Llamadas', 'value' => round($avgCalls ?? 0, 1).'', 'icon' => 'phone'],
                ['label' => 'AHT Ponderado', 'value' => round($weightedAht, 1).'s', 'icon' => 'clock'],
                ['label' => 'Ocupación Ponderada', 'value' => round($weightedOccupancy, 1).'%', 'icon' => 'chart-bar'],
            ],
        );
    }

    private function teamPerformance(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getTeamPerformanceData($filters);

        $weightedAht = $this->weightedAverage($rows, 'avgAht', 'totalCalls');
        $avgOccupancy = $rows->avg(fn ($r) => $r->avgOccupancy ?? 0);
        $avgAdherence = $rows->avg(fn ($r) => $r->avgAdherence ?? 0);
        $totalCalls = $rows->sum(fn ($r) => $r->totalCalls ?? 0);

        return new ReportPreviewResult(
            title: 'Desempeño por Equipo',
            description: 'Métricas agregadas por equipo: llamadas, AHT promedio, ocupación y adherencia.',
            rows: $rows,
            columns: [
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Agentes', 'key' => 'agentCount'],
                ['label' => 'Total Llamadas', 'key' => 'totalCalls'],
                ['label' => 'AHT Promedio', 'key' => 'avgAht'],
                ['label' => 'Ocupación', 'key' => 'avgOccupancy'],
                ['label' => 'Adherencia', 'key' => 'avgAdherence'],
            ],
            summary: [
                ['label' => 'Equipos', 'value' => (string) $rows->count(), 'icon' => 'building-office'],
                ['label' => 'Total Llamadas', 'value' => (string) $totalCalls, 'icon' => 'phone'],
                ['label' => 'AHT Ponderado', 'value' => round($weightedAht, 1).'s', 'icon' => 'clock'],
                ['label' => 'Ocupación Prom.', 'value' => round($avgOccupancy ?? 0, 1).'%', 'icon' => 'chart-bar'],
                ['label' => 'Adherencia Prom.', 'value' => round($avgAdherence ?? 0, 1).'%', 'icon' => 'check-circle'],
            ],
        );
    }

    private function ranking(ReportFilterDTO $filters): ReportPreviewResult
    {
        $rows = $this->repository->getRankingData($filters);

        $avgScore = $rows->avg(fn ($r) => $r->score ?? 0);
        $topAgent = $rows->first();
        $totalAgents = $rows->count();

        return new ReportPreviewResult(
            title: 'Ranking de Agentes',
            description: 'Agentes ordenados por score compuesto (50% llamadas + 30% AHT inverso + 20% ocupación).',
            rows: $rows,
            columns: [
                ['label' => '#', 'key' => 'position'],
                ['label' => 'Empleado', 'key' => 'employeeName'],
                ['label' => 'Número', 'key' => 'employeeNumber'],
                ['label' => 'Equipo', 'key' => 'teamName'],
                ['label' => 'Llamadas', 'key' => 'callsHandled'],
                ['label' => 'AHT', 'key' => 'aht'],
                ['label' => 'Ocupación', 'key' => 'occupancy'],
                ['label' => 'Adherencia', 'key' => 'adherence'],
                ['label' => 'Score', 'key' => 'score'],
            ],
            summary: [
                ['label' => 'Agentes', 'value' => (string) $totalAgents, 'icon' => 'users'],
                ['label' => 'Score Prom.', 'value' => round($avgScore ?? 0, 1), 'icon' => 'chart-bar'],
                ['label' => 'Top', 'value' => $topAgent?->employeeName ?? '—', 'icon' => 'trophy'],
            ],
        );
    }

    private function formatDuration(int $totalMinutes): string
    {
        if ($totalMinutes <= 0) {
            return '0 min';
        }

        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0) {
            return "{$hours}h {$minutes}min";
        }

        return "{$minutes} min";
    }

    /**
     * Promedio ponderado para indicadores que no deben promediarse por fila.
     */
    private function weightedAverage(Collection $rows, string $valueKey, string $weightKey): float
    {
        $totalWeight = $rows->sum(fn ($row): float => (float) data_get($row, $weightKey, 0));

        if ($totalWeight <= 0) {
            return 0.0;
        }

        $weightedSum = $rows->sum(
            fn ($row): float => (float) data_get($row, $valueKey, 0) * (float) data_get($row, $weightKey, 0),
        );

        return $weightedSum / $totalWeight;
    }
}
