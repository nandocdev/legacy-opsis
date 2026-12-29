<?php

declare(strict_types=1);

use Tests\Support\TestFailureBaseline;

it('mantiene versiones PHP soportadas, lockfiles y analizador estático', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
    $gitignoreLines = file(base_path('.gitignore'), FILE_IGNORE_NEW_LINES) ?: [];
    $testsWorkflow = (string) file_get_contents(base_path('.github/workflows/tests.yml'));

    expect($composer['require']['php'])->toBe('^8.4')
        ->and($composer['require-dev']['larastan/larastan'] ?? null)->toBe('^3.16')
        ->and($composer['scripts']['analyse'] ?? null)->not->toBeNull()
        ->and($composer['scripts']['test:arch'] ?? null)->not->toBeNull()
        ->and(is_file(base_path('composer.lock')))->toBeTrue()
        ->and(is_file(base_path('package-lock.json')))->toBeTrue()
        ->and(is_file(base_path('phpstan.neon')))->toBeTrue()
        ->and(is_file(base_path('phpstan-baseline.neon')))->toBeTrue()
        ->and(in_array('composer.lock', $gitignoreLines, true))->toBeFalse()
        ->and(in_array('package-lock.json', $gitignoreLines, true))->toBeFalse()
        ->and($testsWorkflow)->toContain("php-version: ['8.4', '8.5']")
        ->and($testsWorkflow)->not->toContain("'8.3'");
});

it('ejecuta formato, análisis estático, arquitectura, migraciones y baseline en CI', function () {
    $testsWorkflow = (string) file_get_contents(base_path('.github/workflows/tests.yml'));
    $lintWorkflow = (string) file_get_contents(base_path('.github/workflows/lint.yml'));

    expect($lintWorkflow)->toContain('composer validate --strict --no-check-publish')
        ->and($lintWorkflow)->toContain('composer lint:check')
        ->and($lintWorkflow)->toContain('composer analyse')
        ->and($testsWorkflow)->toContain("  architecture:\n")
        ->and($testsWorkflow)->toContain('composer test:arch')
        ->and($testsWorkflow)->toContain('npm ci')
        ->and($testsWorkflow)->toContain('php artisan migrate:fresh --force')
        ->and($testsWorkflow)->toContain('php artisan migrate:status')
        ->and($testsWorkflow)->toContain('verify-test-baseline.php')
        ->and($testsWorkflow)->toContain('--log-junit');
});

it('mantiene un baseline de fallos históricos y condiciones de PR documentadas', function () {
    $baseline = json_decode(
        (string) file_get_contents(base_path('tests/Support/test-failures-baseline.json')),
        true,
        flags: JSON_THROW_ON_ERROR
    );
    $template = (string) file_get_contents(base_path('.github/pull_request_template.md'));

    expect($baseline['minimum_testcases'])->toBeGreaterThanOrEqual(2048)
        ->and($baseline['failures'])->toBeArray()->not->toBeEmpty()
        ->and($baseline['skipped'])->toBeArray()
        ->and(count($baseline['failures']))->toBeLessThanOrEqual(56)
        ->and(is_file(base_path('tests/Support/TestFailureBaseline.php')))->toBeTrue()
        ->and(is_file(base_path('tests/Support/verify-test-baseline.php')))->toBeTrue()
        ->and($template)->toContain('linter / quality')
        ->and($template)->toContain('tests / architecture')
        ->and($template)->toContain('tests / ci (8.4)')
        ->and($template)->toContain('tests / ci (8.5)')
        ->and($template)->toContain('baseline');
});

it('puede verificar un JUnit mínimo sin invocar procesos externos', function () {
    $junit = tempnam(sys_get_temp_dir(), 'junit-');
    $baseline = tempnam(sys_get_temp_dir(), 'baseline-');

    file_put_contents($junit, '<?xml version="1.0"?><testsuites><testsuite name="s"><testcase class="Tests\\S" name="ok"/></testsuite></testsuites>');
    file_put_contents($baseline, json_encode([
        'minimum_testcases' => 1,
        'failures' => [],
        'skipped' => [],
    ], JSON_THROW_ON_ERROR));

    $result = TestFailureBaseline::verify($junit, $baseline);

    expect($result['ok'])->toBeTrue()
        ->and($result['total'])->toBe(1)
        ->and($result['failures'])->toBe(0);

    @unlink($junit);
    @unlink($baseline);
});
