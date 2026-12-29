<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\DTOs\CallStartDTO;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateCallRecordAction
{
    public function execute(CallStartDTO $dto): CallRecord
    {
        return DB::transaction(function () use ($dto) {
            $queueId = $this->resolveQueueId($dto->queueName);

            try {
                $record = CallRecord::firstOrCreate(
                    ['cisco_call_id' => $dto->ciscoCallId],
                    [
                        'queue_id' => $queueId,
                        'phone_number' => $dto->phoneNumber,
                        'ivr_started_at' => $dto->ivrStartedAt,
                        'status' => 'pending_operator',
                    ]
                );
            } catch (UniqueConstraintViolationException $exception) {
                $record = CallRecord::query()
                    ->where('cisco_call_id', $dto->ciscoCallId)
                    ->first();

                if ($record === null) {
                    throw $exception;
                }
            }

            return $record;
        });
    }

    private function resolveQueueId(string $queueName): ?int
    {
        if (empty($queueName)) {
            return null;
        }

        return CallQueue::where('name', $queueName)->value('id');
    }
}
