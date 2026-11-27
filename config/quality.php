<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Scoring de evaluaciones de calidad
    |--------------------------------------------------------------------------
    |
    | partial_credit_percentage: porcentaje del peso otorgado a la respuesta
    | "parcial". El resto de la fórmula es fija: cumple = 100% del peso,
    | no cumple = 0%, no aplica = excluido del numerador y denominador.
    |
    */
    'scoring' => [
        'partial_credit_percentage' => (int) env('QUALITY_PARTIAL_CREDIT_PERCENTAGE', 50),
    ],

    'calibration' => [
        'score_threshold' => (int) env('QUALITY_CALIBRATION_SCORE_THRESHOLD', 10),
    ],
];
