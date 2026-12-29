<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\DTOs\CallCloseDTO;
use App\Modules\ConnectModule\Models\CallRecord;
use Illuminate\Support\Facades\DB;

final class CloseCallRecordAction
{
    public function execute(CallRecord $record, CallCloseDTO $dto): CallRecord
    {
        return DB::transaction(function () use ($record, $dto) {
            $locked = CallRecord::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->closed_at !== null) {
                return $locked;
            }

            $locked->update([
                'ivr_ended_at' => $dto->ivrEndedAt,
                'status' => $dto->status,
                'closed_at' => now(),
            ]);

            return $locked->refresh();
        });
    }
}
