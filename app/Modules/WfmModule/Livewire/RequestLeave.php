<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\OperationsModule\Exceptions\AttendanceRuleException;
use App\Modules\WfmModule\Actions\CreateLeaveRequestAction;
use App\Modules\WfmModule\DTOs\CreateLeaveRequestDTO;
use App\Modules\WfmModule\DTOs\LeavePeriodDTO;
use App\Modules\WfmModule\Livewire\Forms\LeaveRequestForm;
use App\Modules\WfmModule\Models\LeaveRequest;
use App\Modules\WfmModule\Services\LeavePeriodResolver;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class RequestLeave extends Component
{
    public LeaveRequestForm $form;

    public int $availableMinutes = 0;

    public int $usedMinutes = 0;

    public bool $showConfirmation = false;

    public function mount($type = 'cuatrimestral')
    {
        $this->form->type = $type;
        $this->form->date = now()->format('Y-m-d');
        $this->calculateBalance();
    }

    public function updatedFormType()
    {
        $this->calculateBalance();
    }

    public function updated(): void
    {
        $this->showConfirmation = false;
    }

    public function calculateBalance()
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return;
        }

        if ($this->form->type === 'cuatrimestral') {
            $period = $this->getCuatrimestrePeriod();

            $this->usedMinutes = LeaveRequest::where('employee_id', $employee->id)
                ->where('type', 'cuatrimestral')
                ->whereIn('status', ['pending', 'approved'])
                ->whereBetween('start_time', [$period['start'], $period['end']])
                ->sum('minutes');

            $this->availableMinutes = max(0, 480 - $this->usedMinutes);
        } else {
            // Lógica para Compensatorio (Por ahora permitimos, en futuro consultar bolsa de horas extra)
            // Supongamos que por ahora no hay límite estricto o es manual
            $this->availableMinutes = 9999;
            $this->usedMinutes = 0;
        }
    }

    public function remainingAfterRequest(): int
    {
        if ($this->form->type !== 'cuatrimestral') {
            return 9999;
        }

        $requested = $this->computeRequestedMinutes();
        if ($requested === null) {
            return $this->availableMinutes;
        }

        return $this->availableMinutes - $requested;
    }

    private function computeRequestedMinutes(): ?int
    {
        return $this->resolvePeriod()?->minutes;
    }

    private function resolvePeriod(): ?LeavePeriodDTO
    {
        if (! $this->form->date || ! Auth::check()) {
            return null;
        }

        if (! $this->form->isFullDay && (! $this->form->startTime || ! $this->form->endTime)) {
            return null;
        }

        return app(LeavePeriodResolver::class)->resolve(
            date: $this->form->date,
            isFullDay: $this->form->isFullDay,
            startTime: $this->form->startTime,
            endTime: $this->form->endTime
        );
    }

    public function requestConfirmation(): void
    {
        $this->showConfirmation = $this->validatedPeriod() !== null;
    }

    public function cancelSubmission(): void
    {
        $this->showConfirmation = false;
    }

    public function confirmationMessage(): string
    {
        $period = $this->resolvePeriod();
        if (! $period) {
            return '';
        }

        return sprintf(
            'Se está solicitando un permiso %s de %s horas para el día %s',
            $this->typeLabel(),
            $period->hoursLabel(),
            $period->start->format('d/m/Y')
        );
    }

    public function typeLabel(): string
    {
        return match ($this->form->type) {
            'cuatrimestral' => 'Cuatrimestral',
            'compensatorio', 'compensatory' => 'Compensatorio',
            'vacation', 'vacaciones' => 'Vacaciones (RIP)',
            'enfermedad_no_profesional' => 'Enfermedad no profesional',
            'duelo' => 'Duelo',
            'matrimonio' => 'Matrimonio',
            'paternidad' => 'Paternidad',
            'cita_medica' => 'Cita médica / Citación',
            'gremial' => 'Gremial',
            'extraordinaria' => 'Licencia extraordinaria',
            'estudio', 'tesis' => 'Estudio / Tesis',
            default => $this->form->type,
        };
    }

    private function validatedPeriod(): ?LeavePeriodDTO
    {
        $this->form->validate();

        $employee = Auth::user()?->employee;
        if (! $employee) {
            return null;
        }

        $period = $this->resolvePeriod();
        if (! $period) {
            return null;
        }

        if ($this->form->type === 'cuatrimestral' && $period->minutes > $this->availableMinutes) {
            $hours = round($this->availableMinutes / 60, 1);
            $this->addError('general', "No tienes suficiente saldo cuatrimestral. Saldo restante: {$hours} horas.");

            return null;
        }

        if ($period->minutes <= 0) {
            $this->addError('form.endTime', 'La hora de fin debe ser posterior a la de inicio.');

            return null;
        }

        $overlapping = LeaveRequest::where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($period) {
                $q->whereBetween('start_time', [$period->start, $period->end])
                    ->orWhereBetween('end_time', [$period->start, $period->end])
                    ->orWhere(function ($q) use ($period) {
                        $q->where('start_time', '<=', $period->start)
                            ->where('end_time', '>=', $period->end);
                    });
            })
            ->exists();

        if ($overlapping) {
            $this->addError('form.date', 'Ya existe una solicitud de permiso que se solapa con el horario seleccionado.');

            return null;
        }

        return $period;
    }

    public function submit(CreateLeaveRequestAction $action)
    {
        $period = $this->validatedPeriod();
        if (! $period) {
            return;
        }

        $employee = Auth::user()->employee;

        $dto = new CreateLeaveRequestDTO(
            employeeId: (int) $employee->id,
            type: $this->form->type,
            startTime: $period->start,
            endTime: $period->end,
            minutes: $period->minutes,
            reason: $this->form->reason
        );

        try {
            $action->execute($dto, (int) auth()->id());
        } catch (AttendanceRuleException $e) {
            $this->addError('general', $e->getMessage());

            return;
        }

        $this->showConfirmation = false;

        $typeLabel = $this->form->type === 'cuatrimestral' ? 'cuatrimestral' : 'compensatorio';
        \Flux::toast("Solicitud de permiso {$typeLabel} enviada al jefe inmediato.");

        $this->redirect(route('schedules.leave-history'), navigate: true);
    }

    private function getCuatrimestrePeriod(): array
    {
        $month = (int) now()->month;
        $quadStartMonth = (int) (floor(($month - 1) / 4) * 4 + 1);
        $start = now()->startOfYear()->addMonths($quadStartMonth - 1);
        $end = $start->copy()->addMonths(4)->subDay()->endOfDay();

        return ['start' => $start, 'end' => $end];
    }

    public function render()
    {
        return view('wfm::livewire.request-leave')->layout('layouts.app');
    }
}
