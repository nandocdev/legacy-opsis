<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Enums;

enum CalibrationRecommendationType: string
{
    case CriterionClarification = 'criterion_clarification';
    case ResponseInterpretation = 'response_interpretation';
    case PenaltyApplication = 'penalty_application';
    case NaUsage = 'na_usage';
    case RedFlagIdentification = 'red_flag_identification';
    case EvidenceRequirement = 'evidence_requirement';
    case InstructionsUpdate = 'instructions_update';
    case FormReview = 'form_review';
    case EvaluatorTraining = 'evaluator_training';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CriterionClarification => 'Clarificación de criterio',
            self::ResponseInterpretation => 'Interpretación de respuesta',
            self::PenaltyApplication => 'Aplicación de penalizaciones',
            self::NaUsage => 'Uso de N/A',
            self::RedFlagIdentification => 'Identificación de red flags',
            self::EvidenceRequirement => 'Evidencias requeridas',
            self::InstructionsUpdate => 'Actualización de instrucciones',
            self::FormReview => 'Revisión del formulario',
            self::EvaluatorTraining => 'Formación de evaluadores',
            self::Other => 'Otra',
        };
    }
}
