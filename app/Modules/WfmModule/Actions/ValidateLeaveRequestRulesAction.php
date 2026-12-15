<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\SickLeaveLedger;
use Carbon\CarbonInterface;

/**
 * Validador normativo RIP Arts. 14, 17-20, 53-65.
 * Reutiliza saldo cuatrimestral existente (RequestLeave/LeaveManagement) y catálogo AbsenceReasonCode.
 *
 * Contexto opcional: ['kinship_group' => 1|2|3, 'is_first_marriage' => bool, 'dg_exception' => bool]
 * - kinship_group 1: cónyuge/padres/hijos (duelo 5d); 2: abuelos/hermanos/nietos (3d); 3: resto (1d).
 */
final class ValidateLeaveRequestRulesAction
{
    /**
     * @param  array{kinship_group?: int, is_first_marriage?: bool, dg_exception?: bool}  $context
     */
    public function execute(CreateLeaveRequestDTO $dto, array $context = []): void
    {
        $type = strtolower($dto->type);

        // Alias legacy inglés.
        if ($type === 'compensatory') {
            $type = 'compensatorio';
        }

        // Tipos legacy existentes: se mantienen, solo se verifica saldo cuatrimestral.
        if ($type === 'cuatrimestral') {
            $this->assertCuatrimestralBalance($dto);

            return;
        }

        if ($type === 'compensatorio') {
            return;
        }

        match ($type) {
            'enfermedad_no_profesional', 'enfermedad', 'sick' => $this->assertSickBalance($dto),
            'duelo', 'bereavement' => $this->assertBereavement($dto, (int) ($context['kinship_group'] ?? 1)),
            'matrimonio', 'marriage' => $this->assertMarriage($dto, $context),
            'paternidad', 'paternity' => $this->assertBusinessDaysMax($dto, 3, 'Paternidad máxima 3 días hábiles (Art. 14.8).'),
            'permiso_jefe', 'personal' => $this->assertBossPermit($dto),
            'gremial', 'union' => $this->assertNoticeDays($dto, 5, $context, 'Permiso gremial exige preaviso ≥5 días hábiles (Art. 19).'),
            'extraordinaria', 'estudio', 'study', 'tesis', 'congreso' => $this->assertNoticeDays($dto, 30, $context, 'Licencia exige preaviso ≥30 días (Art. 54), salvo excepción DG.'),
            'cita_medica', 'citacion', 'medical_appointment' => $this->assertSameDayHours($dto),
            default => null,
        };
    }

    private function assertCuatrimestralBalance(CreateLeaveRequestDTO $dto): void
    {
        $month = (int) $dto->startTime->month;
        $quadStartMonth = (int) (floor(($month - 1) / 4) * 4 + 1);
        $start = $dto->startTime->copy()->startOfYear()->addMonths($quadStartMonth - 1)->startOfDay();
        $end = $start->copy()->addMonths(4)->subDay()->endOfDay();

        $used = LeaveRequest::where('employee_id', $dto->employeeId)
            ->where('type', 'cuatrimestral')
            ->whereIn('status', ['pending', 'approved'])
            ->whereBetween('start_time', [$start, $end])
            ->sum('minutes');

        if ($used + $dto->minutes > 480) {
            throw new AttendanceRuleException('Permiso de jefe excede 8h cuatrimestrales (Art. 18).');
        }
    }

    private function assertSickBalance(CreateLeaveRequestDTO $dto): void
    {
        $days = max(1, (int) ceil($dto->minutes / 480));
        $ledger = SickLeaveLedger::where('employee_id', $dto->employeeId)
            ->where('year', (int) $dto->startTime->year)
            ->first();

        if (! $ledger || $ledger->balance_days < $days) {
            throw new AttendanceRuleException('Fondo de enfermedad insuficiente; se exige certificado médico (Arts. 16/55).');
        }
    }

    private function assertBereavement(CreateLeaveRequestDTO $dto, int $group): void
    {
        $max = match ($group) {
            1 => 5,
            2 => 3,
            default => 1,
        };

        $this->assertBusinessDaysMax($dto, $max, "Duelo grupo {$group}: máximo {$max} días hábiles (Art. 14.4-6).");
    }

    private function assertMarriage(CreateLeaveRequestDTO $dto, array $context): void
    {
        $this->assertBusinessDaysMax($dto, 5, 'Matrimonio máximo 5 días hábiles por una sola vez (Art. 14.7).');

        $prior = LeaveRequest::where('employee_id', $dto->employeeId)
            ->whereIn('type', ['matrimonio', 'marriage'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($prior && ($context['is_first_marriage'] ?? true) === true) {
            // Si ya existe una previa aprobada/pendiente, se presume segunda solicitud.
            throw new AttendanceRuleException('Licencia de matrimonio solo por una vez (Art. 14.7).');
        }

        $this->assertNoticeDays($dto, 15, $context, 'Matrimonio exige aviso ≥15 días hábiles (Art. 14.7).');
    }

    private function assertBossPermit(CreateLeaveRequestDTO $dto): void
    {
        if ($dto->minutes > 480) {
            throw new AttendanceRuleException('Permiso de jefe máximo 8h cada 4 meses (Art. 18).');
        }
    }

    /**
     * @param  array{dg_exception?: bool}  $context
     */
    private function assertNoticeDays(CreateLeaveRequestDTO $dto, int $minBusinessDays, array $context, string $message): void
    {
        if (($context['dg_exception'] ?? false) === true) {
            return;
        }

        $now = now();
        $diff = $this->businessDaysBetween($now, $dto->startTime);

        if ($diff < $minBusinessDays) {
            throw new AttendanceRuleException($message);
        }
    }

    private function assertBusinessDaysMax(CreateLeaveRequestDTO $dto, int $max, string $message): void
    {
        $days = $this->businessDaysBetween($dto->startTime, $dto->endTime) + 1;

        if ($days > $max) {
            throw new AttendanceRuleException($message);
        }
    }

    private function assertSameDayHours(CreateLeaveRequestDTO $dto): void
    {
        if ($dto->minutes <= 0 || $dto->minutes > 480) {
            throw new AttendanceRuleException('Permiso por horas inválido (Arts. 17/20).');
        }
    }

    private function businessDaysBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        if ($to->lessThan($from)) {
            return 0;
        }

        // Aproximación lun-vie; calendario de feriados nacionales pendiente.
        return (int) $from->copy()->startOfDay()->diffInWeekdays($to->copy()->startOfDay());
    }

    public static function sickMaxYearly(): float
    {
        return (float) (OperationalSetting::where('key', 'rip.sick_max_yearly')->value('value') ?? 15);
    }
}
