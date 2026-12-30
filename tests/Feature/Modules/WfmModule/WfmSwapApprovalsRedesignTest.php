<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\WfmModule;

use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Livewire\WfmSwapApprovals;
use App\Modules\WfmModule\Models\ShiftSwapRequest;
use App\Shared\Events\ShiftSwapApproved;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeWfmApprovalFixtures(): array
{
    $wfmUser = User::factory()->create();
    $wfmUser->assignRole('wfm');
    Employee::factory()->create(['user_id' => $wfmUser->id]);

    $requesterUser = User::factory()->create();
    $recipientUser = User::factory()->create();
    Employee::factory()->create(['user_id' => $requesterUser->id]);
    Employee::factory()->create(['user_id' => $recipientUser->id]);

    return [$wfmUser, $requesterUser, $recipientUser];
}

function makeWfmSwap(int $requesterId, int $recipientId, string $status = 'accepted'): ShiftSwapRequest
{
    return ShiftSwapRequest::create([
        'requester_id' => $requesterId,
        'recipient_id' => $recipientId,
        'start_date' => now()->addDays(5)->toDateString(),
        'status' => $status,
    ]);
}

test('wfm approvals tray renders kpis filters and list', function () {
    [$wfmUser, $requesterUser, $recipientUser] = makeWfmApprovalFixtures();
    makeWfmSwap($requesterUser->id, $recipientUser->id);

    $this->actingAs($wfmUser);

    Livewire::test(WfmSwapApprovals::class)
        ->assertSee('Aprobar Cambios')
        ->assertSee('Listas para resolver');
});

test('wfm can approve an accepted swap from the tray', function () {
    [$wfmUser, $requesterUser, $recipientUser] = makeWfmApprovalFixtures();
    $swap = makeWfmSwap($requesterUser->id, $recipientUser->id, 'accepted');

    $this->actingAs($wfmUser);

    Event::fake([ShiftSwapApproved::class]);

    Livewire::test(WfmSwapApprovals::class)
        ->call('openDecision', $swap->id, 'approve')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($swap->fresh()->status)->toBe('approved');
});

test('wfm rejection requires a reason', function () {
    [$wfmUser, $requesterUser, $recipientUser] = makeWfmApprovalFixtures();
    $swap = makeWfmSwap($requesterUser->id, $recipientUser->id, 'accepted');

    $this->actingAs($wfmUser);

    Livewire::test(WfmSwapApprovals::class)
        ->call('openDecision', $swap->id, 'reject')
        ->call('confirmDecision')
        ->assertHasErrors(['decisionComment']);

    expect($swap->fresh()->status)->toBe('accepted');

    Livewire::test(WfmSwapApprovals::class)
        ->call('openDecision', $swap->id, 'reject')
        ->set('decisionComment', 'Motivo suficiente de rechazo')
        ->call('confirmDecision')
        ->assertHasNoErrors();

    expect($swap->fresh()->status)->toBe('rejected');
});

test('tray offers no resolve actions for pending peer swaps', function () {
    [$wfmUser, $requesterUser, $recipientUser] = makeWfmApprovalFixtures();
    makeWfmSwap($requesterUser->id, $recipientUser->id, 'pending');

    $this->actingAs($wfmUser);

    Livewire::test(WfmSwapApprovals::class)
        ->assertDontSee('Aprobar y aplicar');
});
