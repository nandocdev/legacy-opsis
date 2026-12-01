<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\DTOs;

// Resultado de generar un desafío. El código plano solo existe aquí: se muestra
// una vez al usuario y jamás se persiste ni se registra en logs.
readonly class LinkChallengeResult
{
    public function __construct(
        public string $code,
        public string $expiresAt,
    ) {}
}
