<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\DTOs\CuicSyncWindow;
use App\Modules\ConnectModule\Models\SyncCheckpoint;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Resuelve el rango [start, end] a sincronizar desde CUIC.
 *
 * Prioridad:
 *  1. Rango explícito (--from/--to) → no toca el checkpoint.
 *  2. Checkpoint persistente → aplica solapamiento de seguridad.
 *  3. Sin checkpoint → ventana por defecto (--minutes).
 *
 * Si el checkpoint es más antiguo que el máximo de backfill permitido, la
 * ventana se recorta y se registra el hueco descartado.
 */
final class ResolveCuicSyncWindowAction
{
    public function execute(?CarbonInterface $from = null, ?CarbonInterface $to = null): CuicSyncWindow
    {
        $config = (array) config('contact-center.cuic.sync', []);
        $overlapMinutes = (int) ($config['overlap_minutes'] ?? 5);
        $maxBackfillMinutes = (int) ($config['max_backfill_minutes'] ?? 1440);
        $defaultWindowMinutes = (int) ($config['default_window_minutes'] ?? 60);

        if ($from !== null && $to !== null) {
            if ($from->greaterThan($to)) {
                throw new InvalidArgumentException('El rango es inválido: --from debe ser menor que --to.');
            }

            return new CuicSyncWindow(
                CarbonImmutable::instance($from),
                CarbonImmutable::instance($to),
                explicit: true,
            );
        }

        if ($from !== null || $to !== null) {
            throw new InvalidArgumentException('Debes indicar --from y --to juntos para forzar un rango.');
        }

        $end = CarbonImmutable::now();
        $cursor = SyncCheckpoint::query()
            ->where('source', SyncCheckpoint::CUIC_ETL)
            ->value('cursor_at');

        if ($cursor === null) {
            return new CuicSyncWindow($end->subMinutes($defaultWindowMinutes), $end);
        }

        $start = CarbonImmutable::parse($cursor)->subMinutes($overlapMinutes);
        $floor = $end->subMinutes($maxBackfillMinutes);
        $clamped = false;

        if ($start->lessThan($floor)) {
            Log::warning('[CUIC-ETL] El cursor excede el backfill máximo; se recorta la ventana.', [
                'cursor' => $cursor->toIso8601String(),
                'requested_start' => $start->toIso8601String(),
                'capped_start' => $floor->toIso8601String(),
            ]);

            $start = $floor;
            $clamped = true;
        }

        return new CuicSyncWindow($start, $end, clamped: $clamped);
    }
}
