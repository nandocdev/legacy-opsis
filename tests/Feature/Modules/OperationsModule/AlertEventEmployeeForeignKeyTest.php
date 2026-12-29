<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\OperationsModule\Alerts\Models\AlertEvent;
use App\Modules\OperationsModule\Alerts\Models\AlertRule;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function alertEventRule(): AlertRule
{
    return AlertRule::create([
        'event_type' => 'agent.no_login',
        'label' => 'Sin login',
        'description' => 'Alerta de prueba FK empleado',
        'is_enabled' => true,
        'threshold_seconds' => 300,
        'escalation_minutes' => [],
        'escalation_roles' => [],
        'channels' => ['database'],
        'cooldown_minutes' => 15,
    ]);
}

it('rechaza employee_id que no existe en employees mediante la FK', function () {
    $rule = alertEventRule();

    try {
        AlertEvent::create([
            'alert_rule_id' => $rule->id,
            'employee_id' => 999999999,
            'source' => 'test',
            'message' => 'Alerta con empleado inexistente',
            'level' => 'warning',
            'context' => [],
            'first_triggered_at' => now(),
            'last_triggered_at' => now(),
            'triggered_count' => 1,
        ]);

        $this->fail('Se esperaba una violación de la FK alert_events_employee_id_foreign.');
    } catch (QueryException $exception) {
        expect($exception->getMessage())->toContain('alert_events_employee_id_foreign');
    }

    DB::rollBack();
    DB::beginTransaction();

    expect(AlertEvent::where('source', 'test')->count())->toBe(0);
});

it('convierte employee_id legacy de users a employees y preserva huérfanos en context', function () {
    Schema::table('alert_events', function ($table): void {
        $table->dropForeign(['employee_id']);
    });

    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $rule = alertEventRule();

    $legacyId = DB::table('alert_events')->insertGetId([
        'alert_rule_id' => $rule->id,
        'employee_id' => $user->id,
        'source' => 'legacy-user-id',
        'message' => 'Evento legacy con user_id',
        'level' => 'warning',
        'context' => json_encode([]),
        'first_triggered_at' => now(),
        'last_triggered_at' => now(),
        'triggered_count' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $orphanId = DB::table('alert_events')->insertGetId([
        'alert_rule_id' => $rule->id,
        'employee_id' => 888888888,
        'source' => 'legacy-orphan',
        'message' => 'Evento legacy sin empleado',
        'level' => 'warning',
        'context' => json_encode(['foo' => 'bar']),
        'first_triggered_at' => now(),
        'last_triggered_at' => now(),
        'triggered_count' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require app_path('Modules/OperationsModule/Database/Migrations/2026_12_29_120000_change_alert_events_employee_fk_to_employees.php');
    $migration->up();

    $legacy = DB::table('alert_events')->where('id', $legacyId)->first();
    $orphan = DB::table('alert_events')->where('id', $orphanId)->first();
    $orphanContext = json_decode((string) $orphan->context, true, flags: JSON_THROW_ON_ERROR);

    expect((int) $legacy->employee_id)->toBe($employee->id)
        ->and($orphan->employee_id)->toBeNull()
        ->and($orphanContext['legacy_alert_event_employee_id'])->toBe(888888888)
        ->and($orphanContext['foo'])->toBe('bar');

    $fk = DB::table('pg_constraint')
        ->where('conname', 'alert_events_employee_id_foreign')
        ->where('contype', 'f')
        ->first();

    expect($fk)->not->toBeNull()
        ->and((int) $fk->confrelid)->toBe((int) DB::selectOne("SELECT 'employees'::regclass::oid AS oid")->oid);
});
