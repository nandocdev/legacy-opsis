<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Actions;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\PersonnelModule\Models\DisciplinaryCase;
use App\Modules\PersonnelModule\Models\JatsPanel;
use App\Modules\PersonnelModule\Models\KinshipDeclaration;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Designación JATS RIP Arts. 139-142: 5 miembros, 15d hábiles, 6+2 meses, sin sanción ni parentesco 4º/2º.
 */
final class DesignateJatsAction
{
    /**
     * @param  array<int>  $memberEmployeeIds
     */
    public function execute(string $caseId, array $memberEmployeeIds, string $complaintAt): JatsPanel
    {
        return DB::transaction(function () use ($caseId, $memberEmployeeIds, $complaintAt) {
            $case = DisciplinaryCase::lockForUpdate()->findOrFail($caseId);

            if (count($memberEmployeeIds) !== 5) {
                throw new AttendanceRuleException('JATS exige 5 miembros (Art. 139).');
            }

            $complaint = Carbon::parse($complaintAt);
            if ($complaint->diffInWeekdays(now()) > 15) {
                throw new AttendanceRuleException('Designación fuera de 15 días hábiles (Art. 139).');
            }

            // Sin sanción previa.
            $withSanction = DisciplinaryCase::whereIn('employee_id', $memberEmployeeIds)
                ->where('in_record', true)
                ->where('status', 'firm')
                ->exists();

            if ($withSanction) {
                throw new AttendanceRuleException('Miembro con sanción previa (Art. 141).');
            }

            // Sin parentesco entre sí ni con investigado (4º/2º).
            $all = array_merge($memberEmployeeIds, [$case->employee_id]);
            $kinship = KinshipDeclaration::whereIn('declarant_employee_id', $all)
                ->whereIn('related_employee_id', $all)
                ->where(function ($q): void {
                    $q->where(function ($qq): void {
                        $qq->where('relationship_type', 'consanguinidad')->where('degree', '<=', 4);
                    })->orWhere(function ($qq): void {
                        $qq->where('relationship_type', 'afinidad')->where('degree', '<=', 2);
                    });
                })->exists();

            if ($kinship) {
                throw new AttendanceRuleException('Parentesco incompatible JATS (Art. 142).');
            }

            $designated = now();

            return JatsPanel::create([
                'case_id' => $case->id,
                'member_employee_ids' => array_values($memberEmployeeIds),
                'designated_at' => $designated->toDateString(),
                'expires_at' => $designated->copy()->addMonths(6)->toDateString(),
                'status' => 'active',
            ]);
        });
    }
}
