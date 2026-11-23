<?php

declare(strict_types=1);

namespace App\Shared\DTOs\Operations;

/**
 * Desglose inmutable de segundos por estado de agente para una jornada.
 *
 * Cada segundo de transición se clasifica en exactamente una categoría, por lo que
 * la suma de las categorías (incluyendo `otherSeconds`) equivale al total registrado.
 */
final readonly class AgentStateBreakdownDTO
{
    public function __construct(
        public int $talkSeconds = 0,
        public int $readySeconds = 0,
        public int $holdSeconds = 0,
        public int $acwSeconds = 0,
        public int $reservedSeconds = 0,
        public int $outboundSeconds = 0,
        public int $notReadySeconds = 0,
        public int $lunchSeconds = 0,
        public int $breakSeconds = 0,
        public int $offlineSeconds = 0,
        public int $otherSeconds = 0,
    ) {}

    /**
     * Tiempo total registrado en transiciones (incluye desconexiones).
     */
    public function totalSeconds(): int
    {
        return $this->talkSeconds
            + $this->readySeconds
            + $this->holdSeconds
            + $this->acwSeconds
            + $this->reservedSeconds
            + $this->outboundSeconds
            + $this->notReadySeconds
            + $this->lunchSeconds
            + $this->breakSeconds
            + $this->offlineSeconds
            + $this->otherSeconds;
    }

    /**
     * Tiempo conectado al sistema (excluye LOGOUT/OFFLINE/UNKNOWN).
     */
    public function connectedSeconds(): int
    {
        return max(0, $this->totalSeconds() - $this->offlineSeconds);
    }

    /**
     * Tiempo productivo según AgentState::PRODUCTIVE (hablar, retener, ACW, reservado, saliente).
     *
     * READY no es productivo: es tiempo disponible a la espera de contacto.
     */
    public function productiveSeconds(): int
    {
        return $this->talkSeconds
            + $this->holdSeconds
            + $this->acwSeconds
            + $this->reservedSeconds
            + $this->outboundSeconds;
    }

    /**
     * Tiempo auxiliar/no disponible (excluye almuerzo y descanso, reportados aparte).
     */
    public function auxiliarySeconds(): int
    {
        return $this->notReadySeconds + $this->lunchSeconds + $this->breakSeconds;
    }
}
