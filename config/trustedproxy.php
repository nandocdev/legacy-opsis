<?php

declare(strict_types=1);

$trustedProxies = env('TRUSTED_PROXIES');

$trustedProxies = is_string($trustedProxies) ? trim($trustedProxies) : $trustedProxies;

if ($trustedProxies === null || $trustedProxies === '') {
    $proxies = null;
} elseif ($trustedProxies === '*' || $trustedProxies === '**') {
    $proxies = $trustedProxies;
} else {
    $proxies = array_values(array_filter(
        array_map('trim', explode(',', (string) $trustedProxies)),
        static fn (string $proxy): bool => $proxy !== '',
    ));
}

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    | Proxies (IPs/CIDRs separados por coma) en los que se confía para resolver
    | la IP real del cliente vía X-Forwarded-*. Vacío/null = no confiar en
    | ningún proxy (comportamiento seguro por defecto). Evitar '*' en internet.
    */
    'proxies' => $proxies,
];
