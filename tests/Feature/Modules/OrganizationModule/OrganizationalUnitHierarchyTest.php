<?php

declare(strict_types=1);

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\MoveOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\ReorderOrganizationalUnitsAction;
use App\Modules\OrganizationModule\Actions\UpdateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\UpdateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Enums\OrganizationalUnitType;
use App\Modules\OrganizationModule\Exceptions\OrganizationalUnitHierarchyException;
use App\Modules\OrganizationModule\Models\Department;
use App\Modules\OrganizationModule\Models\Directorate;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\OrganizationModule\Models\Position;
use App\Modules\OrganizationModule\Queries\GetOrganizationalAncestorsQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalDescendantsQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalHeadcountQuery;
use App\Modules\OrganizationModule\Queries\GetOrganizationalTreeQuery;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;
use App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface;
use App\Shared\Contracts\Organization\PositionCatalogQueryInterface;
use App\Shared\DTOs\Organization\OrganizationalTreeDTO;
use App\Shared\DTOs\Organization\OrganizationalUnitDTO;
use App\Shared\DTOs\Organization\PositionCatalogDTO;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('crea jerarquia variable y consulta arbol, descendientes y antecesores en PostgreSQL', function () {
    $create = app(CreateOrganizationalUnitAction::class);

    $root = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-T01',
        'name' => 'Dirección Test',
        'type' => OrganizationalUnitType::Directorate,
        'sort_order' => 1,
    ]));

    $dept = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $root->id,
        'code' => 'DEP-T01',
        'name' => 'Departamento Test',
        'type' => OrganizationalUnitType::Department,
        'sort_order' => 1,
    ]));

    $unit = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $dept->id,
        'code' => 'UNI-T01',
        'name' => 'Unidad Test',
        'type' => OrganizationalUnitType::Unit,
        'sort_order' => 1,
    ]));

    $team = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $unit->id,
        'code' => 'EQP-T01',
        'name' => 'Equipo Test',
        'type' => OrganizationalUnitType::OperationalTeam,
        'sort_order' => 1,
    ]));

    $descendants = app(GetOrganizationalDescendantsQuery::class)->execute($root->id);
    expect($descendants)->toHaveCount(3)
        ->toContain($dept->id, $unit->id, $team->id);

    $ancestors = app(GetOrganizationalAncestorsQuery::class)->execute($team->id);
    expect($ancestors)->toBe([$root->id, $dept->id, $unit->id]);

    $tree = app(GetOrganizationalTreeQuery::class)->execute();
    expect($tree)->toBeInstanceOf(OrganizationalTreeDTO::class)
        ->and($tree->totalUnits)->toBeGreaterThanOrEqual(4);
});

it('mueve unidades y rechaza auto-referencia, ciclos y padre inexistente', function () {
    $create = app(CreateOrganizationalUnitAction::class);
    $move = app(MoveOrganizationalUnitAction::class);

    $rootA = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-A',
        'name' => 'Dirección A',
        'type' => 'directorate',
    ]));
    $rootB = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-B',
        'name' => 'Dirección B',
        'type' => 'directorate',
    ]));
    $child = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $rootA->id,
        'code' => 'DEP-A1',
        'name' => 'Departamento A1',
        'type' => 'department',
    ]));
    $grandchild = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $child->id,
        'code' => 'UNI-A1',
        'name' => 'Unidad A1',
        'type' => 'unit',
    ]));

    // Auto-referencia en Action
    expect(fn () => $move->execute($rootA->id, $rootA->id))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Auto-referencia protegida por CHECK constraint de PostgreSQL (en savepoint para no abortar la transacción de RefreshDatabase)
    expect(fn () => DB::transaction(fn () => DB::table('organizational_units')->where('id', $rootA->id)->update(['parent_id' => $rootA->id])))
        ->toThrow(QueryException::class);

    // Ciclo (mover padre debajo de su nieto)
    expect(fn () => $move->execute($rootA->id, $grandchild->id))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Padre inexistente
    expect(fn () => $move->execute($child->id, 999999))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Movimiento válido
    $moved = $move->execute($child->id, $rootB->id);
    expect($moved->parent_id)->toBe($rootB->id);
});

it('controla activacion, desactivacion y reordenamiento de hermanas', function () {
    $create = app(CreateOrganizationalUnitAction::class);
    $activate = app(ActivateOrganizationalUnitAction::class);
    $deactivate = app(DeactivateOrganizationalUnitAction::class);
    $reorder = app(ReorderOrganizationalUnitsAction::class);

    $parent = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'DIR-EST',
        'name' => 'Dirección Estados',
        'type' => 'directorate',
    ]));

    $child1 = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $parent->id,
        'code' => 'DEP-EST-1',
        'name' => 'Depto 1',
        'type' => 'department',
        'sort_order' => 1,
    ]));

    $child2 = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'parent_id' => $parent->id,
        'code' => 'DEP-EST-2',
        'name' => 'Depto 2',
        'type' => 'department',
        'sort_order' => 2,
    ]));

    // No se puede desactivar padre con hijas activas
    expect(fn () => $deactivate->execute($parent->id))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Desactivar hijas y luego padre
    $deactivate->execute($child1->id);
    $deactivate->execute($child2->id);
    $deactivate->execute($parent->id);

    // No se puede activar hija con padre inactivo
    expect(fn () => $activate->execute($child1->id))
        ->toThrow(OrganizationalUnitHierarchyException::class);

    // Activar padre y luego hija
    $activate->execute($parent->id);
    $activate->execute($child1->id);

    // Reordenamiento de hermanas
    $reorder->execute($parent->id, [$child2->id, $child1->id]);
    expect(OrganizationalUnit::find($child2->id)?->sort_order)->toBe(1)
        ->and(OrganizationalUnit::find($child1->id)?->sort_order)->toBe(2);

    // Reordenamiento inválido mezclando distintos padres
    expect(fn () => $reorder->execute($parent->id, [$parent->id, $child1->id]))
        ->toThrow(OrganizationalUnitHierarchyException::class);
});

it('rechaza codigos duplicados y permite reutilizar codigo de unidad eliminada logicamente', function () {
    $create = app(CreateOrganizationalUnitAction::class);

    $unit = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'COD-UNICO',
        'name' => 'Unidad Original',
        'type' => 'unit',
    ]));

    expect(fn () => $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'COD-UNICO',
        'name' => 'Unidad Duplicada',
        'type' => 'unit',
    ])))->toThrow(OrganizationalUnitHierarchyException::class);

    // Soft delete permite reutilizar el código gracias al índice único parcial WHERE deleted_at IS NULL
    $unit->delete();

    $recreated = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'COD-UNICO',
        'name' => 'Unidad Reutilizada',
        'type' => 'unit',
    ]));

    expect($recreated->id)->not->toBe($unit->id)
        ->and($recreated->code)->toBe('COD-UNICO');

    // Intentar restaurar la unidad eliminada mientras otra activa usa el mismo código falla por índice único parcial
    expect(fn () => DB::transaction(fn () => $unit->restore()))
        ->toThrow(QueryException::class);

    // Si se elimina la nueva, restaurar la original funciona
    $recreated->delete();
    expect($unit->restore())->toBeTrue();
});

it('verifica indices parciales, constraints, secuencias y migracion de datos en PostgreSQL', function () {
    $indexes = collect(DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'organizational_units'"))
        ->pluck('indexname')
        ->all();

    expect($indexes)->toContain(
        'organizational_units_code_active_unique',
        'organizational_units_type_index',
        'organizational_units_parent_id_index'
    );

    $constraints = collect(DB::select("SELECT conname FROM pg_constraint WHERE conrelid = 'organizational_units'::regclass"))
        ->pluck('conname')
        ->all();

    expect($constraints)->toContain('organizational_units_parent_not_self');

    // Verificar migración de directorates y departments sobre datos heredados en BD de pruebas
    $dir = Directorate::create(['name' => 'Dir Legacy Test', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep Legacy Test', 'is_active' => true]);

    $migration = require base_path('app/Modules/OrganizationModule/Database/Migrations/2026_11_27_000002_migrate_directorates_and_departments_to_organizational_units.php');
    $migration->up();

    $migratedDir = OrganizationalUnit::query()
        ->whereRaw("metadata->>'legacy_table' = 'directorates'")
        ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$dir->id])
        ->first();
    $migratedDep = OrganizationalUnit::query()
        ->whereRaw("metadata->>'legacy_table' = 'departments'")
        ->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$dep->id])
        ->first();

    expect($migratedDir)->not->toBeNull()
        ->and($migratedDep)->not->toBeNull()
        ->and($migratedDep->parent_id)->toBe($migratedDir->id);

    // Secuencia sincronizada
    $seq = DB::selectOne('SELECT last_value FROM organizational_units_id_seq');
    $maxId = (int) DB::table('organizational_units')->max('id');
    expect((int) $seq->last_value)->toBeGreaterThanOrEqual($maxId);

    // Reversión limpia de registros migrados y re-ejecución idempotente
    $migration->down();
    expect(OrganizationalUnit::query()->where('id', $migratedDir->id)->exists())->toBeFalse();
    $migration->up();
    expect(OrganizationalUnit::query()->whereRaw("metadata->>'legacy_table' = 'directorates'")->whereRaw("(metadata->>'legacy_id')::bigint = ?", [$dir->id])->exists())->toBeTrue();
});

it('actualiza unidad y valida contratos publicos sin exponer modelos Eloquent', function () {
    $create = app(CreateOrganizationalUnitAction::class);
    $update = app(UpdateOrganizationalUnitAction::class);

    $unit = $create->execute(CreateOrganizationalUnitDTO::fromArray([
        'code' => 'UNI-CTR',
        'name' => 'Unidad Contrato',
        'type' => 'unit',
    ]));

    $updated = $update->execute($unit->id, UpdateOrganizationalUnitDTO::fromArray([
        'code' => 'UNI-CTR',
        'name' => 'Unidad Contrato Editada',
        'type' => 'operational_team',
        'sort_order' => 5,
    ]));

    expect($updated->name)->toBe('Unidad Contrato Editada')
        ->and($updated->type)->toBe(OrganizationalUnitType::OperationalTeam);

    $structure = app(OrganizationalStructureQueryInterface::class);
    $lookup = app(OrganizationalUnitLookupInterface::class);

    $dto = $structure->getUnit($unit->id);
    expect($dto)->toBeInstanceOf(OrganizationalUnitDTO::class)
        ->and($dto)->not->toBeInstanceOf(Model::class)
        ->and($dto->name)->toBe('Unidad Contrato Editada');

    expect($lookup->findByCode('UNI-CTR'))->toBeInstanceOf(OrganizationalUnitDTO::class)
        ->and($lookup->existsActive($unit->id))->toBeTrue();

    // PositionCatalogQueryInterface
    $dir = Directorate::create(['name' => 'Dir Catálogo', 'is_active' => true]);
    $dep = Department::create(['directorate_id' => $dir->id, 'name' => 'Dep Catálogo', 'is_active' => true]);
    Position::create([
        'department_id' => $dep->id,
        'name' => 'Analista WFM',
        'position_code' => 'POS-WFM-01',
        'is_active' => true,
    ]);

    $positionCatalog = app(PositionCatalogQueryInterface::class);
    $pos = $positionCatalog->findByCode('POS-WFM-01');
    expect($pos)->toBeInstanceOf(PositionCatalogDTO::class)
        ->and($pos)->not->toBeInstanceOf(Model::class)
        ->and($positionCatalog->getAll())->not->toBeEmpty();

    // Headcount integrado con PersonnelModule (0 empleados asignados)
    $headcount = app(GetOrganizationalHeadcountQuery::class)->execute($unit->id);
    expect($headcount->available)->toBeTrue()
        ->and($headcount->directCount)->toBe(0);
});
