<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CitizenValidationService
{
    protected string $baseUrl;

    protected bool $verifySsl;

    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('contact-center.citizen_validation.base_url', ''), '/');
        $this->verifySsl = filter_var(config('contact-center.citizen_validation.verify_ssl', true), FILTER_VALIDATE_BOOL);
        $this->timeout = max((int) config('contact-center.citizen_validation.timeout', 15), 1);
    }

    /**
     * Valida el derecho de un ciudadano por su identificación.
     */
    public function validate(string $identifier): ?array
    {
        if (empty($identifier) || $this->baseUrl === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->withOptions(['verify' => $this->verifySsl])
                ->get($this->baseUrl.'/'.ltrim($identifier, '/'));

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('CitizenValidationService: fallo en respuesta del servicio de validación.', [
                'status' => $response->status(),
                'identifier' => $this->maskIdentifier($identifier),
            ]);

            return null;
        } catch (\Exception $exception) {
            Log::error('CitizenValidationService: excepción durante la validación.', [
                'exception' => $exception::class,
                'identifier' => $this->maskIdentifier($identifier),
            ]);

            return null;
        }
    }

    private function maskIdentifier(string $identifier): string
    {
        $length = strlen($identifier);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - 4).substr($identifier, -4);
    }
}
