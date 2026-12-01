<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\User;
use App\Modules\NotificationModule\DTOs\RecipientReferences;
use App\Modules\NotificationModule\Services\RecipientResolver;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use Illuminate\Support\Facades\DB;

function resolveVia(array $userIds = [], array $employeeIds = [], array $teamIds = [])
{
    return app(RecipientResolver::class)->resolve(new RecipientReferences($userIds, $employeeIds, $teamIds));
}

it('resuelve usuarios explícitos y normaliza', function () {
    $users = User::factory()->count(3)->create();

    $result = resolveVia(userIds: [$users[2]->id, $users[0]->id, $users[0]->id, 999999]);

    // Duplicados colapsados, inexistentes ignorados, orden determinista por id.
    expect($result->pluck('id')->all())->toBe([$users[0]->id, $users[2]->id]);
});

it('excluye usuarios inactivos', function () {
    $active = User::factory()->create(['is_active' => true]);
    $inactive = User::factory()->create(['is_active' => false]);

    expect(resolveVia(userIds: [$active->id, $inactive->id])->pluck('id')->all())->toBe([$active->id]);
});

it('resuelve empleados hacia su usuario', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id, 'is_active' => true]);
    $orphan = Employee::factory()->create(['user_id' => null]);
    $inactive = Employee::factory()->create(['user_id' => User::factory()->create()->id, 'is_active' => false]);
    $trashed = Employee::factory()->create(['user_id' => User::factory()->create()->id]);
    $trashed->delete();
    $userOfInactiveUser = User::factory()->create(['is_active' => false]);
    $withInactiveUser = Employee::factory()->create(['user_id' => $userOfInactiveUser->id]);

    $result = resolveVia(employeeIds: [$employee->id, $orphan->id, $inactive->id, $trashed->id, $withInactiveUser->id, 999999]);

    expect($result->pluck('id')->all())->toBe([$user->id]);
});

it('resuelve equipos hacia su supervisor sin incluir miembros', function () {
    $supervisor = User::factory()->create();
    $team = Team::factory()->create(['supervisor_id' => $supervisor->id]);

    $memberUser = User::factory()->create();
    $member = Employee::factory()->create(['user_id' => $memberUser->id, 'team_id' => $team->id]);

    $noSupervisor = Team::factory()->create(['supervisor_id' => null]);
    $inactiveSupervisor = User::factory()->create(['is_active' => false]);
    $inactiveSupervised = Team::factory()->create(['supervisor_id' => $inactiveSupervisor->id]);

    $result = resolveVia(teamIds: [$team->id, $noSupervisor->id, $inactiveSupervised->id, 999999]);

    expect($result->pluck('id')->all())->toBe([$supervisor->id])
        ->and($result->contains('id', $memberUser->id))->toBeFalse();
});

it('combina estrategias y elimina duplicados', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $team = Team::factory()->create(['supervisor_id' => $user->id]);
    $other = User::factory()->create();

    $result = resolveVia(userIds: [$user->id, $other->id], employeeIds: [$employee->id], teamIds: [$team->id]);

    expect($result->pluck('id')->all())->toEqualCanonicalizing([$user->id, $other->id])
        ->and($result->pluck('id')->all())->toHaveCount(2);
});

it('devuelve vacío ante referencias vacías o inexistentes', function () {
    expect(resolveVia())->toBeEmpty()
        ->and(resolveVia(userIds: [999999], employeeIds: [999999], teamIds: [999999]))->toBeEmpty();
});

it('resuelve por lotes sin N+1', function () {
    $users = User::factory()->count(5)->create();
    $employees = Employee::factory()->count(5)->create();
    foreach ($employees as $i => $employee) {
        $employee->update(['user_id' => $users[$i]->id]);
    }
    $supervisor = User::factory()->create();
    $teams = Team::factory()->count(5)->create(['supervisor_id' => $supervisor->id]);

    DB::enableQueryLog();

    $result = resolveVia(
        userIds: $users->pluck('id')->all(),
        employeeIds: $employees->pluck('id')->all(),
        teamIds: $teams->pluck('id')->all(),
    );

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    // 1 query empleados + 1 query equipos + 1 query usuarios, con 15 referencias.
    expect($queries)->toHaveCount(3)
        ->and($result->pluck('id')->all())->toEqualCanonicalizing(
            $users->pluck('id')->merge([$supervisor->id])->all()
        );
});
