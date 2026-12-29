<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Actions;

use App\Modules\ConnectModule\DTOs\UccxCallDataDTO;
use App\Modules\ConnectModule\Enums\ContactDisposition;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\CallRecord;
use App\Shared\Contracts\Employees\EmployeeLookupRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ImportUccxInboundAction
{
    private const CHUNK_SIZE = 500;

    /** @var array<string, int> */
    private array $queueCache = [];

    public function __construct(
        private readonly EmployeeLookupRepositoryInterface $employeeLookup,
    ) {
        $this->employeeLookup->warmup();
    }

    public function execute(string $filePath): int
    {
        if (! file_exists($filePath)) {
            throw new \InvalidArgumentException("El archivo no existe: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            throw new \RuntimeException("No se pudo abrir el archivo: {$filePath}");
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return 0;
        }

        $this->primeCaches();

        $importedCount = 0;
        $rowCount = 0;
        $chunk = [];

        try {
            while (($data = fgetcsv($handle)) !== false) {
                $rowCount++;

                if (count($header) !== count($data)) {
                    Log::warning("Fila inbound {$rowCount} malformada en {$filePath}.");

                    continue;
                }

                $chunk[] = [
                    'row' => array_combine($header, $data),
                    'row_count' => $rowCount,
                ];

                if (count($chunk) >= self::CHUNK_SIZE) {
                    $importedCount += $this->processChunk($chunk, $filePath);
                    $chunk = [];
                }
            }

            if ($chunk !== []) {
                $importedCount += $this->processChunk($chunk, $filePath);
            }
        } finally {
            fclose($handle);
        }

        return $importedCount;
    }

    /**
     * @param  array<int, array{row: array<string, string|null>, row_count: int}>  $chunk
     */
    private function processChunk(array $chunk, string $filePath): int
    {
        return DB::transaction(function () use ($chunk, $filePath): int {
            $imported = 0;

            foreach ($chunk as $item) {
                $savepoint = 'uccx_row_'.$item['row_count'];

                DB::statement("SAVEPOINT {$savepoint}");

                try {
                    $dto = UccxCallDataDTO::fromCsvRow($item['row']);
                    $this->persistRecord($dto);
                    $imported++;
                    DB::statement("RELEASE SAVEPOINT {$savepoint}");
                } catch (\Throwable $e) {
                    DB::statement("ROLLBACK TO SAVEPOINT {$savepoint}");
                    DB::statement("RELEASE SAVEPOINT {$savepoint}");
                    Log::warning("Error procesando fila {$item['row_count']} en {$filePath}: ".$e->getMessage());
                }
            }

            return $imported;
        });
    }

    private function primeCaches(): void
    {
        $queues = CallQueue::pluck('id', 'name')->toArray();
        $this->queueCache = [];
        foreach ($queues as $name => $id) {
            $this->queueCache[strtoupper(trim(str_replace('*', '', (string) $name)))] = $id;
        }
    }

    private function persistRecord(UccxCallDataDTO $dto): void
    {
        /** @var CallRecord|null $record */
        $record = CallRecord::where('cisco_call_id', $dto->ciscoCallId)->first();

        $queueId = null;
        if ($dto->queueName) {
            $firstQueue = explode(',', $dto->queueName)[0];
            $cleanQueueName = strtoupper(trim(str_replace('*', '', $firstQueue)));
            $queueId = $this->queueCache[$cleanQueueName] ?? null;
        }

        $employeeId = null;
        if ($dto->agentName) {
            $employeeId = $this->employeeLookup->resolve(loginId: null, fullName: $dto->agentName);
        }

        $status = $this->mapStatus($dto->contactDisposition);

        if ($record) {
            $record->update([
                'sequence_number' => max((int) $record->sequence_number, $dto->sequenceNumber),
                'queue_id' => $record->queue_id ?? $queueId,
                'employee_id' => $record->employee_id ?? $employeeId,
                'talk_time' => max((int) $record->talk_time, $dto->talkTime),
                'ring_time' => max((int) $record->ring_time, $dto->ringTime),
                'work_time' => max((int) $record->work_time, $dto->workTime),
                'queue_time' => max((int) $record->queue_time, $dto->queueTime),
                'status' => $status !== 'pending_operator' ? $status : $record->status,
                'contact_disposition' => $dto->contactDisposition,
            ]);
        } else {
            CallRecord::create([
                'cisco_call_id' => $dto->ciscoCallId,
                'sequence_number' => $dto->sequenceNumber,
                'queue_id' => $queueId,
                'phone_number' => $dto->originatingNumber,
                'destination_number' => $dto->destinationNumber,
                'ivr_started_at' => $dto->startedAt,
                'ivr_ended_at' => $dto->endedAt,
                'talk_time' => $dto->talkTime,
                'ring_time' => $dto->ringTime,
                'work_time' => $dto->workTime,
                'queue_time' => $dto->queueTime,
                'contact_disposition' => $dto->contactDisposition,
                'employee_id' => $employeeId,
                'raw_agent_name' => $dto->agentName,
                'status' => $status,
            ]);
        }
    }

    private function mapStatus(int $disposition): string
    {
        return ContactDisposition::statusFor($disposition);
    }
}
