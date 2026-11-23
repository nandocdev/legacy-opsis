<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Telemetry;

use Illuminate\Support\Collection;

interface TelemetryRealtimeRepositoryInterface
{
    public function getRealtimeStates(?array $employeeIds = null): Collection;

    public function getLatestUpdate(): ?string;

    /**
     * @return Collection<int, string>
     */
    public function getDistinctReasonCodes(): Collection;

    public function getAgentHistory(int $employeeId, string $date, int $limit = 10): Collection;

    /**
     * @return Collection<string, int>
     */
    public function getQueueAhtGoals(): Collection;

    /**
     * @return Collection<int, array>
     */
    public function getAllQueues(): Collection;

    /**
     * @return Collection<int, array>
     */
    public function getQueueStats(int $limit = 6): Collection;

    /**
     * @return Collection<int, object>
     */
    public function getCsqRealtimeStats(): Collection;

    /**
     * @return Collection<int, string>
     */
    public function getCallTrends(string $from, string $to): Collection;

    /**
     * @return array<string, int>
     */
    public function getStateDistribution(?array $employeeIds = null): array;

    /**
     * @return Collection<int, object>
     */
    public function getBatchStateTransitions(array $employeeIds, string $date): Collection;

    /**
     * @param  int[]|null  $employeeIds
     * @return object{total: int, handled: int}
     */
    public function getCallStatsForDate(string $date, ?array $employeeIds = null): object;

    /**
     * Estadísticas de llamadas por empleado para una fecha.
     *
     * @param  int[]  $employeeIds
     * @return Collection<int, object{employee_id: int, total: int, handled: int, abandoned: int, handled_talk_seconds: int, handled_hold_seconds: int, handled_work_seconds: int}>
     */
    public function getCallStatsByEmployeeForDate(string $date, array $employeeIds): Collection;

    /**
     * Desempeño por empleado y cola para una fecha.
     *
     * @param  int[]  $employeeIds
     * @return Collection<int, object>
     */
    public function getQueuePerformanceByEmployeeForDate(string $date, array $employeeIds): Collection;

    /**
     * Volumen de llamadas por hora para un conjunto de empleados.
     *
     * @param  int[]  $employeeIds
     * @return Collection<int, object{hour_of_day: int, offered: int, handled: int, abandoned: int}>
     */
    public function getHourlyCallVolumeForDate(string $date, array $employeeIds): Collection;

    public function getAverageServiceLevel(): float;

    /**
     * @return Collection<string, int>
     */
    public function getTalkingAgentsByQueue(array $employeeIds): Collection;

    /**
     * @return array<string, int>
     */
    public function getHistoricalStateDistribution(array $employeeIds, string $date): array;

    /**
     * @return array<string, int>
     */
    public function getCurrentStateDistribution(array $employeeIds): array;

    /**
     * @param  int[]|null  $employeeIds
     * @return Collection<int, object>
     */
    public function getQueuePerformanceReport(string $date, ?array $employeeIds = null): Collection;

    /**
     * @return Collection<string, object>
     */
    public function getCallVolumeByDateRange(string $start, string $end): Collection;
}
