<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\ApproveAssetTransferAction;
use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CancelAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CloseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CompleteAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\CreateAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\Actions\DiagnoseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\ExecuteAssetTransferAction;
use App\Modules\InventoryModule\Actions\ReceiveAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\ScheduleAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\SearchAssetMaintenancesAction;
use App\Modules\InventoryModule\Actions\StartAssetMaintenanceAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CloseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CompleteAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\DiagnoseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\ExecuteAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\ReceiveAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\ScheduleAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\StartAssetMaintenanceDTO;
use App\Modules\InventoryModule\Enums\AssetCondition;
use App\Modules\InventoryModule\Enums\AssetMaintenanceStatus;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetMaintenanceCancelled;
use App\Modules\InventoryModule\Events\AssetMaintenanceClosed;
use App\Modules\InventoryModule\Events\AssetMaintenanceCompleted;
use App\Modules\InventoryModule\Events\AssetMaintenanceReceived;
use App\Modules\InventoryModule\Events\AssetMaintenanceRequested;
use App\Modules\InventoryModule\Events\AssetMaintenanceScheduled;
use App\Modules\InventoryModule\Events\AssetMaintenanceStarted;
use App\Modules\InventoryModule\Livewire\CreateMaintenance;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Livewire\ShowMaintenance;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetMaintenance;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createMaintenanceFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'MNT-'.fake()->unique()->numerify('###'),
        'name' => 'Mantenimiento Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'MNT-'.fake()->unique()->numerify('###'),
        'name' => 'Taller Test',
        'location_type' => 'room',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'MNT-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Mantenimiento',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $technician = User::factory()->create();
    $employee = Employee::factory()->create();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien para mantenimiento',
        'created_by' => $user->id,
    ]));

    return compact('category', 'location', 'unit', 'user', 'technician', 'employee', 'asset');
}

function maintenancePayload(array $f, array $overrides = []): array
{
    return array_merge([
        'asset_id' => $f['asset']->id,
        'maintenance_type' => 'corrective',
        'problem_description' => 'Falla reportada en el bien patrimonial asignado a operaciones',
        'requested_by' => $f['user']->id,
    ], $overrides);
}

function progressMaintenanceTo(array $f, string $target): AssetMaintenance
{
    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));

    if ($target === 'requested') {
        return $maintenance;
    }

    (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'condition_at_receipt' => 'fair',
        'received_by' => $f['user']->id,
    ]));

    if ($target === 'received') {
        return $maintenance->refresh();
    }

    (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'started_by' => $f['user']->id,
        'technician_user_id' => $f['technician']->id,
    ]));

    (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'diagnosis' => 'Diagnóstico técnico de la falla reportada',
        'diagnosed_by' => $f['technician']->id,
        'is_repairable' => true,
    ]));

    if ($target === 'in_progress') {
        return $maintenance->refresh();
    }

    (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'work_performed' => 'Reparación ejecutada conforme al diagnóstico técnico',
        'result' => 'repaired_operational',
        'condition_at_completion' => 'good',
        'completed_by' => $f['technician']->id,
        'labor_cost' => '150.00',
        'materials_cost' => '75.50',
    ]));

    return $maintenance->refresh();
}

test('registra mantenimientos preventivos y correctivos', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    $preventive = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f, [
        'maintenance_type' => 'preventive',
        'priority' => 'low',
        'problem_description' => 'Revisión preventiva trimestral del bien patrimonial',
    ])));

    expect($preventive->maintenance_number)->toStartWith('MNT-');
    expect($preventive->status)->toBe(AssetMaintenanceStatus::Requested);

    (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $preventive->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Liberar el activo para la prueba correctiva',
    ]));

    $f['asset']->forceFill(['status' => AssetStatus::Available->value])->save();
    $corrective = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));

    expect($corrective->status)->toBe(AssetMaintenanceStatus::Requested);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);

    Event::assertDispatched(AssetMaintenanceRequested::class);
});

test('rechaza activos inelegibles y duplicados', function () {
    $f = createMaintenanceFixtures();

    expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f, [
        'asset_id' => 999999,
    ]))))->toThrow(ModelNotFoundException::class);

    foreach ([AssetStatus::Retired, AssetStatus::Lost] as $status) {
        $f['asset']->forceFill(['status' => $status->value])->save();

        expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f))))
            ->toThrow(RuntimeException::class, 'no admite mantenimiento');
    }

    $f['asset']->forceFill(['status' => AssetStatus::Available->value])->save();
    (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));

    expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f))))
        ->toThrow(RuntimeException::class, 'ya tiene un mantenimiento activo');

    try {
        DB::transaction(function () use ($f): void {
            AssetMaintenance::query()->create([
                'maintenance_number' => 'MNT-999999',
                'asset_id' => $f['asset']->id,
                'maintenance_type' => 'corrective',
                'status' => 'requested',
                'priority' => 'medium',
                'problem_description' => 'Duplicado',
                'requested_by' => $f['user']->id,
                'requested_at' => now(),
            ]);
        });
        $this->fail('Se esperaba QueryException por índice único parcial.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});

test('valida documentos y autorización en la solicitud', function () {
    Permission::firstOrCreate(['name' => 'inventory.maintenance', 'guard_name' => 'web']);

    $f = createMaintenanceFixtures();

    expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f, [
        'document_file_ids' => [999999],
    ]))))->toThrow(RuntimeException::class, 'no existe');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(CreateMaintenance::class)->assertForbidden();

    $user->givePermissionTo('inventory.maintenance');
    Livewire::test(CreateMaintenance::class)->assertOk();
});

test('programa mantenimientos solicitados', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    $maintenance = progressMaintenanceTo($f, 'requested');

    $scheduled = (new ScheduleAssetMaintenanceAction)->execute(ScheduleAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'scheduled_at' => now()->addDays(3)->toDateString(),
        'scheduled_by' => $f['user']->id,
    ]));

    expect($scheduled->status)->toBe(AssetMaintenanceStatus::Scheduled);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);

    Event::assertDispatched(AssetMaintenanceScheduled::class);

    expect(fn () => (new ScheduleAssetMaintenanceAction)->execute(ScheduleAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $scheduled->id,
        'scheduled_at' => now()->addDays(5)->toDateString(),
        'scheduled_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción programar');
});

test('recibe el activo y lo pasa a mantenimiento', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $maintenance = progressMaintenanceTo($f, 'requested');

    $received = (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'condition_at_receipt' => 'fair',
        'received_by' => $f['user']->id,
    ]));

    expect($received->status)->toBe(AssetMaintenanceStatus::Received);
    expect($received->origin_unit_id)->toBe($f['unit']->id);
    expect($received->origin_status)->toBe(AssetStatus::Assigned->value);

    $asset = $f['asset']->refresh();
    expect($asset->status)->toBe(AssetStatus::InMaintenance);
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->count())->toBe(1);

    $movement = $asset->movements()->where('movement_type', 'maintenance_received')->first();
    expect($movement)->not->toBeNull();
    expect($movement->previous_status)->toBe(AssetStatus::Assigned->value);
    expect($movement->new_status)->toBe(AssetStatus::InMaintenance->value);

    Event::assertDispatched(AssetMaintenanceReceived::class);

    expect(fn () => (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $received->id,
        'condition_at_receipt' => 'good',
        'received_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción recibir');
});

test('revierte la recepción ante fallo de validación', function () {
    $f = createMaintenanceFixtures();
    $maintenance = progressMaintenanceTo($f, 'requested');

    try {
        (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
            'maintenance_id' => $maintenance->id,
            'condition_at_receipt' => 'fair',
            'received_by' => 999999,
        ]));
    } catch (RuntimeException) {
    }

    expect($maintenance->refresh()->status)->toBe(AssetMaintenanceStatus::Requested);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);
});

test('inicia la intervención con técnico o proveedor', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    $maintenance = progressMaintenanceTo($f, 'received');

    expect(fn () => (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'started_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'técnico responsable');

    $started = (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'started_by' => $f['user']->id,
        'technician_user_id' => $f['technician']->id,
    ]));

    expect($started->status)->toBe(AssetMaintenanceStatus::InProgress);
    expect($started->technician_user_id)->toBe($f['technician']->id);

    Event::assertDispatched(AssetMaintenanceStarted::class);
});

test('registra y actualiza el diagnóstico sin cerrar', function () {
    $f = createMaintenanceFixtures();

    $maintenance = progressMaintenanceTo($f, 'received');

    $diagnosed = (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'diagnosis' => 'Falla en fuente de poder del equipo',
        'diagnosed_by' => $f['technician']->id,
        'is_repairable' => true,
        'requires_parts' => true,
    ]));

    expect($diagnosed->diagnosis)->toContain('fuente de poder');
    expect($diagnosed->status)->toBe(AssetMaintenanceStatus::Received);

    $updated = (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'diagnosis' => 'Diagnóstico ampliado: reemplazar fuente completa',
        'diagnosed_by' => $f['technician']->id,
        'is_repairable' => true,
    ]));
    expect($updated->diagnosis)->toContain('ampliado');
});

test('completa la intervención con costos y validaciones', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    $maintenance = progressMaintenanceTo($f, 'in_progress');

    (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'work_performed' => 'Reemplazo de fuente de poder y pruebas funcionales',
        'result' => 'repaired_operational',
        'condition_at_completion' => 'good',
        'completed_by' => $f['technician']->id,
        'labor_cost' => '200.00',
        'materials_cost' => '120.00',
        'external_cost' => '0.00',
    ]));

    $completed = $maintenance->refresh();
    expect($completed->status)->toBe(AssetMaintenanceStatus::Completed);
    expect($completed->labor_cost)->toBe('200.00');
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::InMaintenance);

    Event::assertDispatched(AssetMaintenanceCompleted::class);
});

test('exige diagnóstico y montos válidos para completar', function () {
    $f = createMaintenanceFixtures();

    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));
    (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'condition_at_receipt' => 'poor',
        'received_by' => $f['user']->id,
    ]));
    (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'started_by' => $f['user']->id,
        'provider_name' => 'Taller Externo S.A.',
    ]));

    expect(fn () => (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'work_performed' => 'Trabajo sin diagnóstico previo registrado',
        'result' => 'repaired_operational',
        'condition_at_completion' => 'good',
        'completed_by' => $f['technician']->id,
    ])))->toThrow(RuntimeException::class, 'diagnóstico');

    (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'diagnosis' => 'Diagnóstico registrado para validar costos',
        'diagnosed_by' => $f['technician']->id,
    ]));

    expect(fn () => (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray(array_merge([
        'maintenance_id' => $maintenance->id,
        'work_performed' => 'Trabajo con costo inválido registrado',
        'result' => 'repaired_operational',
        'condition_at_completion' => 'good',
        'completed_by' => $f['technician']->id,
        'labor_cost' => '-10',
    ]))))->toThrow(RuntimeException::class, 'no negativo');
});

test('cierra y retorna el activo a operación', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $maintenance = progressMaintenanceTo($f, 'completed');

    $closed = (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'assigned',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
        'labor_cost' => '200.00',
        'materials_cost' => '75.50',
    ]));

    expect($closed->status)->toBe(AssetMaintenanceStatus::Closed);
    expect($closed->actual_cost)->toBe('275.50');

    $asset = $f['asset']->refresh();
    expect($asset->status)->toBe(AssetStatus::Assigned);
    expect($asset->condition)->toBe(AssetCondition::Good);
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->count())->toBe(1);

    $movement = $asset->movements()->where('movement_type', 'maintenance_closed')->first();
    expect($movement)->not->toBeNull();
    expect($movement->previous_status)->toBe(AssetStatus::InMaintenance->value);
    expect($movement->new_status)->toBe(AssetStatus::Assigned->value);

    Event::assertDispatched(AssetMaintenanceClosed::class);
});

test('rechaza retornos a operación incompatibles y cierres duplicados', function () {
    $f = createMaintenanceFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $maintenance = progressMaintenanceTo($f, 'completed');

    expect(fn () => (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'available',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'incompatible');

    expect(fn () => (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'lost',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'inválido');

    expect(fn () => (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'unknown',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
    ])))->toThrow(ValueError::class);

    (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'assigned',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
    ]));
    expect($maintenance->refresh()->status)->toBe(AssetMaintenanceStatus::Closed);

    expect(fn () => (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'assigned',
        'condition_at_close' => 'good',
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción cerrar');
});

test('rechaza baja directa desde mantenimiento; la baja requiere UC-INV-050', function () {
    $f = createMaintenanceFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $maintenance = progressMaintenanceTo($f, 'completed');

    expect(fn () => (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'retired',
        'condition_at_close' => 'unserviceable',
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'UC-INV-050');

    (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'damaged',
        'condition_at_close' => 'unserviceable',
        'closed_by' => $f['user']->id,
    ]));

    $asset = $f['asset']->refresh();
    expect($asset->status)->toBe(AssetStatus::Damaged);
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->count())->toBe(1);
});

test('cancela solicitudes y exige resolución tras la recepción', function () {
    $f = createMaintenanceFixtures();
    Event::fake();

    $pending = progressMaintenanceTo($f, 'requested');

    expect(fn () => (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $pending->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $cancelled = (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $pending->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Duplicada con otra solicitud',
    ]));
    expect($cancelled->status)->toBe(AssetMaintenanceStatus::Cancelled);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);

    $received = progressMaintenanceTo($f, 'received');

    expect(fn () => (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $received->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Se cancela sin resolver',
    ])))->toThrow(RuntimeException::class, 'resolver');

    $resolved = (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $received->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'El proveedor no atendió',
        'resolution_status' => 'available',
        'resolution_condition' => 'fair',
    ]));
    expect($resolved->status)->toBe(AssetMaintenanceStatus::Cancelled);
    expect($f['asset']->refresh()->status)->toBe(AssetStatus::Available);

    expect(fn () => (new CancelAssetMaintenanceAction)->execute(CancelAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $resolved->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Otra vez',
    ])))->toThrow(RuntimeException::class, 'no admite la acción cancelar');

    Event::assertDispatched(AssetMaintenanceCancelled::class);
});

test('impide asignar y transferir activos en mantenimiento', function () {
    $f = createMaintenanceFixtures();
    progressMaintenanceTo($f, 'received');

    expect($f['asset']->refresh()->status)->toBe(AssetStatus::InMaintenance);

    expect(fn () => (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no está disponible');

    expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'destination_unit_id' => $f['unit']->id,
        'destination_location_id' => $f['location']->id,
        'destination_custodian_type' => 'organizational_unit',
        'destination_custodian_unit_id' => $f['unit']->id,
        'reason' => 'Intento de traslado durante mantenimiento correctivo',
        'requested_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite transferencias');
});

test('bloquea la ejecución de transferencias aprobadas si el activo entró a mantenimiento', function () {
    $f = createMaintenanceFixtures();

    $secondLocation = (new CreateAssetCatalogAction)->createLocation([
        'code' => 'MNT-'.fake()->unique()->numerify('###'),
        'name' => 'Destino Bloqueo',
        'location_type' => 'office',
    ]);

    $destUnit = OrganizationalUnit::query()->create([
        'code' => 'MNT-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Bloqueo',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'destination_unit_id' => $destUnit->id,
        'destination_location_id' => $secondLocation->id,
        'destination_custodian_type' => 'employee',
        'destination_custodian_employee_id' => $f['employee']->id,
        'reason' => 'Traslado aprobado antes del daño reportado',
        'requested_by' => $f['user']->id,
    ]));

    (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => User::factory()->create()->id,
    ]));

    expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f))))
        ->toThrow(RuntimeException::class, 'transferencia pendiente o aprobada');

    DB::table('assets')->where('id', $f['asset']->id)->update(['status' => AssetStatus::InMaintenance->value]);

    expect(fn () => (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite transferencias');
});

test('registra documentos y costos acumulados', function () {
    $f = createMaintenanceFixtures();

    $fileId = DB::table('files')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'user_id' => $f['user']->id,
        'name' => 'informe.pdf',
        'original_name' => 'informe.pdf',
        'path' => 'mantenimiento/informe.pdf',
        'disk' => 'local',
        'size' => 2048,
        'mime_type' => 'application/pdf',
        'extension' => 'pdf',
        'is_public' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f, [
        'document_file_ids' => [$fileId],
        'estimated_cost' => '100.00',
    ])));

    (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'condition_at_receipt' => 'poor',
        'received_by' => $f['user']->id,
    ]));

    $movement = $f['asset']->movements()->where('movement_type', 'maintenance_received')->first();
    expect($movement->metadata['documents'])->toBe([$fileId]);
    expect($movement->metadata['maintenance_number'])->toBe($maintenance->maintenance_number);
});

test('la búsqueda es eficiente y la ficha muestra el historial', function () {
    foreach (['inventory.view', 'inventory.maintenance'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createMaintenanceFixtures();
    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));

    DB::enableQueryLog();
    $found = (new SearchAssetMaintenancesAction)->execute(['asset_id' => $f['asset']->id]);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($found->total())->toBe(1);
    expect(count($queries))->toBeLessThanOrEqual(2);

    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.view', 'inventory.maintenance']);
    $this->actingAs($user);

    Livewire::test(ShowAsset::class, ['asset' => $f['asset']])
        ->assertSee($maintenance->maintenance_number);
});

test('autoriza el cierre solo con el permiso correspondiente', function () {
    foreach (['inventory.view', 'inventory.maintenanceClose'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createMaintenanceFixtures();
    $maintenance = progressMaintenanceTo($f, 'completed');

    $user = User::factory()->create();
    $user->givePermissionTo('inventory.view');
    $this->actingAs($user);

    Livewire::test(ShowMaintenance::class, ['maintenance' => $maintenance])->call('close')->assertForbidden();

    $user->givePermissionTo('inventory.maintenanceClose');
    Livewire::test(ShowMaintenance::class, ['maintenance' => $maintenance])
        ->set('closeForm.result_status', 'available')
        ->set('closeForm.condition_at_close', 'good')
        ->call('close')
        ->assertHasNoErrors();

    expect($maintenance->refresh()->status)->toBe(AssetMaintenanceStatus::Closed);
});

test('impide borrar el historial de mantenimiento', function () {
    $f = createMaintenanceFixtures();

    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray(maintenancePayload($f)));

    expect(fn () => $maintenance->delete())->toThrow(RuntimeException::class, 'historial de mantenimiento');
});
