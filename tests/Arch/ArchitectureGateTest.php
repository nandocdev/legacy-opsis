<?php

declare(strict_types=1);

use Tests\Arch\Support\ArchitectureScanner;

function architectureGateScan(): array
{
    static $scan = null;

    return $scan ??= ArchitectureScanner::scan();
}

function architectureGateBaseline(): array
{
    static $baseline = null;

    if ($baseline === null) {
        $path = __DIR__.'/architecture-baseline.json';
        $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $baseline = $decoded['rules'];
    }

    return $baseline;
}

function architectureGateAssertRatchet(string $rule): void
{
    $current = architectureGateScan()[$rule] ?? [];
    $baseline = architectureGateBaseline()[$rule] ?? [];

    $new = array_values(array_diff($current, $baseline));
    $fixed = array_values(array_diff($baseline, $current));

    expect($new, sprintf(
        "Nuevas infracciones de %s (deben usar Shared/Contracts o justificar ADR):\n%s\nInfracciones corregidas desde baseline: %d",
        $rule,
        implode("\n", $new),
        count($fixed),
    ))->toBe([]);
}

it('R1 no introduce nuevos imports cross-module de Models', function () {
    architectureGateAssertRatchet('R1_cross_module_models');
});

it('R2 no introduce nuevos imports cross-module de Actions/Services/Events/DTOs/Contracts/otros', function () {
    architectureGateAssertRatchet('R2_cross_module_symbols');
});

it('R3 no introduce nuevas relaciones Eloquent cross-module', function () {
    architectureGateAssertRatchet('R3_cross_module_relations');
});

it('R4 no introduce nuevos accesos directos a tablas de otros módulos', function () {
    architectureGateAssertRatchet('R4_cross_module_tables');
});

it('R5 no introduce nuevas resoluciones de contenedor cross-module sin contrato', function () {
    architectureGateAssertRatchet('R5_cross_module_container');
});

it('R6 no introduce nuevos pares de dependencia circular entre módulos', function () {
    architectureGateAssertRatchet('R6_circular_pairs');
});

it('R7 mantiene en cero el acceso a Internal de otros módulos', function () {
    architectureGateAssertRatchet('R7_internal_access');
});

it('R8 no incrementa eventos de dominio ni imports de módulos desde Shared', function () {
    architectureGateAssertRatchet('R8_shared_domain_events');
    architectureGateAssertRatchet('R8_shared_module_imports');
});

it('no introduce dependencias hacia capas incorrectas (Model/Application → Presentation)', function () {
    architectureGateAssertRatchet('LAYER_wrong_direction');
});

it('mantiene un baseline arquitectónico consistente y auditable', function () {
    $scan = architectureGateScan();
    $baseline = architectureGateBaseline();

    expect(array_keys($baseline))->toEqualCanonicalizing(array_keys($scan));

    foreach ($baseline as $rule => $entries) {
        expect(is_array($entries))->toBeTrue()
            ->and($entries)->toBe(array_values(array_unique($entries)));
    }
});
