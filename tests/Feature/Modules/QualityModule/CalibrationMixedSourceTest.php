<?php

declare(strict_types=1);

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Models\File;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\PersonnelModule\Models\Team;
use App\Modules\QualityModule\Actions\Calibrations\BuildCalibrationComparisonAction;
use App\Modules\QualityModule\Actions\Calibrations\CreateCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\FinalizeCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationParticipantEvaluationAction;
use App\Modules\QualityModule\Actions\Calibrations\StartCalibrationSessionAction;
use App\Modules\QualityModule\Actions\Calibrations\TransitionCalibrationSessionToReviewingAction;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Actions\Interactions\CreateInteractionAction;
use App\Modules\QualityModule\DTOs\CreateCalibrationSessionDTO;
use App\Modules\QualityModule\DTOs\CreateInteractionDTO;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\CalibrationType;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Modules\QualityModule\Models\QueueConfiguration;

function mixedCalibrationFixture(): array
{
    $queue = CallQueue::create(['name' => 'CSQ_MIXCAL_'.uniqid(), 'is_active' => true, 'is_quality_evaluable' => true]);

    $form = Form::create(['code' => 'QA-MIXCAL-'.uniqid(), 'name' => 'Mixta', 'is_active' => true]);
    $version = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'draft', 'source' => 'test']);
    $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);

    $versions = [];
    foreach (['Apertura', 'Cierre'] as $i => $text) {
        $criteria = Criteria::create(['code' => 'MIXCAL-'.uniqid()]);
        $cv = CriteriaVersion::create([
            'criteria_id' => $criteria->id,
            'version' => 1,
            'criterio_text' => $text,
            'puntaje' => 10,
            'valid_from' => now()->toDateString(),
        ]);
        FormCriterion::create(['form_section_id' => $section->id, 'criteria_version_id' => $cv->id, 'orden' => $i + 1, 'weight' => 10]);
        $versions[] = $cv;
    }

    $published = app(PublishFormVersionAction::class)->execute($version);

    QueueConfiguration::create([
        'queue_id' => $queue->id,
        'form_version_id' => $published->id,
        'sampling_mode' => 'manual',
        'is_active' => true,
    ]);

    $team = Team::create(['name' => 'Mixta Team '.uniqid(), 'is_active' => true]);
    $agentUser = User::factory()->create();
    $employee = Employee::factory()->create(['team_id' => $team->id, 'user_id' => $agentUser->id]);

    $extractor = User::factory()->create();
    $extractor->assignRole(Role::findByName('quality-evaluator', 'web'));

    $file = File::create([
        'user_id' => $extractor->id,
        'name' => 'mixcal.mp4',
        'original_name' => 'mixcal.mp4',
        'path' => 'qa/mixcal.mp4',
        'disk' => 'local',
        'size' => 1024,
        'mime_type' => 'video/mp4',
        'extension' => 'mp4',
        'is_public' => false,
    ]);

    $manual = ManualInteraction::create([
        'file_id' => $file->id,
        'source_file_path' => 'OBS/mixcal',
        'source_time_range' => '00:00:10-00:02:10',
        'clip_duration_seconds' => 120,
        'clip_checksum' => hash('sha256', uniqid('mixcal', true)),
        'agent_employee_id' => $employee->id,
        'queue_id' => $queue->id,
        'call_started_at' => now()->subHour(),
        'call_duration_seconds' => 120,
        'extracted_by_user_id' => $extractor->id,
        'extracted_at' => now(),
    ]);

    $interaction = app(CreateInteractionAction::class)->execute(new CreateInteractionDTO(
        sourceType: InteractionSourceType::ManualClipManualMetadata,
        agentEmployeeId: $employee->id,
        queueId: $queue->id,
        callStartedAt: now()->subHour()->toDateTimeString(),
        callDurationSeconds: 120,
        manualInteractionId: $manual->id,
        fileId: $file->id,
        clipChecksum: $manual->clip_checksum,
        createdByUserId: $extractor->id,
    ));

    $sourceEvaluation = Evaluation::create([
        'queue_id' => $queue->id,
        'interaction_id' => $interaction->id,
        'form_version_id' => $published->id,
        'employee_id' => $employee->id,
        'evaluator_id' => $extractor->id,
        'dteval' => now()->toDateString(),
        'score' => 90,
        'score_base' => 90,
        'score_final' => 90,
        'max_score_applicable' => 20,
        'status' => 'completed',
    ]);

    $facilitator = User::factory()->create();
    $facilitator->assignRole(Role::findByName('quality-coordinator', 'web'));

    $participantA = User::factory()->create();
    $participantA->assignRole(Role::findByName('quality-evaluator', 'web'));
    $participantB = User::factory()->create();
    $participantB->assignRole(Role::findByName('quality-evaluator', 'web'));

    return compact('queue', 'published', 'versions', 'team', 'agentUser', 'employee', 'extractor', 'interaction', 'sourceEvaluation', 'facilitator', 'participantA', 'participantB');
}

function createMixedSession(array $fixture): CalibrationSession
{
    return app(CreateCalibrationSessionAction::class)->execute(new CreateCalibrationSessionDTO(
        source_evaluation_id: $fixture['sourceEvaluation']->id,
        facilitator_id: $fixture['facilitator']->id,
        created_by: $fixture['facilitator']->id,
        title: 'Calibración mixta',
        type: CalibrationType::Internal,
        scheduled_at: now()->addDay()->format('Y-m-d H:i:s'),
        participants: [
            ['user_id' => $fixture['participantA']->id, 'role' => CalibrationParticipantRole::Evaluator->value],
            ['user_id' => $fixture['participantB']->id, 'role' => CalibrationParticipantRole::Evaluator->value],
        ],
    ));
}

it('crea la sesión congelando la interaction del modo C', function () {
    $fixture = mixedCalibrationFixture();

    $session = createMixedSession($fixture);

    expect($session->interaction_id)->toBe($fixture['interaction']->id)
        ->and($session->call_record_id)->toBeNull()
        ->and($session->form_version_id)->toBe($fixture['published']->id);
});

it('calibra los tres modos sin mutar la evaluación operativa', function () {
    $fixture = mixedCalibrationFixture();
    $session = app(StartCalibrationSessionAction::class)->execute(createMixedSession($fixture));

    $answers = [
        $fixture['versions'][0]->id => ['respuesta' => 'cumple'],
        $fixture['versions'][1]->id => ['respuesta' => 'cumple'],
    ];

    foreach ([$fixture['participantA'], $fixture['participantB']] as $user) {
        $participant = $session->participants()->where('user_id', $user->id)->firstOrFail();
        $evaluation = app(StartCalibrationParticipantEvaluationAction::class)->execute($session, $participant, $user->id);

        expect($evaluation->interaction_id)->toBe($fixture['interaction']->id);

        app(FinalizeCalibrationParticipantEvaluationAction::class)->execute($participant->fresh(), $user->id, $answers);
    }

    $session = app(TransitionCalibrationSessionToReviewingAction::class)->execute($session->fresh());

    expect($session->status)->toBe(CalibrationSessionStatus::Reviewing);

    $comparison = app(BuildCalibrationComparisonAction::class)->execute($session);

    expect($comparison)->not->toBeEmpty();

    $source = $fixture['sourceEvaluation']->fresh();

    expect($source->score_final)->toBe(90)
        ->and($source->status)->toBe(EvaluationStatus::Completed)
        ->and(Evaluation::calibration()->where('interaction_id', $fixture['interaction']->id)->count())->toBe(2);
});
