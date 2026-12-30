<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Actions\ApproveShiftSwapAction;
use App\Modules\WfmModule\Actions\ValidateShiftSwapRestrictionsAction;
use App\Modules\WfmModule\Livewire\OperationalSettings;
use App\Modules\WfmModule\Models\AbsenceReasonCode;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\ScheduleException;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function setSwapSetting(string $key, string $value, string $description = ''): void
{
    OperationalSetting::updateOrCreate(
        ['key' => $key],
        [
            'value' => $value,
            'description' => $description ?: $key,
            'category' => 'shift_swap',
        ],
    );
}

function makeRestrictedSwapParticipants(?Team $teamA = null, ?Team $teamB = null): array
{
    $teamA ??= Team::firstOrCreate(['name' => 'Equipo Alpha']);
    $teamB ??= Team::firstOrCreate(['name' => 'Equipo Beta']);

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $empA = Employee::factory()->create(['user_id' => $userA->id, 'team_id' => $teamA->id]);
    $empB = Employee::factory()->create(['user_id' => $userB->id, 'team_id' => $teamB->id]);

    return [$userA, $userB, $empA, $empB, $teamA, $teamB];
}

test('team monthly swap limit blocks when reached and allows other months or rejected swaps', function () {
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY, '2');
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS, '0');

    [$userA, $userB, , , $teamA] = makeRestrictedSwapParticipants();
    $userC = User::factory()->create();
    Employee::factory()->create(['user_id' => $userC->id, 'team_id' => $teamA->id]);

    $targetDate = now()->startOfMonth()->addDays(10);

    // 2 swaps activos en el mes
    ShiftSwapRequest::create([
        'requester_id' => $userA->id,
        'recipient_id' => $userB->id,
        'start_date' => $targetDate->toDateString(),
        'end_date' => $targetDate->toDateString(),
        'status' => 'approved',
    ]);
    ShiftSwapRequest::create([
        'requester_id' => $userC->id,
        'recipient_id' => $userB->id,
        'start_date' => $targetDate->copy()->addDay()->toDateString(),
        'end_date' => $targetDate->copy()->addDay()->toDateString(),
        'status' => 'pending',
    ]);
    // 1 rechazado no debe contar para el límite
    ShiftSwapRequest::create([
        'requester_id' => $userA->id,
        'recipient_id' => $userB->id,
        'start_date' => $targetDate->copy()->addDays(2)->toDateString(),
        'end_date' => $targetDate->copy()->addDays(2)->toDateString(),
        'status' => 'rejected',
    ]);

    $action = app(ValidateShiftSwapRestrictionsAction::class);

    // Mismo mes -> bloquea
    expect(fn () => $action->execute($userA->id, $userB->id, $targetDate->copy()->addDays(3)))
        ->toThrow(\RuntimeException::class, 'límite mensual');

    // Mes siguiente -> permite
    expect(fn () => $action->execute($userA->id, $userB->id, $targetDate->copy()->addMonth()))
        ->not->toThrow(\RuntimeException::class);

    // Con límite en 0 -> sin límite
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY, '0');
    expect(fn () => $action->execute($userA->id, $userB->id, $targetDate->copy()->addDays(3)))
        ->not->toThrow(\RuntimeException::class);
});

test('unexcused absence on an approved swap puts operator on cooldown', function () {
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY, '0');
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS, '30');

    [$userA, $userB, $empA] = makeRestrictedSwapParticipants();

    $swapDate = now()->subDays(5)->startOfDay();
    ShiftSwapRequest::create([
        'requester_id' => $userA->id,
        'recipient_id' => $userB->id,
        'start_date' => $swapDate->toDateString(),
        'end_date' => $swapDate->toDateString(),
        'status' => 'approved',
    ]);

    $unexcused = AbsenceReasonCode::firstOrCreate(
        ['short_code' => 'A.I.'],
        ['name' => 'AUSENCIA INJUSTIFICADA', 'color' => '#ef4444', 'is_excused' => false, 'requires_attachment' => false],
    );

    ScheduleException::create([
        'employee_id' => $empA->id,
        'absence_reason_code_id' => $unexcused->id,
        'start_at' => $swapDate->copy()->setTime(8, 0),
        'end_at' => $swapDate->copy()->setTime(17, 0),
        'is_full_day' => true,
    ]);

    $action = app(ValidateShiftSwapRestrictionsAction::class);

    // Solicitante inhabilitado
    expect(fn () => $action->execute($userA->id, $userB->id, now()->addDays(2)))
        ->toThrow(\RuntimeException::class, 'No puedes solicitar cambios de turno');

    // Como destinatario también bloqueado
    expect(fn () => $action->execute($userB->id, $userA->id, now()->addDays(2)))
        ->toThrow(\RuntimeException::class, 'inhabilitado');

    // También bloquea aprobación WFM
    $pendingSwap = ShiftSwapRequest::create([
        'requester_id' => $userA->id,
        'recipient_id' => $userB->id,
        'start_date' => now()->addDays(2)->toDateString(),
        'end_date' => now()->addDays(2)->toDateString(),
        'status' => 'accepted',
    ]);
    $approver = User::factory()->create();

    expect(fn () => app(ApproveShiftSwapAction::class)->execute($pendingSwap->id, $approver->id))
        ->toThrow(\RuntimeException::class, 'ausencia injustificada');

    // Con cooldown en 0 -> desactivado
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS, '0');
    expect(fn () => $action->execute($userA->id, $userB->id, now()->addDays(2)))
        ->not->toThrow(\RuntimeException::class);
});

test('excused absence on an approved swap does not trigger cooldown', function () {
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY, '0');
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS, '30');

    [$userA, $userB, $empA] = makeRestrictedSwapParticipants();

    $swapDate = now()->subDays(5)->startOfDay();
    ShiftSwapRequest::create([
        'requester_id' => $userA->id,
        'recipient_id' => $userB->id,
        'start_date' => $swapDate->toDateString(),
        'end_date' => $swapDate->toDateString(),
        'status' => 'approved',
    ]);

    $excused = AbsenceReasonCode::firstOrCreate(
        ['short_code' => 'C.M.'],
        ['name' => 'CERTIFICADO DE INCAPACIDAD', 'color' => '#ef4444', 'is_excused' => true, 'requires_attachment' => true],
    );

    ScheduleException::create([
        'employee_id' => $empA->id,
        'absence_reason_code_id' => $excused->id,
        'start_at' => $swapDate->copy()->setTime(8, 0),
        'end_at' => $swapDate->copy()->setTime(17, 0),
        'is_full_day' => true,
    ]);

    expect(fn () => app(ValidateShiftSwapRestrictionsAction::class)->execute($userA->id, $userB->id, now()->addDays(2)))
        ->not->toThrow(\RuntimeException::class);
});

test('wfm can update shift swap restriction settings from operational settings', function () {
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY, '0');
    setSwapSetting(ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS, '30');

    $wfmUser = User::factory()->create();
    $wfmUser->givePermissionTo('wfm.settings.manage');
    $this->actingAs($wfmUser);

    $component = Livewire::test(OperationalSettings::class);
    $settings = $component->get('shiftSwapSettings');

    foreach ($settings as $idx => $item) {
        if ($item['key'] === ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY) {
            $component->set("shiftSwapSettings.{$idx}.display_value", 5);
        }
        if ($item['key'] === ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS) {
            $component->set("shiftSwapSettings.{$idx}.display_value", 15);
        }
    }

    $component->call('save')->assertHasNoErrors();

    expect(OperationalSetting::where('key', ValidateShiftSwapRestrictionsAction::KEY_MAX_PER_TEAM_MONTHLY)->value('value'))->toBe('5');
    expect(OperationalSetting::where('key', ValidateShiftSwapRestrictionsAction::KEY_ABSENCE_COOLDOWN_DAYS)->value('value'))->toBe('15');
});
