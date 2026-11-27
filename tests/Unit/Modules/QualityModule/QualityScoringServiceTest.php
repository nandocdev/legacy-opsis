<?php

declare(strict_types=1);

use App\Modules\QualityModule\DTOs\CriterionScoreInput;
use App\Modules\QualityModule\DTOs\FindingInput;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Services\QualityScoringService;

function scoringService(): QualityScoringService
{
    return new QualityScoringService;
}

it('asigna 100 cuando todos los criterios cumplen', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::Cumple),
        new CriterionScoreInput(5, EvaluationAnswer::Cumple),
    ]);

    expect($result->scoreBase)->toBe(100)
        ->and($result->scoreFinal)->toBe(100)
        ->and($result->maxScoreApplicable)->toBe(15);
});

it('asigna 0 cuando ningun criterio cumple', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::NoCumple),
    ]);

    expect($result->scoreFinal)->toBe(0);
});

it('aplica credito parcial configurable sobre el peso', function () {
    config(['quality.scoring.partial_credit_percentage' => 50]);

    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::Parcial),
    ]);

    expect($result->scoreBase)->toBe(50)
        ->and($result->scoreFinal)->toBe(50);
});

it('aplica el credito parcial de la version', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Parcial)],
        [],
        25,
    );

    expect($result->scoreBase)->toBe(25)
        ->and($result->scoreFinal)->toBe(25);
});

it('aplica el peso de seccion como multiplicador del peso efectivo', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::Cumple, 1),
        new CriterionScoreInput(10, EvaluationAnswer::NoCumple, 3),
    ]);

    expect($result->scoreBase)->toBe(25)
        ->and($result->maxScoreApplicable)->toBe(40);
});

it('rechaza porcentajes de credito parcial fuera de rango', function () {
    scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Parcial)],
        [],
        101,
    );
})->throws(InvalidArgumentException::class);

it('excluye no aplica del numerador y del denominador', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::Cumple),
        new CriterionScoreInput(90, EvaluationAnswer::NoAplica),
    ]);

    expect($result->scoreBase)->toBe(100)
        ->and($result->maxScoreApplicable)->toBe(10);
});

it('redondea el score base al entero mas cercano', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(1, EvaluationAnswer::Cumple),
        new CriterionScoreInput(2, EvaluationAnswer::NoCumple),
    ]);

    expect($result->scoreBase)->toBe(33);
});

it('resta la penalizacion de un hallazgo', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Cumple)],
        [new FindingInput(FindingImpact::Penalty, 15)],
    );

    expect($result->scoreBase)->toBe(100)
        ->and($result->scoreFinal)->toBe(85)
        ->and($result->penaltyApplied)->toBe(15);
});

it('aplica el cap mas restrictivo y nunca sube el score', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Cumple)],
        [
            new FindingInput(FindingImpact::Cap, 60),
            new FindingInput(FindingImpact::Cap, 40),
        ],
    );

    expect($result->scoreFinal)->toBe(40);
});

it('no altera el score con hallazgos de solo alerta', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Cumple)],
        [new FindingInput(FindingImpact::FlagOnly)],
    );

    expect($result->scoreFinal)->toBe(100)
        ->and($result->requiresReview)->toBeFalse();
});

it('marca revision requerida sin alterar el score', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::Cumple)],
        [new FindingInput(FindingImpact::RequiresReview)],
    );

    expect($result->scoreFinal)->toBe(100)
        ->and($result->requiresReview)->toBeTrue();
});

it('no produce scores negativos', function () {
    $result = scoringService()->calculate(
        [new CriterionScoreInput(10, EvaluationAnswer::NoCumple)],
        [new FindingInput(FindingImpact::Penalty, 50)],
    );

    expect($result->scoreFinal)->toBe(0);
});

it('devuelve 0 cuando no hay criterios aplicables', function () {
    $result = scoringService()->calculate([
        new CriterionScoreInput(10, EvaluationAnswer::NoAplica),
    ]);

    expect($result->scoreBase)->toBe(0)
        ->and($result->scoreFinal)->toBe(0)
        ->and($result->maxScoreApplicable)->toBe(0);
});

it('rechaza impactos negativos', function () {
    new FindingInput(FindingImpact::Penalty, -1);
})->throws(InvalidArgumentException::class);
