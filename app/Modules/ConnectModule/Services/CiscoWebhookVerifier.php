<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Services;

use Illuminate\Http\Request;

final class CiscoWebhookVerifier
{
    public function authorize(Request $request): bool
    {
        return $this->isIpAllowed($request->ip())
            && $this->hasValidSignature($request);
    }

    public function isIpAllowed(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return false;
        }

        $allowedIps = config('contact-center.cisco_webhook_ips', []);

        if (! is_array($allowedIps)) {
            $allowedIps = array_filter(array_map('trim', explode(',', (string) $allowedIps)));
        }

        $allowedIps = array_values(array_filter($allowedIps, static fn ($value): bool => is_string($value) && $value !== ''));

        if ($allowedIps === []) {
            return false;
        }

        return in_array($ip, $allowedIps, true);
    }

    public function hasValidSignature(Request $request): bool
    {
        $secret = trim((string) config('contact-center.cisco_webhook_secret', ''));

        if ($secret === '') {
            return false;
        }

        $header = (string) config('contact-center.cisco_webhook_signature_header', 'X-Cisco-Signature');
        $signature = $request->headers->get($header);

        if (! is_string($signature) || trim($signature) === '') {
            return false;
        }

        $signature = trim($signature);
        if (str_starts_with(strtolower($signature), 'sha256=')) {
            $signature = substr($signature, 7);
        }

        $signature = strtolower($signature);

        if (preg_match('/^[a-f0-9]{64}$/', $signature) !== 1) {
            return false;
        }

        $payload = $request->getContent();
        $currentMatch = hash_equals(hash_hmac('sha256', $payload, $secret), $signature);

        $previousSecret = trim((string) config('contact-center.cisco_webhook_secret_previous', ''));
        $previousMatch = $previousSecret !== ''
            && hash_equals(hash_hmac('sha256', $payload, $previousSecret), $signature);

        return $currentMatch || $previousMatch;
    }
}
