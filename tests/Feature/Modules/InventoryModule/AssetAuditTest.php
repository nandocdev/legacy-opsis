<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\ApproveAssetAuditAction;
use App\Modules\InventoryModule\Actions\CancelAssetAuditAction;
use App\Modules\InventoryModule\Actions\CloseAssetAuditAction;
use App\Modules\InventoryModule\Actions\CompleteAssetAuditAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetAuditAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\GetAssetAuditItemsAction;
use App\Modules\InventoryModule\Actions\GetAssetAuditSummaryAction;
use App\Modules\InventoryModule\Actions\RegisterAssetAuditFindingAction;
use App\Modules\InventoryModule\Actions\RejectAssetAuditAction;
use App\Modules\InventoryModule\Actions\ResolveAssetAuditItemAction;
use App\Modules\InventoryModule\Actions\ScheduleAssetAuditAction;
use App\Modules\InventoryModule\Actions\StartAssetAuditAction;
use App\Modules\InventoryModule\Actions\UpdateAssetAuditAction;
use App\Modules\InventoryModule\Actions\VerifyAssetAuditItemAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CloseAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CompleteAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\RegisterAssetAuditFindingDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\ResolveAssetAuditItemDTO;
use App\Modules\InventoryModule\DTOs\ScheduleAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\StartAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\UpdateAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\VerifyAssetAuditItemDTO;
use App\Modules\InventoryModule\Enums\AssetAuditItemResult;
use App\Modules\InventoryModule\Enums\AssetAuditStatus;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetAuditClosed;
use App\Modules\InventoryModule\Events\AssetAuditCreated;
use App\Modules\InventoryModule\Events\AssetAuditFindingRegistered;
use App\Modules\InventoryModule\Events\AssetAuditItemVerified;
use App\Modules\InventoryModule\Events\AssetAuditStarted;
use App\Modules\InventoryModule\Events\AssetAuditSubmittedForReview;
use App\Modules\InventoryModule\Livewire\ExecuteAudit;
use App\Modules\InventoryModule\Livewire\ListAudits;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Livewire\ShowAudit;
use App\Modules\InventoryModule\Models\AssetAudit;
use App\Modules\InventoryModule\Models\AssetAuditItem;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createAuditFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'AUD-'.fake()->unique()->numerify('###'),
        'name' => 'Auditoría Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'AUD-'.fake()->unique()->numerify('###'),
        'name' => 'Sitio Auditado',
        'location_type' => 'office',
    ]);

    $otherLocation = $catalog->createLocation([
        'code' => 'AUD-'.fake()->unique()->numerify('###'),
        'name' => 'Sitio Hallado',
        'location_type' => 'office',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'AUD-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Auditada',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $otherUnit = OrganizationalUnit::query()->create([
        'code' => 'AUD-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Vecina',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $auditor = User::factory()->create();
    $employee = Employee::factory()->create();

    $makeAsset = function (string $suffix, int $unitId, int $locationId) use ($category, $user) {
        return (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
            'category_id' => $category->id,
            'organizational_unit_id' => $unitId,
            'location_id' => $locationId,
            'description' => 'Bien auditable '.$suffix,
            'asset_number' => 'AUD-'.$suffix,
            'created_by' => $user->id,
        ]));
    };

    $asset = $makeAsset(fake()->unique()->numerify('######'), $unit->id, $location->id);
    $outsider = $makeAsset(fake()->unique()->numerify('######'), $otherUnit->id, $location->id);
    $retired = $makeAsset(fake()->unique()->numerify('######'), $unit->id, $location->id);
    $retired->forceFill(['status' => AssetStatus::Retired->value])->save();

    return compact('category', 'location', 'otherLocation', 'unit', 'otherUnit', 'user', 'auditor', 'employee', 'asset', 'outsider', 'retired');
}

function auditPayload(array $f, array $overrides = []): array
{
    return array_merge([
        'name' => 'Auditoría física de prueba',
        'scope_type' => 'unit',
        'scope_unit_id' => $f['unit']->id,
        'responsible_user_id' => $f['auditor']->id,
        'created_by' => $f['user']->id,
    ], $overrides);
}

function verifyPayload(AssetAuditItem $item, array $f, array $overrides = []): array
{
    return array_merge([
        'item_id' => $item->id,
        'verified_by' => $f['auditor']->id,
        'observed_location_id' => $item->expected_location_id,
        'observed_condition' => $item->expected_condition,
        'observed_code' => $item->expected_code,
        'observed_serial_number' => $item->expected_serial_number,
    ], $overrides);
}

test('crea auditorías con número único y valida el alcance', function () {
    $f = createAuditFixtures();
    Event::fake();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));

    expect($audit->audit_number)->toStartWith('AUD-');
    expect($audit->status)->toBe(AssetAuditStatus::Draft);

    $second = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f, [
        'name' => 'Segunda auditoría de prueba',
        'scope_type' => 'location',
        'scope_unit_id' => null,
        'scope_location_id' => $f['location']->id,
    ])));
    expect($second->audit_number)->not->toBe($audit->audit_number);

    Event::assertDispatched(AssetAuditCreated::class);

    expect(fn () => (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f, [
        'scope_unit_id' => 999999,
    ]))))->toThrow(RuntimeException::class, 'alcance');

    expect(fn () => (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray([
        'name' => 'Selección vacía de prueba',
        'scope_type' => 'selection',
        'responsible_user_id' => $f['auditor']->id,
        'created_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'selección');
});

test('exige autorización para crear auditorías desde el modal', function () {
    Permission::firstOrCreate(['name' => 'inventory.audit.viewAny', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'inventory.audit.create', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ListAudits::class)->assertForbidden();

    $user->givePermissionTo('inventory.audit.viewAny');
    Livewire::test(ListAudits::class)
        ->call('openCreateModal')
        ->assertForbidden();

    $user->givePermissionTo('inventory.audit.create');
    Livewire::test(ListAudits::class)
        ->call('openCreateModal')
        ->assertOk()
        ->assertSet('showCreateModal', true);
});

test('crea auditorías desde el modal del listado', function () {
    $f = createAuditFixtures();
    Permission::firstOrCreate(['name' => 'inventory.audit.viewAny', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'inventory.audit.create', 'guard_name' => 'web']);
    $f['user']->givePermissionTo(['inventory.audit.viewAny', 'inventory.audit.create']);
    $this->actingAs($f['user']);

    Livewire::test(ListAudits::class)
        ->call('openCreateModal')
        ->set('form.name', 'Auditoría creada desde el modal')
        ->set('form.scope_type', 'unit')
        ->set('form.scope_unit_id', $f['unit']->id)
        ->set('form.responsible_user_id', $f['auditor']->id)
        ->call('saveAudit')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(AssetAudit::where('name', 'Auditoría creada desde el modal')->exists())->toBeTrue();
});

test('actualiza borradores y cancela con motivo', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));

    $updated = (new UpdateAssetAuditAction)->execute(UpdateAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'name' => 'Nombre actualizado de auditoría',
    ]));
    expect($updated->name)->toBe('Nombre actualizado de auditoría');

    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    expect(fn () => (new UpdateAssetAuditAction)->execute(UpdateAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'name' => 'Cambio tardío no permitido',
    ])))->toThrow(RuntimeException::class, 'no admite la acción actualizar');

    expect(fn () => (new CancelAssetAuditAction)->execute(CancelAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $cancelled = (new CancelAssetAuditAction)->execute(CancelAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Alcance mal definido',
    ]));
    expect($cancelled->status)->toBe(AssetAuditStatus::Cancelled);
});

test('genera snapshot por unidad sin intrusos ni retirados', function () {
    $f = createAuditFixtures();
    Event::fake();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new ScheduleAssetAuditAction)->execute(ScheduleAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'scheduled_at' => now()->addDay()->toDateString(),
        'scheduled_by' => $f['user']->id,
    ]));

    $started = (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    expect($started->status)->toBe(AssetAuditStatus::InProgress);
    expect($started->items()->count())->toBe(1);
    expect($started->items()->whereNull('asset_id')->count())->toBe(0);

    $item = $started->items()->first();
    expect($item->expected_code)->toBe($f['asset']->code);
    expect($item->expected_location_id)->toBe($f['asset']->location_id);

    Event::assertDispatched(AssetAuditStarted::class);

    expect(fn () => (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción iniciar');
});

test('congela el snapshot frente a cambios posteriores', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    DB::table('assets')->where('id', $f['asset']->id)->update(['location_id' => $f['otherLocation']->id]);

    $item = $audit->items()->first();
    expect((int) $item->expected_location_id)->toBe((int) $f['location']->id);
});

test('verifica activos coincidentes y clasifica diferencias', function () {
    $f = createAuditFixtures();
    Event::fake();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f, [
        'scope_type' => 'selection',
        'scope_unit_id' => null,
        'scope_asset_ids' => [$f['asset']->id],
    ])));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    $verified = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f)));

    expect($verified->result)->toBe(AssetAuditItemResult::Verified);
    Event::assertDispatched(AssetAuditItemVerified::class);

    $location = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_location_id' => $f['otherLocation']->id,
        'correction_reason' => 'Se corrigió la ubicación observada',
    ])));
    expect($location->result)->toBe(AssetAuditItemResult::LocationMismatch);
    expect($location->corrected_by)->toBe($f['auditor']->id);

    $condition = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_condition' => 'poor',
        'correction_reason' => 'Inspección física detallada',
    ])));
    expect($condition->result)->toBe(AssetAuditItemResult::ConditionMismatch);

    $both = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_location_id' => $f['otherLocation']->id,
        'observed_condition' => 'poor',
        'correction_reason' => 'Doble discrepancia confirmada',
    ])));
    expect($both->result)->toBe(AssetAuditItemResult::MultipleMismatches);
});

test('registra no localizados y revisiones explícitas', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f, [
        'scope_type' => 'selection',
        'scope_unit_id' => null,
        'scope_asset_ids' => [$f['asset']->id],
    ])));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    $missing = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray([
        'item_id' => $item->id,
        'verified_by' => $f['auditor']->id,
        'not_found' => true,
        'observations' => 'Bien no localizado en el sitio',
    ]));
    expect($missing->result)->toBe(AssetAuditItemResult::NotFound);

    $review = (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'requires_review' => true,
        'correction_reason' => 'Se requiere segunda visita',
    ])));
    expect($review->result)->toBe(AssetAuditItemResult::RequiresReview);
});

test('registra hallazgos y evita duplicados', function () {
    $f = createAuditFixtures();
    Event::fake();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $finding = (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
        'audit_id' => $audit->id,
        'finding_type' => 'unidentified',
        'registered_by' => $f['auditor']->id,
        'observed_description' => 'Monitor sin placa en bodega',
        'observed_location_id' => $f['otherLocation']->id,
    ]));
    expect($finding->result)->toBe(AssetAuditItemResult::Unregistered);
    expect($finding->asset_id)->toBeNull();

    Event::assertDispatched(AssetAuditFindingRegistered::class);

    $secondFinding = (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
        'audit_id' => $audit->id,
        'finding_type' => 'possible_duplicate',
        'registered_by' => $f['auditor']->id,
        'observed_code' => 'INV-DUP-001',
        'observed_description' => 'Duplicado de prueba',
    ]));
    expect($secondFinding->result)->toBe(AssetAuditItemResult::Unregistered);

    expect(fn () => (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
        'audit_id' => $audit->id,
        'finding_type' => 'possible_duplicate',
        'registered_by' => $f['auditor']->id,
        'observed_code' => 'INV-DUP-001',
        'observed_description' => 'Otro duplicado',
    ])))->toThrow(RuntimeException::class, 'hallazgo');
});

test('rechaza verificaciones fuera de trabajo de campo', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f)));

    (new CompleteAssetAuditAction)->execute(CompleteAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'completed_by' => $f['user']->id,
    ]));
    (new ApproveAssetAuditAction)->execute(ApproveAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'approved_by' => $f['user']->id,
    ]));
    (new CloseAssetAuditAction)->execute(CloseAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'closed_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    expect(fn () => (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f))))
        ->toThrow(RuntimeException::class, 'no admite verificaciones');
});

test('completa, revisa, aprueba y cierra con conciliación', function () {
    $f = createAuditFixtures();
    Event::fake();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    expect(fn () => (new CompleteAssetAuditAction)->execute(CompleteAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'completed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'pendientes');

    $item = $audit->items()->first();
    (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_location_id' => $f['otherLocation']->id,
    ])));

    (new CompleteAssetAuditAction)->execute(CompleteAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'completed_by' => $f['user']->id,
    ]));
    expect($audit->refresh()->status)->toBe(AssetAuditStatus::UnderReview);
    Event::assertDispatched(AssetAuditSubmittedForReview::class);

    expect(fn () => (new CloseAssetAuditAction)->execute(CloseAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción cerrar');

    expect(fn () => (new RejectAssetAuditAction)->execute(RejectAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'rejected_by' => $f['user']->id,
        'rejection_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    (new RejectAssetAuditAction)->execute(RejectAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'rejected_by' => $f['user']->id,
        'rejection_reason' => 'Falta evidencia fotográfica',
    ]));
    expect($audit->refresh()->status)->toBe(AssetAuditStatus::InProgress);

    (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_location_id' => $f['otherLocation']->id,
        'correction_reason' => 'Discrepancia confirmada tras revisión',
    ])));
    (new CompleteAssetAuditAction)->execute(CompleteAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'completed_by' => $f['user']->id,
    ]));
    (new ApproveAssetAuditAction)->execute(ApproveAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'approved_by' => $f['user']->id,
        'approval_comments' => 'Conforme',
    ]));

    $mismatch = $audit->items()->first();
    expect($mismatch->result)->toBe(AssetAuditItemResult::LocationMismatch);

    expect(fn () => (new CloseAssetAuditAction)->execute(CloseAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'closed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'resolución abierta');

    (new ResolveAssetAuditItemAction)->execute(ResolveAssetAuditItemDTO::fromArray([
        'item_id' => $mismatch->id,
        'resolution_status' => 'resolved',
        'corrective_action' => 'Transferir el bien a la ubicación encontrada',
        'corrective_reference_type' => 'other',
        'resolved_by' => $f['user']->id,
    ]));

    $closed = (new CloseAssetAuditAction)->execute(CloseAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'closed_by' => $f['user']->id,
    ]));
    expect($closed->status)->toBe(AssetAuditStatus::Closed);

    Event::assertDispatched(AssetAuditClosed::class);
    expect($f['asset']->refresh()->location_id)->toBe($f['location']->id);
});

test('valida referencias correctivas inexistentes', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f, [
        'observed_location_id' => $f['otherLocation']->id,
    ])));

    expect(fn () => (new ResolveAssetAuditItemAction)->execute(ResolveAssetAuditItemDTO::fromArray([
        'item_id' => $item->id,
        'resolution_status' => 'resolved',
        'corrective_action' => 'Referencia inexistente',
        'corrective_reference_type' => 'transfer',
        'corrective_reference_id' => 999999,
        'resolved_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no existe');

    expect(fn () => (new ResolveAssetAuditItemAction)->execute(ResolveAssetAuditItemDTO::fromArray([
        'item_id' => $item->id,
        'resolution_status' => 'resolved',
        'corrective_action' => '',
        'resolved_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'acción correctiva');
});

test('autoriza ejecución y muestra historial en la ficha', function () {
    foreach (['inventory.view', 'inventory.audit.view', 'inventory.audit.verify'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createAuditFixtures();
    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();
    (new VerifyAssetAuditItemAction)->execute(VerifyAssetAuditItemDTO::fromArray(verifyPayload($item, $f)));

    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.view', 'inventory.audit.view']);
    $this->actingAs($user);

    Livewire::test(ExecuteAudit::class, ['audit' => $audit])->assertForbidden();

    $user->givePermissionTo('inventory.audit.verify');
    $summary = (new GetAssetAuditSummaryAction)->execute((int) $audit->id);
    expect($summary['verified'])->toBe(1);
    expect($summary['expected'])->toBe(1);

    Livewire::test(ShowAsset::class, ['asset' => $f['asset']])->assertSee($audit->audit_number);
});

test('rechaza custodio observado ambiguo en verificación', function () {
    foreach (['inventory.audit.verify'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createAuditFixtures();
    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $item = $audit->items()->first();

    $user = User::factory()->create();
    $user->givePermissionTo('inventory.audit.verify');
    $this->actingAs($user);

    Livewire::test(ExecuteAudit::class, ['audit' => $audit])
        ->set('verifyingItemId', $item->id)
        ->set('verifyForm.observed_location_id', $f['location']->id)
        ->set('verifyForm.observed_condition', 'good')
        ->set('verifyForm.observed_custodian_employee_id', $f['employee']->id)
        ->set('verifyForm.observed_custodian_unit_id', $f['unit']->id)
        ->call('verify')
        ->assertHasErrors(['verifyForm.observed_custodian_employee_id' => 'prohibits']);

    expect($item->refresh()->result->value)->toBe('pending');
});

test('la consulta de ítems es eficiente', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    DB::enableQueryLog();
    $items = (new GetAssetAuditItemsAction)->execute((int) $audit->id, ['only_discrepancies' => true]);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($items->total())->toBe(0);
    expect(count($queries))->toBeLessThanOrEqual(3);
});

test('impide borrar el historial de auditorías', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));

    expect(fn () => $audit->delete())->toThrow(RuntimeException::class, 'historial de auditorías');

    $item = AssetAuditItem::query()->create([
        'audit_id' => $audit->id,
        'asset_id' => $f['asset']->id,
        'result' => 'pending',
        'resolution_status' => 'open',
    ]);
    expect(fn () => $item->delete())->toThrow(RuntimeException::class, 'historial de auditorías');
});

test('impide transferencias duplicadas de hallazgos por código', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));

    $code = 'INV-HALL-001';
    (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
        'audit_id' => $audit->id,
        'finding_type' => 'unknown_identification',
        'registered_by' => $f['auditor']->id,
        'observed_code' => $code,
        'observed_description' => 'Equipo desconocido',
    ]));

    expect(fn () => AssetAuditItem::query()->create([
        'audit_id' => $audit->id,
        'asset_id' => null,
        'finding_type' => 'possible_duplicate',
        'observed_code' => $code,
        'result' => 'unregistered',
        'resolution_status' => 'open',
    ]))->toThrow(QueryException::class);
});

test('rechaza crear auditorías cuyo alcance no incluye activos', function () {
    $f = createAuditFixtures();

    $emptyUnit = OrganizationalUnit::query()->create([
        'code' => 'AUD-VACIA-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad sin activos',
        'type' => 'unit',
        'is_active' => true,
    ]);

    expect(fn () => (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f, [
        'name' => 'Auditoría de unidad vacía',
        'scope_unit_id' => $emptyUnit->id,
    ]))))->toThrow(RuntimeException::class, 'no incluye ningún activo');

    expect(AssetAudit::query()->where('name', 'Auditoría de unidad vacía')->exists())->toBeFalse();
});

test('iniciar una auditoría cuyo alcance quedó vacío muestra un error en lugar de un 500', function () {
    $f = createAuditFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray(auditPayload($f)));

    DB::table('assets')->where('id', $f['asset']->id)->update(['organizational_unit_id' => $f['otherUnit']->id]);

    Permission::firstOrCreate(['name' => 'inventory.audit.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'inventory.audit.start', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.audit.view', 'inventory.audit.start']);
    $this->actingAs($user);

    Livewire::test(ShowAudit::class, ['audit' => $audit])
        ->call('start')
        ->assertOk()
        ->assertSee('no incluye ningún activo');

    expect($audit->refresh()->status)->toBe(AssetAuditStatus::Draft);
    expect(AssetAuditItem::query()->where('audit_id', $audit->id)->exists())->toBeFalse();
});
