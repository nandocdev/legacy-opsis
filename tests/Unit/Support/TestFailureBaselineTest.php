<?php

declare(strict_types=1);

use Tests\Support\TestFailureBaseline;

function ciBaselineTempFile(string $prefix, string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), $prefix);
    expect($path)->toBeString();
    file_put_contents($path, $contents);

    return $path;
}

function ciBaselineJunit(array $testcases): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?><testsuites><testsuite name="suite">';

    foreach ($testcases as $testcase) {
        $class = htmlspecialchars($testcase['class'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($testcase['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml .= "<testcase class=\"{$class}\" name=\"{$name}\">";
        $xml .= match ($testcase['status'] ?? 'passed') {
            'failure' => '<failure message="failed"/>',
            'error' => '<error message="error"/>',
            'skipped' => '<skipped/>',
            default => '',
        };
        $xml .= '</testcase>';
    }

    return $xml.'</testsuite></testsuites>';
}

function ciBaselineWrite(array $failures, array $skipped = [], int $minimum = 3): string
{
    return ciBaselineTempFile('baseline-', json_encode([
        'minimum_testcases' => $minimum,
        'failures' => $failures,
        'skipped' => $skipped,
    ], JSON_THROW_ON_ERROR));
}

it('aprueba cuando los fallos y skips actuales son subconjunto del baseline', function () {
    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test known', 'status' => 'failure'],
        ['class' => 'Tests\\A', 'name' => 'test ok'],
        ['class' => 'Tests\\A', 'name' => 'test skip', 'status' => 'skipped'],
    ]));
    $baseline = ciBaselineWrite(['Tests\\A::test known'], ['Tests\\A::test skip'], 3);

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeTrue()
        ->and($result['new_failures'])->toBe([])
        ->and($result['new_skipped'])->toBe([]);
});

it('falla cuando aparece un fallo nuevo no incluido en el baseline', function () {
    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test known', 'status' => 'failure'],
        ['class' => 'Tests\\A', 'name' => 'test nuevo', 'status' => 'error'],
        ['class' => 'Tests\\A', 'name' => 'test ok'],
    ]));
    $baseline = ciBaselineWrite(['Tests\\A::test known'], [], 3);

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeFalse()
        ->and($result['new_failures'])->toBe(['Tests\\A::test nuevo']);
});

it('falla cuando un test pasa a skipped sin estar en el baseline', function () {
    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test ok'],
        ['class' => 'Tests\\A', 'name' => 'test skipped', 'status' => 'skipped'],
    ]));
    $baseline = ciBaselineWrite([], [], 2);

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeFalse()
        ->and($result['new_skipped'])->toBe(['Tests\\A::test skipped']);
});

it('falla cuando la suite ejecuta menos testcases que el mínimo (crash o ejecución parcial)', function () {
    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test ok'],
    ]));
    $baseline = ciBaselineWrite([], [], 3);

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeFalse()
        ->and($result['below_minimum'])->toBeTrue();
});

it('permite que un fallo histórico quede resuelto sin actualizar el baseline', function () {
    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test fixed'],
        ['class' => 'Tests\\A', 'name' => 'test ok'],
    ]));
    $baseline = ciBaselineWrite(['Tests\\A::test fixed'], [], 2);

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeTrue()
        ->and($result['resolved_failures'])->toBe(['Tests\\A::test fixed']);
});

it('rechaza JUnit inválido o baseline incompleto', function () {
    $invalidJunit = ciBaselineTempFile('junit-', '<not-xml>');
    $baseline = ciBaselineWrite([], [], 1);

    expect(fn () => TestFailureBaseline::verify($invalidJunit, $baseline))
        ->toThrow(RuntimeException::class, 'XML válido');

    $junit = ciBaselineTempFile('junit-', ciBaselineJunit([
        ['class' => 'Tests\\A', 'name' => 'test ok'],
    ]));
    $invalidBaseline = ciBaselineTempFile('baseline-', '{"failures": []}');

    expect(fn () => TestFailureBaseline::verify($junit, $invalidBaseline))
        ->toThrow(RuntimeException::class, 'incompleto');
});
