<?php

declare(strict_types=1);

namespace App\Modules\PersonnelModule\Models;

use App\Modules\CoreModule\Models\User;
use App\Modules\GeoModule\Models\Township;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\PersonnelModule\Enums\Gender;
use App\Shared\Contracts\Employees\EmployeeInterface;
use Database\Factories\Modules\PersonnelModule\Models\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Employee extends Model implements EmployeeInterface
{
    use HasFactory, SoftDeletes;

    protected static function newFactory()
    {
        return EmployeeFactory::new();
    }

    protected $fillable = [
        'employee_number', 'username', 'cisco_username', 'first_name', 'last_name', 'email',
        'birth_date', 'gender', 'blood_type', 'phone', 'mobile_phone', 'address',
        'township_id', 'department_id', 'position_id', 'team_id', 'employment_status_id',
        'parent_id', 'user_id', 'hire_date', 'salary', 'is_active', 'is_manager', 'metadata',
        'base_schedule_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'hire_date' => 'date',
        'salary' => 'decimal:2',
        'is_active' => 'boolean',
        'is_manager' => 'boolean',
        'metadata' => 'array',
        'gender' => Gender::class,
    ];

    // Relaciones Fundacionales
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function employmentStatus(): BelongsTo
    {
        return $this->belongsTo(EmploymentStatus::class);
    }

    // Alias para mantener semántica roadmap/status en consultas eager loading
    public function status(): BelongsTo
    {
        return $this->employmentStatus();
    }

    public function organizationalAssignments(): HasMany
    {
        return $this->hasMany(EmployeeOrganizationalAssignment::class);
    }

    public function currentOrganizationalAssignment(): HasOne
    {
        return $this->hasOne(EmployeeOrganizationalAssignment::class)->whereNull('valid_until');
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(EmployeeSupervisor::class, 'employee_id');
    }

    public function currentSupervisor(): HasOne
    {
        return $this->hasOne(EmployeeSupervisor::class, 'employee_id')->whereNull('valid_until');
    }

    public function supervisedEmployees(): HasMany
    {
        return $this->hasMany(EmployeeSupervisor::class, 'supervisor_employee_id')->whereNull('valid_until');
    }

    // Jerarquía Operativa (Adjacency List heredada; consultar employee_supervisors como fuente de verdad).
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'parent_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'parent_id');
    }

    /**
     * Obtiene recursivamente todos los IDs de los subordinados (toda la rama descendente).
     * [PERFORMANCE] Usa CTE recursivo sobre employee_supervisors (fuente de verdad).
     *
     * @return array<int>
     */
    public function getAllSubordinateIds(): array
    {
        $results = DB::select('
            WITH RECURSIVE subordinates_tree AS (
                SELECT employee_id AS id, ARRAY[employee_id] AS visited
                FROM employee_supervisors
                WHERE supervisor_employee_id = ?
                  AND valid_until IS NULL
                UNION ALL
                SELECT es.employee_id AS id, st.visited || es.employee_id
                FROM employee_supervisors es
                INNER JOIN subordinates_tree st ON es.supervisor_employee_id = st.id
                WHERE es.valid_until IS NULL
                  AND NOT (es.employee_id = ANY(st.visited))
            )
            SELECT id FROM subordinates_tree
        ', [$this->id]);

        return array_map(fn ($row) => (int) $row->id, $results);
    }

    /**
     * Verifica si el empleado tiene derechos de coordinación/gestión.
     * Incluye managers, supervisores oficiales y posiciones delegadas (ID 2).
     */
    public function hasCoordinatorRights(): bool
    {
        if ($this->is_manager) {
            return true;
        }

        // Posiciones especiales con visibilidad de coordinador (Operador Asist. Serv. Aseg. II)
        if ($this->position_id === 2) {
            return true;
        }

        // Si es supervisor de algún equipo (supervisor_id en teams apunta a users.id)
        return $this->user_id && Team::where('supervisor_id', $this->user_id)->exists();
    }

    /**
     * Obtiene los IDs de los equipos que este empleado gestiona (directa o indirectamente).
     */
    public function getManagedTeamIds(): array
    {
        // El rol 'chief' ahora tiene visibilidad global de todos los equipos.
        if ($this->user?->hasRole('chief')) {
            return Team::active()->pluck('id')->toArray();
        }

        $myId = $this->id;
        $subordinateIds = $this->getAllSubordinateIds();
        $allIds = array_merge([$myId], $subordinateIds);

        // supervisor_id en teams apunta a users.id, necesitamos mapear employee IDs a user IDs
        $userIds = Employee::whereIn('id', $allIds)->pluck('user_id')->filter()->toArray();

        $teamIds = Team::whereIn('supervisor_id', $userIds)
            ->pluck('id')
            ->toArray();

        // Si tiene derechos de coordinador pero no es supervisor oficial,
        // incluimos su propio equipo para que pueda gestionarlo.
        if ($this->hasCoordinatorRights() && $this->team_id) {
            $teamIds[] = $this->team_id;
        }

        return array_unique($teamIds);
    }

    /**
     * Verifica si el empleado es supervisor de otro (directa o indirectamente).
     */
    public function isSupervisorOf(int $employeeId): bool
    {
        return in_array($employeeId, $this->getAllSubordinateIds());
    }

    // Equipos
    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function currentTeamMember()
    {
        return $this->hasOne(TeamMember::class)->where('is_active', true);
    }

    // Detalles del Empleado
    public function positions(): HasMany
    {
        return $this->hasMany(EmployeePosition::class);
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(EmployeeDependent::class);
    }

    public function diseases(): HasMany
    {
        return $this->hasMany(EmployeeDisease::class);
    }

    public function disabilities(): HasMany
    {
        return $this->hasMany(EmployeeDisability::class);
    }

    public function employeeSkills(): HasMany
    {
        return $this->hasMany(EmployeeSkill::class);
    }

    // Accessors
    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getInitialsAttribute(): string
    {
        $first = $this->first_name ? substr($this->first_name, 0, 1) : '';
        $last = $this->last_name ? substr($this->last_name, 0, 1) : '';

        return strtoupper($first.$last);
    }

    public function getGenderLabelAttribute(): string
    {
        if ($this->gender instanceof Gender) {
            return $this->gender->label();
        }

        return match ($this->gender) {
            'M' => 'Masculino',
            'F' => 'Femenino',
            'O' => 'Otro',
            default => 'No especificado',
        };
    }

    public function getContractTypeLabelAttribute(): string
    {
        return match ($this->contract_type ?? '') {
            'full_time' => 'Tiempo completo',
            'part_time' => 'Medio tiempo',
            'contract' => 'Contrato',
            'temporary' => 'Temporal',
            default => 'No especificado',
        };
    }

    /**
     * Scope para filtrar empleados activos.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getFullName(): string
    {
        return $this->full_name;
    }

    public function getEmployeeNumber(): string
    {
        return $this->employee_number;
    }

    public function getTeamId(): ?int
    {
        return $this->team_id;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }
}
