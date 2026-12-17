<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\DTOs;

final readonly class MyDashboardDTO
{
    public function __construct(
        public array $today,
        public array $kpis,
        public array $trend,
        public array $week,
        public array $leaves,
        public array $quality,
    ) {}

    public static function empty(): self
    {
        return new self(
            today: [],
            kpis: [
                'adherencia_pct' => 0,
                'asistencia_pct' => 0,
                'ausentismo_dias' => 0,
                'productividad_pct' => 0,
                'total_llamadas' => 0,
                'aht_segundos' => 0,
                'calidad_promedio' => 0,
            ],
            trend: [],
            week: [],
            leaves: ['pendientes' => 0, 'recientes' => []],
            quality: ['promedio' => 0, 'total' => 0, 'red_flags' => 0, 'coaching_pendiente' => 0, 'ultimas' => []],
        );
    }

    public function toArray(): array
    {
        return [
            'today' => $this->today,
            'kpis' => $this->kpis,
            'trend' => $this->trend,
            'week' => $this->week,
            'leaves' => $this->leaves,
            'quality' => $this->quality,
        ];
    }
}
