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

        // Leer cabecera
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return 0;
        }

        $importedCount = 0;
        $rowCount = 0;

        // Cargar caches iniciales
        $this->primeCaches();

        DB::beginTransaction();
        try {
            while (($data = fgetcsv($handle)) !== false) {
                $rowCount++;

                if (count($header) !== count($data)) {
                    Log::warning("Fila inbound {$rowCount} malformada en {$filePath}.");

                    continue;
                }

                $row = array_combine($header, $data);

                try {
                    $dto = UccxCallDataDTO::fromCsvRow($row);
                    $this->persistRecord($dto);
                    $importedCount++;
                } catch (\Exception $e) {
                    Log::warning("Error procesando fila {$rowCount} en {$filePath}: ".$e->getMessage());

                    continue;
                }

                // Chunking transactions for large files
                if ($importedCount % 500 === 0) {
                    DB::commit();
                    DB::beginTransaction();
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error masivo importando UCCX {$filePath}: ".$e->getMessage());
            throw $e;
        } finally {
            fclose($handle);
        }

        return $importedCount;
    }

    private function primeCaches(): void
    {
        $queues = CallQueue::pluck('id', 'name')->toArray();
        $this->queueCache = [];
        foreach ($queues as $name => $id) {
            $this->queueCache[strtoupper(trim(str_replace('*', '', (string) $name)))] = $id;
        }

        // EmployeeLookupRepository ya precargó en el constructor (warmup)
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
            // Merge existing record with new data (Max values for times usually represent the final state)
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
