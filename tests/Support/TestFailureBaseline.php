<?php

declare(strict_types=1);

namespace Tests\Support;

use JsonException;
use RuntimeException;
use SimpleXMLElement;

final class TestFailureBaseline
{
    /**
     * @return array{total: int, failures: list<string>, skipped: list<string>}
     */
    public static function inspect(string $junitPath): array
    {
        if (! is_file($junitPath)) {
            throw new RuntimeException("No existe el archivo JUnit: {$junitPath}");
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($junitPath);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException("El archivo JUnit no es XML válido: {$junitPath}");
        }

        $testcases = $xml->xpath('//testcase') ?: [];
        $failures = [];
        $skipped = [];

        foreach ($testcases as $testcase) {
            $id = trim((string) $testcase['class'].'::'.(string) $testcase['name']);
            $hasFailure = false;
            $hasSkipped = false;

            foreach ($testcase->children() as $child) {
                if (in_array($child->getName(), ['failure', 'error'], true)) {
                    $hasFailure = true;
                }

                if ($child->getName() === 'skipped') {
                    $hasSkipped = true;
                }
            }

            if ($hasFailure) {
                $failures[] = $id;
            }

            if ($hasSkipped) {
                $skipped[] = $id;
            }
        }

        $failures = array_values(array_unique($failures));
        $skipped = array_values(array_unique($skipped));
        sort($failures);
        sort($skipped);

        return [
            'total' => count($testcases),
            'failures' => $failures,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return array{
     *     ok: bool,
     *     total: int,
     *     minimum_testcases: int,
     *     below_minimum: bool,
     *     new_failures: list<string>,
     *     resolved_failures: list<string>,
     *     new_skipped: list<string>,
     *     resolved_skipped: list<string>,
     *     failures: int,
     *     skipped: int
     * }
     */
    public static function verify(string $junitPath, string $baselinePath): array
    {
        if (! is_file($baselinePath)) {
            throw new RuntimeException("No existe el baseline de fallos: {$baselinePath}");
        }

        try {
            $baseline = json_decode((string) file_get_contents($baselinePath), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Baseline de fallos inválido: {$baselinePath}", 0, $exception);
        }

        if (! is_array($baseline)
            || ! is_array($baseline['failures'] ?? null)
            || ! is_array($baseline['skipped'] ?? null)
            || ! is_int($baseline['minimum_testcases'] ?? null)
            || $baseline['minimum_testcases'] <= 0) {
            throw new RuntimeException("Baseline de fallos incompleto o inválido: {$baselinePath}");
        }

        $current = self::inspect($junitPath);
        $baselineFailures = array_values(array_unique(array_map('strval', $baseline['failures'])));
        $baselineSkipped = array_values(array_unique(array_map('strval', $baseline['skipped'])));
        sort($baselineFailures);
        sort($baselineSkipped);

        $newFailures = array_values(array_diff($current['failures'], $baselineFailures));
        $resolvedFailures = array_values(array_diff($baselineFailures, $current['failures']));
        $newSkipped = array_values(array_diff($current['skipped'], $baselineSkipped));
        $resolvedSkipped = array_values(array_diff($baselineSkipped, $current['skipped']));
        $belowMinimum = $current['total'] < $baseline['minimum_testcases'];

        return [
            'ok' => $newFailures === [] && $newSkipped === [] && ! $belowMinimum,
            'total' => $current['total'],
            'minimum_testcases' => $baseline['minimum_testcases'],
            'below_minimum' => $belowMinimum,
            'new_failures' => $newFailures,
            'resolved_failures' => $resolvedFailures,
            'new_skipped' => $newSkipped,
            'resolved_skipped' => $resolvedSkipped,
            'failures' => count($current['failures']),
            'skipped' => count($current['skipped']),
        ];
    }

    /**
     * @param  array{
     *     ok: bool,
     *     total: int,
     *     minimum_testcases: int,
     *     below_minimum: bool,
     *     new_failures: list<string>,
     *     resolved_failures: list<string>,
     *     new_skipped: list<string>,
     *     resolved_skipped: list<string>,
     *     failures: int,
     *     skipped: int
     * }  $result
     */
    public static function formatReport(array $result): string
    {
        $lines = [
            sprintf(
                'Test baseline: %s | testcases=%d (min=%d) | failures=%d | skipped=%d',
                $result['ok'] ? 'OK' : 'FAILED',
                $result['total'],
                $result['minimum_testcases'],
                $result['failures'],
                $result['skipped'],
            ),
        ];

        if ($result['below_minimum']) {
            $lines[] = sprintf(
                '  ERROR: la suite ejecutó %d testcases, por debajo del mínimo %d (posible crash/ejecución parcial).',
                $result['total'],
                $result['minimum_testcases'],
            );
        }

        foreach ($result['new_failures'] as $failure) {
            $lines[] = "  NEW FAILURE: {$failure}";
        }

        foreach ($result['new_skipped'] as $skipped) {
            $lines[] = "  NEW SKIPPED: {$skipped}";
        }

        if ($result['resolved_failures'] !== []) {
            $lines[] = sprintf(
                '  Info: %d fallo(s) histórico(s) ya no fallan (actualizar baseline hacia abajo si procede).',
                count($result['resolved_failures']),
            );
        }

        if ($result['resolved_skipped'] !== []) {
            $lines[] = sprintf(
                '  Info: %d skip(s) histórico(s) ya no se omiten (actualizar baseline hacia abajo si procede).',
                count($result['resolved_skipped']),
            );
        }

        return implode(PHP_EOL, $lines).PHP_EOL;
    }
}
