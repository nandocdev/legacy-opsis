<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\ApproveAssetTransferAction;
use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CancelAssetTransferAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\Actions\DetermineTransferApprovalRequirementAction;
use App\Modules\InventoryModule\Actions\ExecuteAssetTransferAction;
use App\Modules\InventoryModule\Actions\RejectAssetTransferAction;
use App\Modules\InventoryModule\Actions\SearchAssetTransfersAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\ExecuteAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetTransferDTO;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Enums\AssetTransferStatus;
use App\Modules\InventoryModule\Enums\AssetTransferType;
use App\Modules\InventoryModule\Events\AssetTransferApproved;
use App\Modules\InventoryModule\Events\AssetTransferCancelled;
use App\Modules\InventoryModule\Events\AssetTransferred;
use App\Modules\InventoryModule\Events\AssetTransferRejected;
use App\Modules\InventoryModule\Events\AssetTransferRequested;
use App\Modules\InventoryModule\Livewire\CreateTransfer;
use App\Modules\InventoryModule\Livewire\ShowTransfer;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetTransfer;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createTransferFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'TRF-'.fake()->unique()->numerify('###'),
        'name' => 'Transferencias Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'TRF-'.fake()->unique()->numerify('###'),
        'name' => 'Origen Test',
        'location_type' => 'office',
    ]);

    $destLocation = $catalog->createLocation([
        'code' => 'TRF-'.fake()->unique()->numerify('###'),
        'name' => 'Destino Test',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'TRF-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Origen',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $destUnit = OrganizationalUnit::query()->create([
        'code' => 'TRF-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Destino',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $approver = User::factory()->create();
    $employee = Employee::factory()->create();
    $destEmployee = Employee::factory()->create();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien transferible',
        'created_by' => $user->id,
    ]));

    return compact('category', 'location', 'destLocation', 'unit', 'destUnit', 'user', 'approver', 'employee', 'destEmployee', 'asset');
}

function transferPayload(array $f, array $overrides = []): array
{
    return array_merge([
        'asset_id' => $f['asset']->id,
        'destination_unit_id' => $f['destUnit']->id,
        'destination_location_id' => $f['destLocation']->id,
        'destination_custodian_type' => 'employee',
        'destination_custodian_employee_id' => $f['destEmployee']->id,
        'reason' => 'Reasignación operativa del bien patrimonial',
        'requested_by' => $f['user']->id,
    ], $overrides);
}

test('solicita transferencia con cambio de unidad y requiere aprobación', function () {
    $f = createTransferFixtures();
    Event::fake();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect($transfer->transfer_number)->toStartWith('TRF-');
    expect($transfer->status)->toBe(AssetTransferStatus::Pending);
    expect($transfer->transfer_type)->toBe(AssetTransferType::UnitChange);
    expect($transfer->requires_approval)->toBeTrue();
    expect($transfer->origin_unit_id)->toBe($f['unit']->id);
    expect($f['asset']->refresh()->organizational_unit_id)->toBe($f['unit']->id);
    expect($f['asset']->refresh()->movements()->where('movement_type', 'transferred')->exists())->toBeFalse();

    Event::assertDispatched(AssetTransferRequested::class);
});

test('ejecuta directamente el cambio de custodio en la misma unidad', function () {
    $f = createTransferFixtures();
    Event::fake();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'destination_unit_id' => $f['unit']->id,
    ])));

    expect($transfer->transfer_type)->toBe(AssetTransferType::CustodianChange);
    expect($transfer->requires_approval)->toBeFalse();
    expect($transfer->refresh()->status)->toBe(AssetTransferStatus::Executed);

    $asset = $f['asset']->refresh();
    expect($asset->custodian_employee_id)->toBe($f['destEmployee']->id);
    expect($asset->status)->toBe(AssetStatus::Assigned);

    $movement = $asset->movements()->where('movement_type', 'transferred')->first();
    expect($movement)->not->toBeNull();
    expect($movement->reference_type)->toBe('transfer');
    expect((int) $movement->reference_id)->toBe((int) $transfer->id);

    Event::assertDispatched(AssetTransferRequested::class);
    Event::assertDispatched(AssetTransferred::class);
});

test('ejecuta directamente el movimiento solo-ubicación', function () {
    $f = createTransferFixtures();
    Event::fake();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'organizational_unit',
        'custodian_unit_id' => $f['unit']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'destination_unit_id' => $f['unit']->id,
        'destination_custodian_employee_id' => null,
        'destination_custodian_unit_id' => $f['unit']->id,
        'destination_custodian_type' => 'organizational_unit',
        'destination_location_id' => $f['destLocation']->id,
    ])));

    expect($transfer->refresh()->status)->toBe(AssetTransferStatus::Executed);
    expect($transfer->transfer_type)->toBe(AssetTransferType::LocationChange);

    $asset = $f['asset']->refresh();
    expect($asset->location_id)->toBe($f['destLocation']->id);
    expect($asset->status)->toBe(AssetStatus::Assigned);

    Event::assertDispatched(AssetTransferred::class);
});

test('determina aprobación según el tipo de cambio', function () {
    $f = createTransferFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'organizational_unit',
        'custodian_unit_id' => $f['unit']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $action = new DetermineTransferApprovalRequirementAction;

    $unit = $action->execute($f['asset']->refresh(), $f['destUnit']->id, 'employee', $f['destEmployee']->id, null, $f['destLocation']->id);
    expect($unit)->toBe(['transfer_type' => AssetTransferType::UnitChange, 'requires_approval' => true]);

    $location = $action->execute($f['asset']->refresh(), $f['unit']->id, 'organizational_unit', null, $f['unit']->id, $f['destLocation']->id);
    expect($location['requires_approval'])->toBeFalse();

    expect(fn () => $action->execute($f['asset']->refresh(), $f['unit']->id, 'organizational_unit', null, $f['unit']->id, $f['location']->id))
        ->toThrow(RuntimeException::class, 'ningún cambio');
});

test('rechaza solicitud con origen incompatible', function () {
    $f = createTransferFixtures();

    foreach ([AssetStatus::Retired, AssetStatus::Lost, AssetStatus::InMaintenance] as $status) {
        $f['asset']->forceFill(['status' => $status->value])->save();

        expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f))))
            ->toThrow(RuntimeException::class, 'no admite transferencias');
    }
});

test('valida destino y documentos de respaldo', function () {
    $f = createTransferFixtures();

    expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'destination_unit_id' => 999999,
    ]))))->toThrow(RuntimeException::class, 'unidad organizativa');

    expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'destination_custodian_employee_id' => null,
    ]))))->toThrow(RuntimeException::class, 'Custodia inválida');

    expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'document_file_ids' => [999999],
    ]))))->toThrow(RuntimeException::class, 'no existe');
});

test('impide dos transferencias abiertas sobre el mismo activo', function () {
    $f = createTransferFixtures();

    (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f))))
        ->toThrow(RuntimeException::class, 'en proceso');

    try {
        DB::transaction(function () use ($f): void {
            AssetTransfer::query()->create([
                'transfer_number' => 'TRF-999999',
                'asset_id' => $f['asset']->id,
                'transfer_type' => 'unit_change',
                'status' => 'pending',
                'origin_unit_id' => $f['unit']->id,
                'origin_location_id' => $f['location']->id,
                'origin_status' => 'available',
                'destination_unit_id' => $f['destUnit']->id,
                'destination_location_id' => $f['destLocation']->id,
                'destination_custodian_unit_id' => $f['destUnit']->id,
                'reason' => 'Duplicada',
                'requested_by' => $f['user']->id,
                'requested_at' => now(),
            ]);
        });
        $this->fail('Se esperaba QueryException por índice único parcial.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});

test('exige autorización para solicitar desde Livewire', function () {
    Permission::firstOrCreate(['name' => 'inventory.transfer', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(CreateTransfer::class)->assertForbidden();

    $user->givePermissionTo('inventory.transfer');
    Livewire::test(CreateTransfer::class)->assertOk();
});

test('rechaza custodio destino ambiguo desde Livewire en lugar de error 500', function () {
    Permission::firstOrCreate(['name' => 'inventory.transfer', 'guard_name' => 'web']);

    $f = createTransferFixtures();
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.transfer');
    $this->actingAs($user);

    Livewire::test(CreateTransfer::class)
        ->set('form.asset_id', $f['asset']->id)
        ->set('form.destination_custodian_type', 'employee')
        ->set('form.destination_custodian_employee_id', $f['destEmployee']->id)
        ->set('form.destination_custodian_unit_id', $f['destUnit']->id)
        ->set('form.destination_unit_id', $f['destUnit']->id)
        ->set('form.destination_location_id', $f['destLocation']->id)
        ->set('form.reason', 'Traslado de prueba con custodia ambigua')
        ->call('save')
        ->assertHasErrors(['form.destination_custodian_unit_id' => 'prohibited_if']);

    expect(AssetTransfer::query()->forAsset($f['asset']->id)->count())->toBe(0);
});

test('registra movimiento patrimonial con documentos en la ejecución', function () {
    $f = createTransferFixtures();

    $fileId = DB::table('files')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'user_id' => $f['user']->id,
        'name' => 'acta.pdf',
        'original_name' => 'acta.pdf',
        'path' => 'actas/acta.pdf',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'application/pdf',
        'extension' => 'pdf',
        'is_public' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
        'document_file_ids' => [$fileId],
    ])));

    (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['approver']->id,
    ]));

    (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['approver']->id,
    ]));

    $movement = $f['asset']->movements()->where('movement_type', 'transferred')->first();
    expect($movement)->not->toBeNull();
    expect($movement->reference_type)->toBe('transfer');
    expect($movement->metadata['documents'])->toBe([$fileId]);
    expect($movement->source_unit_id)->toBe($f['unit']->id);
    expect($movement->destination_unit_id)->toBe($f['destUnit']->id);
});

test('revierte la solicitud ante fallo de validación', function () {
    $f = createTransferFixtures();

    try {
        (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f, [
            'destination_unit_id' => 999999,
        ])));
    } catch (RuntimeException) {
    }

    expect(AssetTransfer::query()->forAsset($f['asset']->id)->count())->toBe(0);
});

test('aprueba transferencia pendiente y rechaza autoaprobación', function () {
    $f = createTransferFixtures();
    Event::fake();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'propia transferencia');

    $approved = (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['approver']->id,
        'approval_comments' => 'Conforme',
    ]));

    expect($approved->status)->toBe(AssetTransferStatus::Approved);
    expect($approved->approved_by)->toBe($f['approver']->id);

    Event::assertDispatched(AssetTransferApproved::class);
});

test('rechaza transferencia pendiente con motivo obligatorio', function () {
    $f = createTransferFixtures();
    Event::fake();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => (new RejectAssetTransferAction)->execute(RejectAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'rejected_by' => $f['approver']->id,
        'rejection_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $rejected = (new RejectAssetTransferAction)->execute(RejectAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'rejected_by' => $f['approver']->id,
        'rejection_reason' => 'Sin presupuesto de traslado',
    ]));

    expect($rejected->status)->toBe(AssetTransferStatus::Rejected);
    expect($f['asset']->refresh()->organizational_unit_id)->toBe($f['unit']->id);

    Event::assertDispatched(AssetTransferRejected::class);
});

test('ejecuta transferencia aprobada y actualiza patrimonio y custodia', function () {
    $f = createTransferFixtures();
    Event::fake();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['approver']->id,
    ]));

    $executed = (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['approver']->id,
    ]));

    expect($executed->status)->toBe(AssetTransferStatus::Executed);
    expect($executed->condition_at_transfer)->not->toBeNull();

    $asset = $f['asset']->refresh();
    expect($asset->organizational_unit_id)->toBe($f['destUnit']->id);
    expect($asset->location_id)->toBe($f['destLocation']->id);
    expect($asset->custodian_employee_id)->toBe($f['destEmployee']->id);
    expect($asset->status)->toBe(AssetStatus::Assigned);
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->count())->toBe(1);

    Event::assertDispatched(AssetTransferred::class);
});

test('rechaza ejecución sin aprobación previa y ejecuciones duplicadas', function () {
    $f = createTransferFixtures();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción ejecutar');

    (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['approver']->id,
    ]));
    (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['approver']->id,
    ]));

    expect(fn () => (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'executed_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción ejecutar');
});

test('rechaza aprobar o ejecutar cuando el origen cambió', function () {
    $f = createTransferFixtures();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    DB::table('assets')->where('id', $f['asset']->id)->update(['location_id' => $f['destLocation']->id]);

    expect(fn () => (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $transfer->id,
        'approved_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'cambió desde la solicitud');
});

test('cancela solicitudes pendientes y aprobadas, nunca ejecutadas', function () {
    $f = createTransferFixtures();
    Event::fake();

    $pending = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => (new CancelAssetTransferAction)->execute(CancelAssetTransferDTO::fromArray([
        'transfer_id' => $pending->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $cancelled = (new CancelAssetTransferAction)->execute(CancelAssetTransferDTO::fromArray([
        'transfer_id' => $pending->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Ya no se requiere',
    ]));
    expect($cancelled->status)->toBe(AssetTransferStatus::Cancelled);

    $second = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));
    (new ApproveAssetTransferAction)->execute(ApproveAssetTransferDTO::fromArray([
        'transfer_id' => $second->id,
        'approved_by' => $f['approver']->id,
    ]));
    (new ExecuteAssetTransferAction)->execute(ExecuteAssetTransferDTO::fromArray([
        'transfer_id' => $second->id,
        'executed_by' => $f['approver']->id,
    ]));

    expect(fn () => (new CancelAssetTransferAction)->execute(CancelAssetTransferDTO::fromArray([
        'transfer_id' => $second->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Tarde',
    ])))->toThrow(RuntimeException::class, 'no admite la acción cancelar');

    Event::assertDispatched(AssetTransferCancelled::class);
});

test('autoriza acciones contextuales en el detalle', function () {
    foreach (['inventory.view', 'inventory.transferApprove'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createTransferFixtures();
    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('inventory.view');
    $this->actingAs($viewer);

    Livewire::test(ShowTransfer::class, ['transfer' => $transfer])->call('approve')->assertForbidden();

    $viewer->givePermissionTo('inventory.transferApprove');
    Livewire::test(ShowTransfer::class, ['transfer' => $transfer])->call('approve')->assertHasNoErrors();

    expect($transfer->refresh()->status)->toBe(AssetTransferStatus::Approved);
});

test('consulta historial y respeta paginación eficiente', function () {
    $f = createTransferFixtures();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    $found = (new SearchAssetTransfersAction)->execute(['search' => $transfer->transfer_number]);
    expect($found->total())->toBe(1);

    $byStatus = (new SearchAssetTransfersAction)->execute(['status' => 'pending']);
    expect($byStatus->total())->toBeGreaterThanOrEqual(1);

    $mine = (new SearchAssetTransfersAction)->execute(['asset_id' => $f['asset']->id]);
    expect($mine->first()->transfer_number)->toBe($transfer->transfer_number);

    DB::enableQueryLog();
    (new SearchAssetTransfersAction)->execute(['asset_id' => $f['asset']->id]);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect(count($queries))->toBeLessThanOrEqual(2);
});

test('impide borrar el historial de transferencias', function () {
    $f = createTransferFixtures();

    $transfer = (new CreateAssetTransferAction)->execute(CreateAssetTransferDTO::fromArray(transferPayload($f)));

    expect(fn () => $transfer->delete())->toThrow(RuntimeException::class, 'historial de transferencias');
});
