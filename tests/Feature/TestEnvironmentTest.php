<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use Illuminate\Support\Facades\DB;

it('ejecuta pruebas sobre PostgreSQL de testing con cola síncrona y cache en memoria', function () {
    expect(app()->environment())->toBe('testing')
        ->and(config('database.default'))->toBe('pgsql')
        ->and(config('database.connections.pgsql.database'))->toBe('opsis_legacy_testing')
        ->and(config('queue.default'))->toBe('sync')
        ->and(config('cache.default'))->toBe('array')
        ->and(config('session.driver'))->toBe('array');

    $version = DB::selectOne('SELECT version() AS version')->version;

    expect($version)->toContain('PostgreSQL');
});

it('mantiene roles y permisos institucionales sembrados durante la suite', function () {
    expect(Role::where('name', 'admin')->exists())->toBeTrue()
        ->and(Role::where('name', 'operator')->exists())->toBeTrue()
        ->and(Permission::where('name', 'admin.system')->exists())->toBeTrue();
});

it('mantiene alineados phpunit.xml, .env.example y el workflow de CI con PostgreSQL', function () {
    $phpunit = file_get_contents(base_path('phpunit.xml'));
    $envExample = file_get_contents(base_path('.env.example'));
    $workflow = file_get_contents(base_path('.github/workflows/tests.yml'));

    expect($phpunit)->toContain('<env name="DB_CONNECTION" value="pgsql"/>')
        ->and($phpunit)->toContain('<env name="DB_DATABASE" value="opsis_legacy_testing"/>')
        ->and($phpunit)->toContain('<env name="QUEUE_CONNECTION" value="sync"/>')
        ->and($envExample)->toContain('DB_CONNECTION=pgsql')
        ->and($workflow)->toContain('image: postgres:16')
        ->and($workflow)->toContain('DB_DATABASE: opsis_legacy_testing')
        ->and($workflow)->toContain('memory_limit=-1');
});
