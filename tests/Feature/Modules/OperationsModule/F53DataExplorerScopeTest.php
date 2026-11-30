<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\CoreModule\Models\UserOrganizationalScope;
use App\Modules\OperationsModule\Livewire\DataExplorer;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Actions\AssignEmployeeToOrganizationalUnitAction;
use App\Modules\PersonnelModule\DTOs\AssignEmployeeToOrganizationalUnitDTO;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function f53ExplorerFixture(): array
{
    $unitA = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-EA', 'name' => 'Unidad Explorer A', 'type' => 'unit',
    ]));
    $unitB = app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'F53-EB', 'name' => 'Unidad Explorer B', 'type' => 'unit',
    ]));

    $empA = Employee::factory()->create(['team_id' => null, 'is_active' => true]);
    $empB = Employee::factory()->create(['team_id' => null, 'is_active' => true]);

    $assign = fn (Employee $emp, $unit) => app(AssignEmployeeToOrganizationalUnitAction::class)->execute(
        new AssignEmployeeToOrganizationalUnitDTO(employeeId: $emp->id, organizationalUnitId: $unit->id, validFrom: '2026-01-01')
    );
    $assign($empA, $unitA);
    $assign($empB, $unitB);

    DB::table('fact_calls')->insert([
        ['dim_date_id' => 1, 'dim_employee_id' => $empA->id, 'source_call_id' => 9001],
        ['dim_date_id' => 1, 'dim_employee_id' => $empA->id, 'source_call_id' => 9002],
        ['dim_date_id' => 1, 'dim_employee_id' => $empB->id, 'source_call_id' => 9003],
    ]);
    DB::table('fact_forecast')->insert([
        ['dim_date_id' => 1, 'dim_interval_id' => 1, 'dim_queue_id' => 1, 'call_volume_forecast' => 100],
    ]);

    $scopedA = User::factory()->create(['is_active' => true]);
    UserOrganizationalScope::query()->create([
        'user_id' => $scopedA->id, 'organizational_unit_id' => $unitA->id,
        'include_descendants' => false, 'valid_from' => '2026-01-01',
    ]);
    $unscoped = User::factory()->create(['is_active' => true]);
    $inactive = User::factory()->create(['is_active' => false]);
    $global = User::factory()->create(['is_active' => true]);
    $global->assignRole('admin');

    return compact('unitA', 'unitB', 'empA', 'empB', 'scopedA', 'unscoped', 'inactive', 'global');
}

it('F53-A: sin scope no hay acceso a datos ni a la exportación', function () {
    $f = f53ExplorerFixture();

    $component = Livewire::actingAs($f['unscoped'])->test(DataExplorer::class);

    expect($component->viewData('results')->total())->toBe(0);

    foreach (['unscoped', 'inactive'] as $key) {
        expect(function () use ($f, $key): void {
            Auth::login($f[$key]);

            try {
                app(DataExplorer::class)->exportCsv();
            } finally {
                Auth::logout();
            }
        })->toThrow(HttpException::class);
    }
});

it('F53-B: el scope limita las filas al personal visible', function () {
    $f = f53ExplorerFixture();

    $component = Livewire::actingAs($f['scopedA'])->test(DataExplorer::class);
    $results = $component->viewData('results');

    expect($results->total())->toBe(2)
        ->and($results->pluck('dim_employee_id')->map('intval')->all())->each->toBe($f['empA']->id);
});

it('F53-C: la manipulación de parámetros no amplía el alcance', function () {
    $f = f53ExplorerFixture();

    // Tabla inexistente → se revierte a la tabla por defecto, con scope.
    $component = Livewire::actingAs($f['scopedA'])->test(DataExplorer::class);
    $component->set('table', 'users');
    expect($component->viewData('results')->total())->toBe(2);

    // Filtro hacia un empleado ajeno → el scope lo excluye.
    $component->set('filters', [
        ['column' => 'dim_employee_id', 'operator' => '=', 'value' => (string) $f['empB']->id],
    ]);
    expect($component->viewData('results')->total())->toBe(0);

    // Columna y operador inválidos se ignoran sin error ni fuga.
    $component->set('filters', [
        ['column' => 'password', 'operator' => '=', 'value' => 'x'],
        ['column' => 'dim_employee_id', 'operator' => 'OR 1=1 --', 'value' => (string) $f['empB']->id],
    ]);
    expect($component->viewData('results')->total())->toBe(2);
});

it('F53-D/G: acceso global explícito conserva el comportamiento; agregados solo globales', function () {
    $f = f53ExplorerFixture();

    $global = Livewire::actingAs($f['global'])->test(DataExplorer::class);
    expect($global->viewData('results')->total())->toBe(3);

    $global->set('table', 'fact_forecast');
    expect($global->viewData('results')->total())->toBe(1);

    // Agregados sin granularidad de empleado no son atribuibles al scope.
    $scoped = Livewire::actingAs($f['scopedA'])->test(DataExplorer::class);
    $scoped->set('table', 'fact_forecast');
    expect($scoped->viewData('results')->total())->toBe(0);
});

it('F53-E/F: la exportación directa aplica la misma autorización y alcance', function () {
    $f = f53ExplorerFixture();

    Auth::login($f['scopedA']);
    $response = app(DataExplorer::class)->exportCsv();

    expect($response->getStatusCode())->toBe(200);

    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();
    Auth::logout();

    $lines = array_values(array_filter(explode("\n", trim($csv))));
    // Cabecera + 2 filas del empleado visible.
    expect($lines)->toHaveCount(3);

    $component = Livewire::actingAs($f['scopedA'])->test(DataExplorer::class);

    expect($component->viewData('results')->total())->toBe(count($lines) - 1);
});
