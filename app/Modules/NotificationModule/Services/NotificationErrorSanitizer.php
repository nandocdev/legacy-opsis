<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Services;

final class NotificationErrorSanitizer
{
    private const MAX_LENGTH = 2000;

    private const DIAGNOSTIC_MAX_LENGTH = 500;

    /**
     * @var array<int, array{pattern:string,replacement:string}>
     */
    private const PATTERNS = [
        ['pattern' => '/(?i)\b(authorization\s*[:=]\s*)([^\r\n,;]+)/', 'replacement' => '$1[REDACTED]'],
        ['pattern' => '/(?i)\b(bearer)\s+[A-Za-z0-9\-._~+\/]+=*/', 'replacement' => '$1 [REDACTED]'],
        ['pattern' => '/(?i)\b(set-cookie|cookie)\s*[:=]\s*([^\r\n]+)/', 'replacement' => '$1: [REDACTED]'],
        ['pattern' => '/(?i)\b(api[_-]?key|token|secret|password|passwd|pwd|access[_-]?token|refresh[_-]?token|client[_-]?secret)\s*[:=]\s*([^\s,;&]+)/', 'replacement' => '$1=[REDACTED]'],
        ['pattern' => '/(?i)([?&])(api[_-]?key|token|secret|password|access[_-]?token|refresh[_-]?token|client[_-]?secret)=([^&\s]+)/', 'replacement' => '$1$2=[REDACTED]'],
        ['pattern' => '/(?i)"(authorization|api[_-]?key|token|secret|password|passwd|pwd|access[_-]?token|refresh[_-]?token|client[_-]?secret|set-cookie|cookie)"\s*:\s*"[^"]*"/', 'replacement' => '"$1":"[REDACTED]"'],
        ['pattern' => '/:\/\/([^\/\s:@]+):([^\/\s@]+)@/', 'replacement' => '://[REDACTED]:[REDACTED]@'],
    ];

    public static function sanitize(?string $error): ?string
    {
        if ($error === null) {
            return null;
        }

        $sanitized = trim($error);
        if ($sanitized === '') {
            return null;
        }

        // Eliminar control chars y limitar tamaño antes de regex costosas.
        $sanitized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $sanitized) ?? $sanitized;
        $sanitized = mb_substr($sanitized, 0, 8000);

        foreach (self::PATTERNS as $rule) {
            $sanitized = preg_replace($rule['pattern'], $rule['replacement'], $sanitized) ?? $sanitized;
        }

        $sanitized = self::truncatePotentialBody($sanitized);
        $sanitized = trim($sanitized);

        if ($sanitized === '') {
            return null;
        }

        return mb_substr($sanitized, 0, self::MAX_LENGTH);
    }

    private static function truncatePotentialBody(string $value): string
    {
        if (mb_strlen($value) <= self::DIAGNOSTIC_MAX_LENGTH) {
            return $value;
        }

        $looksLikeBody = str_contains($value, '{')
            || str_contains($value, '[')
            || str_contains($value, '<')
            || preg_match('/(?i)\b(response|body|payload|html)\b/', $value) === 1;

        if (! $looksLikeBody) {
            return $value;
        }

        return mb_substr($value, 0, self::DIAGNOSTIC_MAX_LENGTH).' [TRUNCATED]';
    }
}
