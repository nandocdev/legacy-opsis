<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Livewire\CreateCallRecordPublic;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\ConnectModule\Models\Channel;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    RateLimiter::clear('public-call-record:127.0.0.1');

    $this->channel = Channel::create([
        'id' => Str::ulid(),
        'name' => 'Canal Seguro',
        'description' => 'Canal de pruebas',
        'is_active' => true,
    ]);

    $this->queue = CallQueue::create([
        'name' => 'Cola Segura',
        'description' => 'Cola de pruebas',
        'is_active' => true,
        'channel_id' => $this->channel->id,
    ]);
});

afterEach(function () {
    RateLimiter::clear('public-call-record:127.0.0.1');
});

it('creates a public call record without trusting client supplied employee attribution', function () {
    Employee::factory()->create(['username' => 'agente.ajeno', 'cisco_username' => 'agente.ajeno']);

    Livewire::test(CreateCallRecordPublic::class)
        ->set('telefono', '6612-3456')
        ->set('queueId', $this->queue->id)
        ->call('save')
        ->assertSet('saved', true)
        ->assertSet('errorMessage', null);

    $record = CallRecord::latest('id')->first();

    expect($record)->not->toBeNull()
        ->and($record->employee_id)->toBeNull()
        ->and($record->phone_number)->toBe('6612-3456')
        ->and($record->queue_id)->toBe($this->queue->id);
});

it('attributes an authenticated call record to the authenticated employee', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test(CreateCallRecordPublic::class)
        ->set('telefono', '6612-3457')
        ->set('queueId', $this->queue->id)
        ->call('save')
        ->assertSet('saved', true);

    $record = CallRecord::latest('id')->first();

    expect($record)->not->toBeNull()
        ->and($record->employee_id)->toBe($employee->id);
});

it('rejects submissions that fill the honeypot field', function () {
    Livewire::test(CreateCallRecordPublic::class)
        ->set('website', 'https://spam.test')
        ->set('telefono', '6612-3458')
        ->set('queueId', $this->queue->id)
        ->call('save')
        ->assertSet('saved', false)
        ->assertSet('errorMessage', 'No se pudo procesar la solicitud.');

    expect(CallRecord::count())->toBe(0);
});

it('validates the phone and queue before creating a record', function () {
    Livewire::test(CreateCallRecordPublic::class)
        ->set('telefono', 'abc')
        ->set('queueId', $this->queue->id)
        ->call('save')
        ->assertSet('saved', false);
    expect(CallRecord::count())->toBe(0);

    $inactiveQueue = CallQueue::create([
        'name' => 'Cola Inactiva',
        'description' => 'Cola inactiva de pruebas',
        'is_active' => false,
        'channel_id' => $this->channel->id,
    ]);

    Livewire::test(CreateCallRecordPublic::class)
        ->set('telefono', '6612-3459')
        ->set('queueId', $inactiveQueue->id)
        ->call('save')
        ->assertSet('saved', false);

    expect(CallRecord::count())->toBe(0);
});

it('limits public call record creation requests per ip', function () {
    $component = Livewire::test(CreateCallRecordPublic::class)
        ->set('telefono', '6612-3460')
        ->set('queueId', $this->queue->id);

    for ($i = 0; $i < 5; $i++) {
        $component->call('save');
    }

    expect(CallRecord::count())->toBe(5);

    $component->call('save')
        ->assertSet('errorMessage', 'Demasiadas solicitudes. Intente nuevamente más tarde.');

    expect(CallRecord::count())->toBe(5);
});
