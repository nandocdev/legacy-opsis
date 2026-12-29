#!/usr/bin/env php
<?php

declare(strict_types=1);

$secret = $argv[1] ?? getenv('CISCO_WEBHOOK_SECRET');

if (! is_string($secret) || $secret === '') {
    fwrite(STDERR, "Uso: cat body.json | php sign_hmac.php <secret>\n");
    exit(1);
}

$body = stream_get_contents(STDIN);

if ($body === false) {
    fwrite(STDERR, "No se pudo leer el cuerpo desde STDIN.\n");
    exit(1);
}

echo hash_hmac('sha256', $body, $secret).PHP_EOL;
