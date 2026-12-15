<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\DTOs\CreateInteractionDTO;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateInteractionAction
{
    public function execute(CreateInteractionDTO $dto): Interaction
    {
        return DB::transaction(function () use ($dto) {
            $this->validate($dto);

            $agentId = $dto->agentEmployeeId;
            $queueId = $dto->queueId;
            $startedAt = $dto->callStartedAt;
            $duration = $dto->callDurationSeconds;

            if ($dto->sourceType !== InteractionSourceType::ManualClipManualMetadata) {
                $call = CallRecord::findOrFail($dto->callRecordId);
                $agentId = (int) $call->employee_id;
                $queueId = (int) $call->queue_id;
                $startedAt = $call->ivr_started_at?->toDateTimeString() ?? $dto->callStartedAt;
                $duration = (int) ($call->talk_time ?? $dto->callDurationSeconds);
            }

            if ($dto->sourceType !== InteractionSourceType::Acd) {
                ManualInteraction::whereKey($dto->manualInteractionId)->firstOrFail();
            }

            if (in_array($dto->sourceType, [InteractionSourceType::ManualClipWithAcd, InteractionSourceType::ManualClipManualMetadata], true)
                && $dto->clipChecksum !== null) {
                $duplicate = Interaction::where('clip_checksum', $dto->clipChecksum)->first();
                if ($duplicate !== null) {
                    throw new InvalidArgumentException('Ya existe una interacción con el mismo clip (checksum duplicado).');
                }
            }

            return Interaction::create([
                'source_type' => $dto->sourceType,
                'call_record_id' => $dto->callRecordId,
                'manual_interaction_id' => $dto->manualInteractionId,
                'agent_employee_id' => $agentId,
                'queue_id' => $queueId,
                'call_started_at' => $startedAt,
                'call_duration_seconds' => $duration,
                'file_id' => $dto->fileId,
                'clip_duration_seconds' => $dto->clipDurationSeconds,
                'clip_checksum' => $dto->clipChecksum,
                'metadata_source' => $dto->sourceType->metadataSource(),
                'created_by_user_id' => $dto->createdByUserId,
            ]);
        });
    }

    private function validate(CreateInteractionDTO $dto): void
    {
        match ($dto->sourceType) {
            InteractionSourceType::Acd => $dto->callRecordId === null || $dto->manualInteractionId !== null
                ? throw new InvalidArgumentException('Modo ACD requiere call_record_id y sin manual_interaction_id.')
                : true,
            InteractionSourceType::ManualClipWithAcd => $dto->callRecordId === null || $dto->manualInteractionId === null
                ? throw new InvalidArgumentException('Modo Clip+ACD requiere call_record_id y manual_interaction_id.')
                : true,
            InteractionSourceType::ManualClipManualMetadata => $dto->callRecordId !== null || $dto->manualInteractionId === null
                ? throw new InvalidArgumentException('Modo manual requiere manual_interaction_id y sin call_record_id.')
                : true,
        };
    }
}
