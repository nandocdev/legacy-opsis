<?php

declare(strict_types=1);

use App\Modules\PersonnelModule\Actions\SyncEmployeeDataWithCiscoAction;
use App\Modules\PersonnelModule\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;

uses(DatabaseTransactions::class);

beforeEach(function () {
    config()->set('services.uccx.url_base', 'https://uccx.test');
    config()->set('services.uccx.username', 'user');
    config()->set('services.uccx.password', 'secret');
    config()->set('services.uccx.max_retries', 0);
});

it('sincroniza en lote los empleados que existen en Cisco', function () {
    $jdoe = Employee::factory()->create([
        'username' => 'jdoe',
        'first_name' => 'Old',
        'last_name' => 'Name',
    ]);

    $asmith = Employee::factory()->create([
        'username' => 'asmith',
        'first_name' => 'Old',
        'last_name' => 'Name',
    ]);

    Http::fake([
        'https://uccx.test/Users' => Http::response(<<<'XML'
            <Users>
                <User>
                    <loginId>jdoe</loginId>
                    <firstName>John</firstName>
                    <lastName>Doe</lastName>
                </User>
                <User>
                    <loginId>asmith</loginId>
                    <firstName>Alice</firstName>
                    <lastName>Smith</lastName>
                </User>
                <User>
                    <loginId>ghost</loginId>
                    <firstName>Ghost</firstName>
                </User>
            </Users>
            XML),
    ]);

    $stats = app(SyncEmployeeDataWithCiscoAction::class)->execute();

    expect($stats['total_cisco_users'])->toBe(3)
        ->and($stats['updated_employees'])->toBe(2)
        ->and($stats['unmatched_users'])->toBe(1);

    expect($jdoe->fresh())
        ->first_name->toBe('John')
        ->last_name->toBe('Doe');

    expect($asmith->fresh())
        ->first_name->toBe('Alice')
        ->last_name->toBe('Smith');
});
