<?php

declare(strict_types=1);

use App\Modules\OrganizationModule\Actions\ActivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\CreateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\DeactivateOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\MoveOrganizationalUnitAction;
use App\Modules\OrganizationModule\Actions\UpdateOrganizationalUnitAction;
use App\Modules\OrganizationModule\DTOs\CreateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\DTOs\UpdateOrganizationalUnitDTO;
use App\Modules\OrganizationModule\Events\OrganizationalUnitActivated;
use App\Modules\OrganizationModule\Events\OrganizationalUnitCreated;
use App\Modules\OrganizationModule\Events\OrganizationalUnitDeactivated;
use App\Modules\OrganizationModule\Events\OrganizationalUnitMoved;
use App\Modules\OrganizationModule\Events\OrganizationalUnitUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('publica eventos de dominio despues del commit en PostgreSQL', function () {
    Event::fake([
        OrganizationalUnitCreated::class,
        OrganizationalUnitUpdated::class,
        OrganizationalUnitMoved::class,
        OrganizationalUnitDeactivated::class,
        OrganizationalUnitActivated::class,
    ]);

    $createdIds = [];

    try {
        $create = app(CreateOrganizationalUnitAction::class);
        $rootA = $create->execute(CreateOrganizationalUnitDTO::fromArray([
            'code' => 'EVT-DIR-A',
            'name' => 'Dir Eventos A',
            'type' => 'directorate',
        ]));
        $createdIds[] = $rootA->id;

        $rootB = $create->execute(CreateOrganizationalUnitDTO::fromArray([
            'code' => 'EVT-DIR-B',
            'name' => 'Dir Eventos B',
            'type' => 'directorate',
        ]));
        $createdIds[] = $rootB->id;

        $child = $create->execute(CreateOrganizationalUnitDTO::fromArray([
            'parent_id' => $rootA->id,
            'code' => 'EVT-UNI-1',
            'name' => 'Unidad Eventos',
            'type' => 'unit',
        ]));
        $createdIds[] = $child->id;

        app(UpdateOrganizationalUnitAction::class)->execute($child->id, UpdateOrganizationalUnitDTO::fromArray([
            'code' => 'EVT-UNI-1',
            'name' => 'Unidad Eventos Editada',
            'type' => 'unit',
        ]));

        app(MoveOrganizationalUnitAction::class)->execute($child->id, $rootB->id);
        app(DeactivateOrganizationalUnitAction::class)->execute($child->id);
        app(ActivateOrganizationalUnitAction::class)->execute($child->id);

        Event::assertDispatched(OrganizationalUnitCreated::class, 3);
        Event::assertDispatched(OrganizationalUnitUpdated::class, 1);
        Event::assertDispatched(OrganizationalUnitMoved::class, 1);
        Event::assertDispatched(OrganizationalUnitDeactivated::class, 1);
        Event::assertDispatched(OrganizationalUnitActivated::class, 1);
    } finally {
        if ($createdIds !== []) {
            DB::table('organizational_units')->whereIn('id', $createdIds)->delete();
        }
    }
});

it('no publica eventos cuando la transaccion falla y hace rollback', function () {
    Event::fake([
        OrganizationalUnitCreated::class,
        OrganizationalUnitMoved::class,
    ]);

    try {
        app(CreateOrganizationalUnitAction::class)->execute(CreateOrganizationalUnitDTO::fromArray([
            'parent_id' => 99999999,
            'code' => 'EVT-FAIL-1',
            'name' => 'Unidad Fallida',
            'type' => 'unit',
        ]));
    } catch (Throwable) {
        // esperado
    }

    Event::assertNothingDispatched();
});
