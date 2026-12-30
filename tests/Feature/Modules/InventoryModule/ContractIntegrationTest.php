<?php

declare(strict_types=1);

use App\Shared\Contracts\Identity\UserLookupInterface;
use App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface;

it('resuelve los contratos cross-module desde el contenedor', function () {
    expect(app(UserLookupInterface::class))->toBeInstanceOf(UserLookupInterface::class);
    expect(app(OrganizationalStructureQueryInterface::class))->toBeInstanceOf(OrganizationalStructureQueryInterface::class);
});

it('valida existencia de unidad organizativa vía contrato', function () {
    $org = app(OrganizationalStructureQueryInterface::class);

    // una unidad inexistente devuelve null
    expect($org->getUnit(999999))->toBeNull();
});
