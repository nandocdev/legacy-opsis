<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\AuditModule\Models\AuditLog;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\CoreModule\Models\User;
use App\Modules\FilesystemModule\Actions\UploadFileAction;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Assignments\ResolveEvaluatorTeamsAction;
use App\Modules\QualityModule\DTOs\CreateInteractionDTO;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateManualInteractionAction
{
    public function __construct(
        private UploadFileAction $upload,
        private CreateInteractionAction $createInteraction,
        private ResolveEvaluatorTeamsAction $evaluatorTeams,
    ) {}

    /**
     * @param  array{agent_employee_id?: int|null, queue_id?: int|null, call_started_at?: string|null, call_duration_seconds?: int|null}  $metadata
     * @param  array{data_classification?: string|null, retention_until?: string|null, consent_reference?: string|null}  $privacy
     */
    public function execute(
        UploadedFile $clip,
        User $extractor,
        ?int $callRecordId,
        array $metadata = [],
        ?string $sourceFilePath = null,
        ?string $sourceTimeRange = null,
        ?string $notes = null,
        array $privacy = [],
    ): Interaction {
        $allowed = ['video/mp4', 'video/webm', 'video/quicktime', 'audio/mpeg', 'audio/mp4', 'audio/wav', 'audio/webm'];

        if (! in_array($clip->getMimeType(), $allowed, true)) {
            throw new InvalidArgumentException('Formato de clip no soportado (mp4/webm/mov/mp3/wav).');
        }

        if ($clip->getSize() > 200 * 1024 * 1024) {
            throw new InvalidArgumentException('El clip supera el máximo de 200MB.');
        }

        return DB::transaction(function () use ($clip, $extractor, $callRecordId, $metadata, $sourceFilePath, $sourceTimeRange, $notes, $privacy) {
            $file = $this->upload->execute($clip, $extractor, null);
            $file->update(['is_public' => false]);

            $checksum = hash_file('sha256', $clip->getRealPath());

            if ($checksum === false) {
                throw new InvalidArgumentException('No se pudo leer el clip para deduplicación.');
            }

            if (ManualInteraction::where('clip_checksum', $checksum)->exists()
                || Interaction::where('clip_checksum', $checksum)->exists()) {
                throw new InvalidArgumentException('Ya existe un clip con el mismo contenido (checksum duplicado).');
            }

            $queueId = $metadata['queue_id'] ?? null;
            if ($queueId === null) {
                throw new InvalidArgumentException('La cola es obligatoria para el clip manual.');
            }

            $queue = CallQueue::findOrFail($queueId);
            if (! $queue->is_quality_evaluable) {
                throw new InvalidArgumentException('La cola no está marcada como evaluable para calidad.');
            }

            $config = QueueConfiguration::where('queue_id', $queue->id)->first();
            if ($config === null || ! $config->isCurrentlyActive() || $config->formVersion === null || ! $config->formVersion->isAvailableForNewEvaluations()) {
                throw new InvalidArgumentException('La cola no tiene un formulario de calidad publicado y vigente.');
            }

            $sourceType = $callRecordId !== null
                ? InteractionSourceType::ManualClipWithAcd
                : InteractionSourceType::ManualClipManualMetadata;

            $agentId = $metadata['agent_employee_id'] ?? null;
            $startedAt = $metadata['call_started_at'] ?? null;
            $duration = (int) ($metadata['call_duration_seconds'] ?? 0);

            $resolvedAgentId = $agentId;

            if ($sourceType === InteractionSourceType::ManualClipWithAcd) {
                $call = CallRecord::with('employee')->find($callRecordId);

                if ($call === null) {
                    throw new InvalidArgumentException('El call_record no existe; use carga manual.');
                }

                $resolvedAgentId = $call->employee_id;
            }

            if ($resolvedAgentId === null) {
                throw new InvalidArgumentException('El clip manual requiere agente y fecha/hora de la llamada.');
            }

            $agent = Employee::find($resolvedAgentId);

            if ($agent === null) {
                throw new InvalidArgumentException('El agente no existe.');
            }

            if (! $agent->is_active) {
                throw new InvalidArgumentException('El agente no está activo.');
            }

            if ($sourceType === InteractionSourceType::ManualClipManualMetadata && $startedAt === null) {
                throw new InvalidArgumentException('El clip manual requiere la fecha/hora de la llamada.');
            }

            $teams = $this->evaluatorTeams->execute($extractor);

            if ($teams !== null && ! $teams->contains((int) $agent->team_id)) {
                throw new AuthorizationException('No tiene asignado el equipo del agente.');
            }

            $manual = ManualInteraction::create([
                'file_id' => $file->id,
                'source_file_path' => $sourceFilePath ?? 'OBS',
                'source_time_range' => $sourceTimeRange,
                'clip_duration_seconds' => 0,
                'clip_checksum' => $checksum,
                'agent_employee_id' => $agentId,
                'queue_id' => $queue->id,
                'call_started_at' => $startedAt,
                'call_duration_seconds' => $duration ?: null,
                'extracted_by_user_id' => $extractor->id,
                'extracted_at' => now(),
                'notes' => $notes,
                'data_classification' => $privacy['data_classification'] ?? 'internal',
                'retention_until' => $privacy['retention_until'] ?? null,
                'consent_reference' => $privacy['consent_reference'] ?? null,
            ]);

            AuditLog::log($manual, 'created');

            return $this->createInteraction->execute(new CreateInteractionDTO(
                sourceType: $sourceType,
                agentEmployeeId: (int) ($agentId ?? 0),
                queueId: (int) $queue->id,
                callStartedAt: (string) ($startedAt ?? now()->toDateTimeString()),
                callDurationSeconds: $duration,
                callRecordId: $callRecordId,
                manualInteractionId: $manual->id,
                fileId: $file->id,
                clipDurationSeconds: 0,
                clipChecksum: $checksum,
                createdByUserId: $extractor->id,
            ));
        });
    }
}
