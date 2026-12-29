#!/usr/bin/env php
<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use Tests\Support\TestFailureBaseline;

$junitPath = $argv[1] ?? null;
$baselinePath = $argv[2] ?? null;

if ($junitPath === null || $baselinePath === null) {
    fwrite(STDERR, "Uso: php tests/Support/verify-test-baseline.php <junit.xml> <baseline.json>\n");
    exit(2);
}

try {
    $result = TestFailureBaseline::verify($junitPath, $baselinePath);
} catch (Throwable $exception) {
    fwrite(STDERR, 'ERROR: '.$exception->getMessage().PHP_EOL);
    exit(1);
}

$output = TestFailureBaseline::formatReport($result);

if ($result['ok']) {
    fwrite(STDOUT, $output);
    exit(0);
}

fwrite(STDERR, $output);
exit(1);
