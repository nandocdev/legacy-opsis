<?php

declare(strict_types=1);

namespace App\Modules\OperationsModule\DTOs;

use App\Shared\DTOs\Operations\AgentStateBreakdownDTO;

/**
 * Resumen diario de un operador para la vista `/operations/reporte-diario`.
 *
 * Los valores nulos representan información no disponible (por ejemplo, sin
 * marcas de entrada o adherencia no consolidada) y nunca deben presentarse como cero.
 */
final readonly class DailyOperatorSnapshotDTO
{
    /**
     * @param  array<int, array<string, mixed>>  $queuePerformance
     * @param  array<int, array<string, string>>  $intradayEvents
     * @param  array<int, array<string, mixed>>  $exceptions
     */
    public function __construct(
        public int $employeeId,
        public string $fullName,
        public ?string $teamName,
        public ?string $positionName,
        public ?string $username,
        public string $scheduledEntry,
        public ?string $scheduledEnd,
        public ?string $realtimeEntry,
        public ?string $scheduledLunch,
        public int $lunchDurationMinutes,
        public ?string $scheduledBreak,
        public int $breakDurationMinutes,
        public int $realtimeLunchSeconds,
        public int $realtimeBreakSeconds,
        public string $currentState,
        public ?string $reasonCode,
        public bool $isToday,
        public bool $isConnected,
        public bool $hasSchedule,
        public bool $hasActivity,
        public bool $hasTelemetry,
        public bool $dataIncomplete,
        public int $loggedInSeconds,
        public int $talkSeconds,
        public int $readySeconds,
        public int $notReadySeconds,
        public int $workSeconds,
        public int $callsOffered,
        public int $callsHandled,
        public int $callsAbandoned,
        public int $handlingSeconds,
        public ?float $ahtSeconds,
        public float $occupancyPct,
        public float $productivityPct,
        public ?float $adherencePct,
        public ?int $entryDiffMinutes,
        public int $lateMinutes,
        public bool $isLate,
        public AgentStateBreakdownDTO $stateBreakdown,
        public array $queuePerformance,
        public array $intradayEvents,
        public array $exceptions,
    ) {}

    public function hasExceptions(): bool
    {
        return $this->exceptions !== [];
    }

    public function hasIncident(): bool
    {
        return $this->isLate || $this->hasExceptions() || $this->dataIncomplete;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'full_name' => $this->fullName,
            'team_name' => $this->teamName,
            'position_name' => $this->positionName,
            'username' => $this->username,
            'scheduled_entry' => $this->scheduledEntry,
            'scheduled_end' => $this->scheduledEnd,
            'realtime_entry' => $this->realtimeEntry,
            'scheduled_lunch' => $this->scheduledLunch,
            'lunch_duration' => $this->lunchDurationMinutes,
            'scheduled_break' => $this->scheduledBreak,
            'break_duration' => $this->breakDurationMinutes,
            'realtime_lunch_seconds' => $this->realtimeLunchSeconds,
            'realtime_break_seconds' => $this->realtimeBreakSeconds,
            'current_state' => $this->currentState,
            'reason_code' => $this->reasonCode,
            'is_today' => $this->isToday,
            'is_connected' => $this->isConnected,
            'has_schedule' => $this->hasSchedule,
            'has_activity' => $this->hasActivity,
            'has_telemetry' => $this->hasTelemetry,
            'data_incomplete' => $this->dataIncomplete,
            'logged_in_seconds' => $this->loggedInSeconds,
            'talk_seconds' => $this->talkSeconds,
            'ready_seconds' => $this->readySeconds,
            'not_ready_seconds' => $this->notReadySeconds,
            'work_seconds' => $this->workSeconds,
            'calls_total' => $this->callsOffered,
            'calls_offered' => $this->callsOffered,
            'calls_handled' => $this->callsHandled,
            'calls_abandoned' => $this->callsAbandoned,
            'handling_seconds' => $this->handlingSeconds,
            'aht_seconds' => $this->ahtSeconds,
            'occupancy_pct' => $this->occupancyPct,
            'productivity_pct' => $this->productivityPct,
            'adherence_pct' => $this->adherencePct,
            'entry_diff_minutes' => $this->entryDiffMinutes,
            'late_minutes' => $this->lateMinutes,
            'is_late' => $this->isLate,
            'has_incident' => $this->hasIncident(),
            'has_exceptions' => $this->hasExceptions(),
            'exceptions_count' => count($this->exceptions),
            'queue_performance' => $this->queuePerformance,
            'intraday_events' => $this->intradayEvents,
            'exceptions' => $this->exceptions,
        ];
    }
}
