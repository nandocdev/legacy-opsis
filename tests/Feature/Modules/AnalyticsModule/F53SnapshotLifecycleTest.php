<?php

declare(strict_types=1);

use App\Modules\AnalyticsModule\Jobs\RefreshDataMartJob;
use App\Modules\AnalyticsModule\Models\EmployeeSnapshot;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\Actions\CreateEmployeeAction;
use App\Modules\PersonnelModule\Actions\EndEmployeeOrganizationalAssignmentAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\DTOs\CreateEmployeeDTO;
use App\Modules\PersonnelModule\Events\EmployeeOrganizationalUnitAssigned;
use App\Modules\PersonnelModule\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

function f53SnapFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-SA-'.uniqid(), 'name' => 'Unidad Snap A', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-SB-'.uniqid(), 'name' => 'Unidad Snap B', 'type' => 'unit',
    ]));

    return compact('unitA', 'unitB');
}

function f53SnapCurrent(int $employeeId): ?EmployeeSnapshot
{
    return EmployeeSnapshot::query()
        ->where('employee_id', $employeeId)
        ->where('is_current', true)
        ->first();
}

function f53Hire(int $unitId): Employee
{
    $tag = substr(uniqid(), -6);
    $dto = CreateEmployeeDTO::fromArray([
        'employee_number' => 'F53-'.$tag,
        'username' => 'f53.'.$tag,
        'first_name' => 'TEST',
        'last_name' => 'F53',
        'email' => 'test.f53.'.$tag.'@example.invalid',
        'birth_date' => '1990-01-01',
        'hire_date' => '2026-01-01',
        'organizational_unit_id' => $unitId,
    ]);

    return app(CreateEmployeeAction::class)->execute($dto);
}

function f53Assign(int $employeeId, int $unitId, string $validFrom): void
{
    app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(
            employeeId: $employeeId,
            organizationalUnitId: $unitId,
            validFrom: $validFrom,
        )
    );
}

it('F53-S1: el alta con adscripción deja snapshot vigente con unidad', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);

    $current = f53SnapCurrent($emp->id);

    expect($current)->not->toBeNull()
        ->and((int) $current->organizational_unit_id)->toBe($f['unitA']->id)
        ->and(EmployeeSnapshot::where('employee_id', $emp->id)->where('is_current', true)->count())->toBe(1);
});

it('F53-S2: empleado sin adscripción conserva snapshot explícito sin unidad', function () {
    $emp = Employee::factory()->create(['team_id' => null, 'is_active' => true]);

    $current = f53SnapCurrent($emp->id);

    expect($current)->not->toBeNull()
        ->and($current->organizational_unit_id)->toBeNull();
});

it('F53-S3: la adscripción posterior sincroniza el snapshot sin duplicados', function () {
    $f = f53SnapFixture();
    $emp = Employee::factory()->create(['team_id' => null, 'is_active' => true]);

    f53Assign($emp->id, $f['unitA']->id, '2026-01-01');

    $rows = EmployeeSnapshot::where('employee_id', $emp->id)->orderBy('id')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->is_current)->toBeFalse()
        ->and($rows[1]->is_current)->toBeTrue()
        ->and((int) $rows[1]->organizational_unit_id)->toBe($f['unitA']->id)
        ->and(EmployeeSnapshot::where('employee_id', $emp->id)->where('is_current', true)->count())->toBe(1);
});

it('F53-S4: la transferencia versiona hacia adelante y preserva historia', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);

    f53Assign($emp->id, $f['unitB']->id, '2026-06-01');

    $rows = EmployeeSnapshot::where('employee_id', $emp->id)->orderBy('id')->get();
    $current = f53SnapCurrent($emp->id);

    expect($rows)->toHaveCount(3)
        ->and((int) $current->organizational_unit_id)->toBe($f['unitB']->id)
        ->and($rows->where('is_current', true))->toHaveCount(1);
});

it('F53-S5: el cierre de adscripción versiona a snapshot sin unidad', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);

    $closed = app(EndEmployeeOrganizationalAssignmentAction::class)->execute($emp->id, now()->toDateString());

    expect($closed)->not->toBeNull();

    $current = f53SnapCurrent($emp->id);

    expect($current->organizational_unit_id)->toBeNull()
        ->and(EmployeeSnapshot::where('employee_id', $emp->id)->where('is_current', true)->count())->toBe(1);
});

it('F53-S6: la asignación futura no se aplica anticipadamente', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    $before = EmployeeSnapshot::where('employee_id', $emp->id)->count();

    f53Assign($emp->id, $f['unitB']->id, now()->addDay()->toDateString());

    $current = f53SnapCurrent($emp->id);

    expect(EmployeeSnapshot::where('employee_id', $emp->id)->count())->toBe($before)
        ->and((int) $current->organizational_unit_id)->toBe($f['unitA']->id);
});

it('F53-S7: la asignación retroactiva no reescribe historia', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    $originalFirst = EmployeeSnapshot::where('employee_id', $emp->id)->orderBy('id')->first();

    // Cierre+apertura con fecha pasada: permitido por el rango [), registra hoy.
    f53Assign($emp->id, $f['unitB']->id, '2026-03-01');

    $rows = EmployeeSnapshot::where('employee_id', $emp->id)->orderBy('id')->get();
    $current = f53SnapCurrent($emp->id);

    expect((int) $current->organizational_unit_id)->toBe($f['unitB']->id)
        ->and($current->valid_from->toDateString())->toBe(now()->toDateString())
        ->and($rows->first()->getRawOriginal('valid_from'))->toBe($originalFirst->getRawOriginal('valid_from'))
        ->and($rows->where('is_current', true))->toHaveCount(1);
});

it('F53-S8: el rollback descarta asignación y snapshot juntos', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    $before = EmployeeSnapshot::where('employee_id', $emp->id)->count();

    try {
        DB::transaction(function () use ($emp, $f): void {
            f53Assign($emp->id, $f['unitB']->id, '2026-06-01');

            throw new RuntimeException('Rollback forzado F53-S8');
        });
    } catch (RuntimeException) {
    }

    expect(EmployeeSnapshot::where('employee_id', $emp->id)->count())->toBe($before)
        ->and((int) f53SnapCurrent($emp->id)->organizational_unit_id)->toBe($f['unitA']->id);
});

it('F53-S9/10: el reprocesamiento del mismo evento es no-op', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    $before = EmployeeSnapshot::where('employee_id', $emp->id)->count();

    $payload = [
        'employeeId' => $emp->id,
        'organizationalUnitId' => $f['unitA']->id,
        'validFrom' => now()->toDateString(),
        'assignedBy' => null,
    ];

    event(new EmployeeOrganizationalUnitAssigned(...$payload));
    event(new EmployeeOrganizationalUnitAssigned(...$payload));

    expect(EmployeeSnapshot::where('employee_id', $emp->id)->count())->toBe($before)
        ->and(EmployeeSnapshot::where('employee_id', $emp->id)->where('is_current', true)->count())->toBe(1);
});

it('F53-S12/13: unicidad de vigente y coherencia con asignaciones', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    f53Assign($emp->id, $f['unitB']->id, '2026-06-01');

    $currentAssignmentUnit = DB::table('employee_organizational_assignments')
        ->where('employee_id', $emp->id)
        ->whereNull('valid_until')
        ->value('organizational_unit_id');

    expect(EmployeeSnapshot::where('employee_id', $emp->id)->where('is_current', true)->count())->toBe(1)
        ->and((int) f53SnapCurrent($emp->id)->organizational_unit_id)->toBe((int) $currentAssignmentUnit);
});

it('F53-S14: el refresco del Data Mart sigue operativo tras la sincronización', function () {
    $f = f53SnapFixture();
    $emp = f53Hire($f['unitA']->id);
    f53Assign($emp->id, $f['unitB']->id, '2026-06-01');

    $job = new RefreshDataMartJob(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-02'));
    $job->handle();

    expect(DB::table('dim_organizational_unit')->count())->toBeGreaterThan(0);
});
