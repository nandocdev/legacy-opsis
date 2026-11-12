<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\DTOs;

/**
 * Datos de entrada validados para transferir un empleado a un equipo.
 *
 * `teamId = null` significa dejar al empleado sin equipo (desasignación).
 */
readonly class TransferEmployeeToTeamDTO
{
    public function __construct(
        public int $employeeId,
        public ?int $teamId,
        public string $joinedAt,
        public ?string $leftAt = null,
        public ?string $reason = null,
    ) {}

    /**
     * Construye el DTO desde un array validado.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            employeeId: $data['employee_id'],
            teamId: $data['team_id'] ?? null,
            joinedAt: $data['joined_at'] ?? now()->format('Y-m-d'),
            leftAt: $data['left_at'] ?? null,
            reason: $data['reason'] ?? null,
        );
    }

    /**
     * Reglas de validación del DTO.
     *
     * Pensadas para callers sin FormRequest (Livewire, jobs, tinker):
     * el action asume datos ya validados con estas reglas.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'joined_at' => ['required', 'date', 'before_or_equal:today'],
            'left_at' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'employee_id' => 'empleado',
            'team_id' => 'equipo',
            'joined_at' => 'fecha de ingreso',
            'left_at' => 'fecha de salida',
            'reason' => 'motivo',
        ];
    }
}
