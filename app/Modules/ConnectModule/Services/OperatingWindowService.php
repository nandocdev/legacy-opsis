<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Services;

use Carbon\CarbonInterface;

/**
 * Ventana operativa centralizada (config/contact-center.php → operating_window).
 *
 * - etl:      rango de reportes históricos de CUIC (05:00–18:00 por defecto).
 * - realtime: estados de agentes y métricas en vivo (05:00–19:00 por defecto).
 */
final class OperatingWindowService
{
    public const ETL = 'etl';

    public const REALTIME = 'realtime';

    public function isOpen(CarbonInterface $at, string $profile = self::REALTIME): bool
    {
        [$startHour, $endHour] = $this->hours($profile);
        $hour = (int) $at->format('H');

        return $hour >= $startHour && $hour <= $endHour;
    }

    /**
     * Determina si el rango se solapa con la ventana operativa del perfil.
     */
    public function overlaps(CarbonInterface $start, CarbonInterface $end, string $profile = self::ETL): bool
    {
        [$startHour, $endHour] = $this->hours($profile);

        $windowStart = $start->copy()->setTime($startHour, 0);
        $windowEnd = $start->copy()->setTime($endHour, 0);

        return $start->lessThan($windowEnd) && $end->greaterThan($windowStart);
    }

    /**
     * @return array{0: int, 1: int} [startHour, endHour]
     */
    private function hours(string $profile): array
    {
        $defaults = $profile === self::ETL ? [5, 18] : [5, 19];
        $config = (array) config("contact-center.operating_window.{$profile}", []);

        return [
            (int) ($config['start_hour'] ?? $defaults[0]),
            (int) ($config['end_hour'] ?? $defaults[1]),
        ];
    }
}
