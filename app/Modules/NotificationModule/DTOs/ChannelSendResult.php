<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// Resultado explícito del adaptador. `ok=false` distingue reintentable de definitivo;
// `null` del proveedor jamás se interpreta como éxito (NTF-001).
readonly class ChannelSendResult
{
    public function __construct(
        public bool $ok,
        public bool $retryable = false,
        public ?string $externalMessageId = null,
        public ?string $error = null,
        public ?int $httpStatus = null,
        public array $response = [],
        public ?int $retryAfterSeconds = null,
    ) {}

    public static function success(?string $externalMessageId = null, array $response = [], ?int $httpStatus = null): self
    {
        return new self(true, false, $externalMessageId, null, $httpStatus, $response);
    }

    public static function retryable(string $error, ?int $httpStatus = null, array $response = [], ?int $retryAfterSeconds = null): self
    {
        return new self(false, true, null, $error, $httpStatus, $response, $retryAfterSeconds);
    }

    public static function permanent(string $error, ?int $httpStatus = null, array $response = []): self
    {
        return new self(false, false, null, $error, $httpStatus, $response);
    }
}
