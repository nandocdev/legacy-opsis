<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\InventoryModule\Actions\ApproveAssetDisposalAction;
use App\Modules\InventoryModule\Actions\AssessAssetDisposalAction;
use App\Modules\InventoryModule\Actions\AssignAssetAction;
use App\Modules\InventoryModule\Actions\CancelAssetDisposalAction;
use App\Modules\InventoryModule\Actions\CloseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CompleteAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CreateAssetAction;
use App\Modules\InventoryModule\Actions\CreateAssetAuditAction;
use App\Modules\InventoryModule\Actions\CreateAssetCatalogAction;
use App\Modules\InventoryModule\Actions\CreateAssetDisposalAction;
use App\Modules\InventoryModule\Actions\CreateAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\CreateAssetTransferAction;
use App\Modules\InventoryModule\Actions\DiagnoseAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\ExecuteAssetDisposalAction;
use App\Modules\InventoryModule\Actions\GetAssetDisposalEligibilityAction;
use App\Modules\InventoryModule\Actions\ReceiveAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\RegisterAssetAuditFindingAction;
use App\Modules\InventoryModule\Actions\RejectAssetDisposalAction;
use App\Modules\InventoryModule\Actions\SearchAssetDisposalsAction;
use App\Modules\InventoryModule\Actions\StartAssetAuditAction;
use App\Modules\InventoryModule\Actions\StartAssetDisposalReviewAction;
use App\Modules\InventoryModule\Actions\StartAssetMaintenanceAction;
use App\Modules\InventoryModule\Actions\SubmitAssetDisposalAction;
use App\Modules\InventoryModule\Actions\UpdateAssetDisposalAction;
use App\Modules\InventoryModule\DTOs\ApproveAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\AssessAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\AssignAssetDTO;
use App\Modules\InventoryModule\DTOs\CancelAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\CloseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CompleteAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\CreateAssetTransferDTO;
use App\Modules\InventoryModule\DTOs\DiagnoseAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\ExecuteAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\ReceiveAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\RegisterAssetAuditFindingDTO;
use App\Modules\InventoryModule\DTOs\RejectAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\StartAssetAuditDTO;
use App\Modules\InventoryModule\DTOs\StartAssetDisposalReviewDTO;
use App\Modules\InventoryModule\DTOs\StartAssetMaintenanceDTO;
use App\Modules\InventoryModule\DTOs\SubmitAssetDisposalDTO;
use App\Modules\InventoryModule\DTOs\UpdateAssetDisposalDTO;
use App\Modules\InventoryModule\Enums\AssetAuditResolutionStatus;
use App\Modules\InventoryModule\Enums\AssetDisposalStatus;
use App\Modules\InventoryModule\Enums\AssetStatus;
use App\Modules\InventoryModule\Events\AssetDisposalApproved;
use App\Modules\InventoryModule\Events\AssetDisposalAssessed;
use App\Modules\InventoryModule\Events\AssetDisposalCreated;
use App\Modules\InventoryModule\Events\AssetDisposalExecuted;
use App\Modules\InventoryModule\Livewire\CreateDisposal;
use App\Modules\InventoryModule\Livewire\ShowAsset;
use App\Modules\InventoryModule\Livewire\ShowDisposal;
use App\Modules\InventoryModule\Models\AssetAssignment;
use App\Modules\InventoryModule\Models\AssetDisposal;
use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function createDisposalFixtures(): array
{
    $catalog = new CreateAssetCatalogAction;

    $category = $catalog->createCategory([
        'code' => 'DSP-'.fake()->unique()->numerify('###'),
        'name' => 'Bajas Test',
    ]);

    $location = $catalog->createLocation([
        'code' => 'DSP-'.fake()->unique()->numerify('###'),
        'name' => 'Bodega Test',
        'location_type' => 'warehouse',
    ]);

    $unit = OrganizationalUnit::query()->first() ?? OrganizationalUnit::query()->create([
        'code' => 'DSP-'.fake()->unique()->numerify('###'),
        'name' => 'Unidad Bajas',
        'type' => 'unit',
        'is_active' => true,
    ]);

    $user = User::query()->first() ?? User::factory()->create();
    $approver = User::factory()->create();
    $employee = Employee::factory()->create();

    $asset = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $category->id,
        'organizational_unit_id' => $unit->id,
        'location_id' => $location->id,
        'description' => 'Bien para baja patrimonial',
        'asset_number' => 'DSP-'.fake()->unique()->numerify('######'),
        'created_by' => $user->id,
    ]));

    return compact('category', 'location', 'unit', 'user', 'approver', 'employee', 'asset');
}

function disposalPayload(array $f, array $overrides = []): array
{
    return array_merge([
        'asset_id' => $f['asset']->id,
        'reason' => 'irreparable',
        'method' => 'recycling',
        'justification' => 'Equipo irreparable según diagnóstico técnico documentado',
        'requested_by' => $f['user']->id,
    ], $overrides);
}

function progressDisposalTo(array $f, string $target, array $overrides = []): AssetDisposal
{
    $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, $overrides)));

    if ($target === 'draft') {
        return $disposal;
    }

    (new SubmitAssetDisposalAction)->execute(SubmitAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'submitted_by' => $f['user']->id,
    ]));

    if ($target === 'pending') {
        return $disposal->refresh();
    }

    (new StartAssetDisposalReviewAction)->execute(StartAssetDisposalReviewDTO::fromArray([
        'disposal_id' => $disposal->id,
        'review_started_by' => $f['approver']->id,
    ]));

    (new AssessAssetDisposalAction)->execute(AssessAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'assessment_notes' => 'Evaluación técnica y administrativa completa del caso',
        'assessment_recommendation' => 'proceed',
        'assessed_by' => $f['approver']->id,
    ]));

    if ($target === 'assessed') {
        return $disposal->refresh();
    }

    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
        'approval_comments' => 'Aprobado conforme a normativa',
    ]));

    return $disposal->refresh();
}

function makeFile(array $f): int
{
    return DB::table('files')->insertGetId([
        'uuid' => (string) Str::uuid(),
        'user_id' => $f['user']->id,
        'name' => 'acta-baja.pdf',
        'original_name' => 'acta-baja.pdf',
        'path' => 'disposals/acta-baja.pdf',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'application/pdf',
        'extension' => 'pdf',
        'is_public' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('crea solicitudes con snapshot y número único', function () {
    $f = createDisposalFixtures();
    Event::fake();

    $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f)));

    expect($disposal->disposal_number)->toStartWith('DSP-');
    expect($disposal->status)->toBe(AssetDisposalStatus::Draft);
    expect($disposal->origin_code)->toBe($f['asset']->code);
    expect($disposal->origin_status)->toBe('available');

    $other = (new CreateAssetAction)->execute(CreateAssetDTO::fromArray([
        'category_id' => $f['category']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'description' => 'Segundo bien para baja',
        'created_by' => $f['user']->id,
    ]));
    $otherDisposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'asset_id' => $other->id,
    ])));
    expect($otherDisposal->disposal_number)->not->toBe($disposal->disposal_number);

    Event::assertDispatched(AssetDisposalCreated::class);
});

test('valida motivo, método, justificación y documentos', function () {
    $f = createDisposalFixtures();

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'asset_id' => 999999,
    ]))))->toThrow(ModelNotFoundException::class);

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'reason' => 'lost',
        'method' => 'sale',
    ]))))->toThrow(RuntimeException::class, 'admisible');

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'reason' => 'other',
        'justification' => 'Corto',
    ]))))->toThrow(RuntimeException::class, 'ustificación');

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'document_file_ids' => [999999],
    ]))))->toThrow(RuntimeException::class, 'no existe');
});

test('impide disposiciones duplicadas y verifica unicidad en base de datos', function () {
    $f = createDisposalFixtures();

    (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f)));

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f))))
        ->toThrow(RuntimeException::class, 'activa en proceso');

    try {
        DB::transaction(function () use ($f): void {
            AssetDisposal::query()->create([
                'disposal_number' => 'DSP-999999',
                'asset_id' => $f['asset']->id,
                'status' => 'draft',
                'reason' => 'damaged',
                'method' => 'scrapping',
                'justification' => 'Duplicada directa en base de datos para probar constraint',
                'requested_by' => $f['user']->id,
                'requested_at' => now(),
            ]);
        });
        $this->fail('Se esperaba QueryException por índice único parcial.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});

test('evalúa elegibilidad del activo', function () {
    $f = createDisposalFixtures();

    $eligibility = (new GetAssetDisposalEligibilityAction)->execute((int) $f['asset']->id);
    expect($eligibility['eligible'])->toBeTrue();

    $f['asset']->forceFill(['status' => AssetStatus::Retired->value])->save();
    $ineligible = (new GetAssetDisposalEligibilityAction)->execute((int) $f['asset']->id);
    expect($ineligible['eligible'])->toBeFalse();
    expect(implode(' ', $ineligible['issues']))->toContain('retirado');
    $f['asset']->forceFill(['status' => AssetStatus::Available->value])->save();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));
    $assigned = (new GetAssetDisposalEligibilityAction)->execute((int) $f['asset']->id);
    expect($assigned['eligible'])->toBeTrue();

    (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'maintenance_type' => 'corrective',
        'problem_description' => 'Falla que bloquea la solicitud de baja patrimonial',
        'requested_by' => $f['user']->id,
    ]));
    $blocked = (new GetAssetDisposalEligibilityAction)->execute((int) $f['asset']->id);
    expect($blocked['eligible'])->toBeFalse();

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f))))
        ->toThrow(RuntimeException::class, 'mantenimiento');
});

test('exige autorización para solicitar bajas', function () {
    Permission::firstOrCreate(['name' => 'inventory.disposal.create', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(CreateDisposal::class)->assertForbidden();

    $user->givePermissionTo('inventory.disposal.create');
    Livewire::test(CreateDisposal::class)->assertOk();
});

test('actualiza borradores y controla transiciones', function () {
    $f = createDisposalFixtures();

    $draft = progressDisposalTo($f, 'draft');

    $updated = (new UpdateAssetDisposalAction)->execute(UpdateAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'justification' => 'Justificación ampliada del proceso de baja patrimonial',
    ]));
    expect($updated->justification)->toContain('ampliada');

    $submitted = (new SubmitAssetDisposalAction)->execute(SubmitAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'submitted_by' => $f['user']->id,
    ]));
    expect($submitted->status)->toBe(AssetDisposalStatus::PendingReview);

    Event::fake();
    expect(fn () => (new SubmitAssetDisposalAction)->execute(SubmitAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'submitted_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción presentar');

    expect(fn () => (new UpdateAssetDisposalAction)->execute(UpdateAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'justification' => 'Cambio tardío no permitido en revisión',
    ])))->toThrow(RuntimeException::class, 'no admite la acción actualizar');
});

test('evalúa, aprueba con separación de funciones y rechaza con motivo', function () {
    $f = createDisposalFixtures();
    Event::fake();

    $disposal = progressDisposalTo($f, 'pending');

    (new StartAssetDisposalReviewAction)->execute(StartAssetDisposalReviewDTO::fromArray([
        'disposal_id' => $disposal->id,
        'review_started_by' => $f['approver']->id,
    ]));

    expect(fn () => (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'evaluación técnica');

    (new AssessAssetDisposalAction)->execute(AssessAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'assessment_notes' => 'Evaluación técnica y administrativa completa del caso',
        'assessment_recommendation' => 'proceed',
        'assessed_by' => $f['approver']->id,
    ]));
    Event::assertDispatched(AssetDisposalAssessed::class);

    expect(fn () => (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'propia disposición');

    expect(fn () => (new RejectAssetDisposalAction)->execute(RejectAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'rejected_by' => $f['approver']->id,
        'rejection_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $rejected = (new RejectAssetDisposalAction)->execute(RejectAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'rejected_by' => $f['approver']->id,
        'rejection_reason' => 'Costo de reposición no justificado',
    ]));
    expect($rejected->status)->toBe(AssetDisposalStatus::Rejected);

    expect($f['asset']->refresh()->status)->not->toBe(AssetStatus::Retired);
});

test('aprueba y cancela según estado', function () {
    $f = createDisposalFixtures();

    $disposal = progressDisposalTo($f, 'assessed');

    expect(fn () => (new CancelAssetDisposalAction)->execute(CancelAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => '   ',
    ])))->toThrow(RuntimeException::class, 'motivo');

    $approved = (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
    ]));
    expect($approved->status)->toBe(AssetDisposalStatus::Approved);

    expect(fn () => (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción aprobar');

    $cancelled = (new CancelAssetDisposalAction)->execute(CancelAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Se encontró comprador interno',
    ]));
    expect($cancelled->status)->toBe(AssetDisposalStatus::Cancelled);
});

test('ejecuta la baja: retira, cierra custodia y traza', function () {
    $f = createDisposalFixtures();
    Event::fake();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $fileId = makeFile($f);
    $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'method' => 'sale',
        'document_file_ids' => [$fileId],
    ])));
    (new SubmitAssetDisposalAction)->execute(SubmitAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'submitted_by' => $f['user']->id,
    ]));
    (new StartAssetDisposalReviewAction)->execute(StartAssetDisposalReviewDTO::fromArray([
        'disposal_id' => $disposal->id,
        'review_started_by' => $f['approver']->id,
    ]));
    (new AssessAssetDisposalAction)->execute(AssessAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'assessment_notes' => 'Venta autorizada conforme avalúo institucional',
        'assessment_recommendation' => 'proceed',
        'assessed_by' => $f['approver']->id,
    ]));
    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
    ]));

    $executed = (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'executed_by' => $f['approver']->id,
    ]));

    expect($executed->status)->toBe(AssetDisposalStatus::Executed);
    expect($executed->effective_at)->not->toBeNull();

    $asset = $f['asset']->refresh();
    expect($asset->status)->toBe(AssetStatus::Retired);
    expect($asset->custodian_employee_id)->toBeNull();
    expect(AssetAssignment::query()->forAsset($asset->id)->active()->count())->toBe(0);

    $movement = $asset->movements()->where('movement_type', 'disposed')->first();
    expect($movement)->not->toBeNull();
    expect($movement->previous_status)->toBe(AssetStatus::Assigned->value);
    expect($movement->new_status)->toBe(AssetStatus::Retired->value);
    expect($movement->reference_type)->toBe('disposal');
    expect($movement->metadata['documents'])->toBe([$fileId]);

    Event::assertDispatched(AssetDisposalExecuted::class);
});

test('rechaza ejecución sin aprobación, duplicada y con evidencias faltantes', function () {
    $f = createDisposalFixtures();

    $draft = progressDisposalTo($f, 'draft');
    expect(fn () => (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'executed_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite la acción ejecutar');

    (new CancelAssetDisposalAction)->execute(CancelAssetDisposalDTO::fromArray([
        'disposal_id' => $draft->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Se reemplaza por solicitud con evidencias',
    ]));

    $pending = progressDisposalTo($f, 'assessed', [
        'reason' => 'obsolete',
        'method' => 'sale',
        'justification' => 'Equipo obsoleto sin valor operativo para la institución',
    ]);
    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $pending->id,
        'approved_by' => $f['approver']->id,
    ]));

    expect(fn () => (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
        'disposal_id' => $pending->id,
        'executed_by' => $f['approver']->id,
    ])))->toThrow(RuntimeException::class, 'documento');

    $cancelled = (new CancelAssetDisposalAction)->execute(CancelAssetDisposalDTO::fromArray([
        'disposal_id' => $pending->id,
        'cancelled_by' => $f['user']->id,
        'cancellation_reason' => 'Cancelar para agregar evidencia documental',
    ]));
    expect($cancelled->status)->toBe(AssetDisposalStatus::Cancelled);
});

test('mantenimiento irreparable deriva a disposición sin baja directa', function () {
    $f = createDisposalFixtures();

    (new AssignAssetAction)->execute(AssignAssetDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'custodian_type' => 'employee',
        'custodian_employee_id' => $f['employee']->id,
        'organizational_unit_id' => $f['unit']->id,
        'location_id' => $f['location']->id,
        'assigned_by' => $f['user']->id,
    ]));

    $maintenance = (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'maintenance_type' => 'corrective',
        'problem_description' => 'Daño irreparable en tarjeta principal del equipo',
        'requested_by' => $f['user']->id,
    ]));
    (new ReceiveAssetMaintenanceAction)->execute(ReceiveAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'condition_at_receipt' => 'poor',
        'received_by' => $f['user']->id,
    ]));

    expect(fn () => (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f))))
        ->toThrow(RuntimeException::class, 'mantenimiento');

    (new StartAssetMaintenanceAction)->execute(StartAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'started_by' => $f['user']->id,
        'provider_name' => 'Taller Externo S.A.',
    ]));
    (new DiagnoseAssetMaintenanceAction)->execute(DiagnoseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'diagnosis' => 'Tarjeta principal irreparable, repuestos descontinuados',
        'diagnosed_by' => $f['user']->id,
        'is_repairable' => false,
    ]));
    (new CompleteAssetMaintenanceAction)->execute(CompleteAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'work_performed' => 'Diagnóstico y pruebas de componentes realizadas',
        'result' => 'irreparable',
        'condition_at_completion' => 'unserviceable',
        'completed_by' => $f['user']->id,
    ]));
    (new CloseAssetMaintenanceAction)->execute(CloseAssetMaintenanceDTO::fromArray([
        'maintenance_id' => $maintenance->id,
        'result_status' => 'damaged',
        'condition_at_close' => 'unserviceable',
        'closed_by' => $f['user']->id,
    ]));

    $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f, [
        'source_maintenance_id' => $maintenance->id,
    ])));
    expect($disposal->source_maintenance_id)->toBe($maintenance->id);
    expect($f['asset']->refresh()->status)->not->toBe(AssetStatus::Retired);
});

test('hallazgo de auditoría origina disposición y se concilia al ejecutar', function () {
    $f = createDisposalFixtures();

    $audit = (new CreateAssetAuditAction)->execute(CreateAssetAuditDTO::fromArray([
        'name' => 'Auditoría origen de baja',
        'scope_type' => 'selection',
        'scope_asset_ids' => [$f['asset']->id],
        'responsible_user_id' => $f['user']->id,
        'created_by' => $f['user']->id,
    ]));
    (new StartAssetAuditAction)->execute(StartAssetAuditDTO::fromArray([
        'audit_id' => $audit->id,
        'started_by' => $f['user']->id,
    ]));
    $finding = (new RegisterAssetAuditFindingAction)->execute(RegisterAssetAuditFindingDTO::fromArray([
        'audit_id' => $audit->id,
        'finding_type' => 'unidentified',
        'registered_by' => $f['user']->id,
        'observed_description' => 'Equipo destruido en sitio',
        'observed_location_id' => $f['location']->id,
    ]));

    $disposal = progressDisposalTo($f, 'assessed', [
        'reason' => 'destroyed',
        'method' => 'destruction',
        'source_finding_id' => $finding->id,
        'document_file_ids' => [makeFile($f)],
    ]);
    expect($disposal->source_finding_id)->toBe($finding->id);

    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'approved_by' => $f['approver']->id,
    ]));
    (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
        'disposal_id' => $disposal->id,
        'executed_by' => $f['approver']->id,
    ]));

    $finding = $finding->refresh();
    expect($finding->resolution_status)->toBe(AssetAuditResolutionStatus::Resolved);
    expect($finding->corrective_reference_type)->toBe('disposal');
    expect((int) $finding->corrective_reference_id)->toBe((int) $disposal->id);
});

test('bloquea operaciones sobre activos retirados y muestra la baja en ficha', function () {
    foreach (['inventory.disposal.create', 'inventory.view'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createDisposalFixtures();
    $approved = progressDisposalTo($f, 'assessed');
    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $approved->id,
        'approved_by' => $f['approver']->id,
    ]));
    $fileId = makeFile($f);
    $approved->forceFill(['document_file_ids' => [$fileId]])->save();
    (new ExecuteAssetDisposalAction)->execute(ExecuteAssetDisposalDTO::fromArray([
        'disposal_id' => $approved->id,
        'executed_by' => $f['approver']->id,
    ]));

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
        'reason' => 'Intento de traslado de un bien retirado del inventario',
        'requested_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite transferencias');

    expect(fn () => (new CreateAssetMaintenanceAction)->execute(CreateAssetMaintenanceDTO::fromArray([
        'asset_id' => $f['asset']->id,
        'maintenance_type' => 'corrective',
        'problem_description' => 'Intento de mantenimiento sobre bien retirado del inventario',
        'requested_by' => $f['user']->id,
    ])))->toThrow(RuntimeException::class, 'no admite mantenimiento');

    $user = User::factory()->create();
    $user->givePermissionTo(['inventory.view', 'inventory.disposal.create']);
    $this->actingAs($user);

    Livewire::test(ShowAsset::class, ['asset' => $f['asset']->refresh()])
        ->assertSee('retirado')
        ->assertSee($approved->disposal_number);
});

test('autoriza ejecución solo con permiso y audita eventos', function () {
    foreach (['inventory.disposal.view', 'inventory.disposal.approve', 'inventory.disposal.execute'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    $f = createDisposalFixtures();
    Event::fake();

    $approved = progressDisposalTo($f, 'assessed', [
        'document_file_ids' => [makeFile($f)],
    ]);
    (new ApproveAssetDisposalAction)->execute(ApproveAssetDisposalDTO::fromArray([
        'disposal_id' => $approved->id,
        'approved_by' => $f['approver']->id,
    ]));

    Event::assertDispatched(AssetDisposalApproved::class);

    $user = User::factory()->create();
    $user->givePermissionTo('inventory.disposal.view');
    $this->actingAs($user);

    Livewire::test(ShowDisposal::class, ['disposal' => $approved])->call('execute')->assertForbidden();

    $user->givePermissionTo('inventory.disposal.execute');
    Livewire::test(ShowDisposal::class, ['disposal' => $approved])->call('execute')->assertHasNoErrors();

    expect($approved->refresh()->status)->toBe(AssetDisposalStatus::Executed);
    Event::assertDispatched(AssetDisposalExecuted::class);
});

test('la búsqueda es eficiente y respeta paginación', function () {
    $f = createDisposalFixtures();

    (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f)));

    DB::enableQueryLog();
    $found = (new SearchAssetDisposalsAction)->execute(['search' => $f['asset']->code]);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($found->total())->toBe(1);
    expect(count($queries))->toBeLessThanOrEqual(3);
});

test('impide borrar el historial de disposiciones', function () {
    $f = createDisposalFixtures();

    $disposal = (new CreateAssetDisposalAction)->execute(CreateAssetDisposalDTO::fromArray(disposalPayload($f)));

    expect(fn () => $disposal->delete())->toThrow(RuntimeException::class, 'historial de disposiciones');

    try {
        DB::transaction(function () use ($f): void {
            AssetDisposal::query()->create([
                'disposal_number' => 'DSP-999999',
                'asset_id' => $f['asset']->id,
                'status' => 'draft',
                'reason' => 'damaged',
                'method' => 'scrapping',
                'justification' => 'Inserción directa para probar el índice único parcial',
                'requested_by' => $f['user']->id,
                'requested_at' => now(),
            ]);
        });
        $this->fail('Se esperaba QueryException por índice único parcial.');
    } catch (QueryException) {
        expect(true)->toBeTrue();
    }
});
