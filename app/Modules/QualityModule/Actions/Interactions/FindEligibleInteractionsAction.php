<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Interactions;

use App\Modules\ConnectModule\Models\CallRecord;
use App\Modules\QualityModule\Enums\InteractionSourceType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Generalización de FindEligibleCallRecordsAction al modelo Interaction.
 * F0.5: solo modo ACD (source_type = acd). Modos B/C en F1.
 */
final class FindEligibleInteractionsAction
{
    public function __construct(private FindEligibleCallRecordsAction $eligibleCallRecords) {}

    /**
     * @param  array{queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     */
    public function execute(
        array $filters = [],
        int $perPage = 15,
        int|string|null $viewerId = null,
        InteractionSourceType $sourceType = InteractionSourceType::Acd,
    ): LengthAwarePaginator {
        if ($sourceType !== InteractionSourceType::Acd) {
            throw new \InvalidArgumentException('F0.5 solo soporta source_type=acd. Modos manuales en F1.');
        }

        return $this->eligibleCallRecords->execute($filters, $perPage, $viewerId);
    }

    /**
     * @param  array{queue_id?: int|null, employee_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     * @return Builder<CallRecord>
     */
    public function buildQuery(
        array $filters = [],
        int|string|null $viewerId = null,
        InteractionSourceType $sourceType = InteractionSourceType::Acd,
    ): Builder {
        if ($sourceType !== InteractionSourceType::Acd) {
            throw new \InvalidArgumentException('F0.5 solo soporta source_type=acd. Modos manuales en F1.');
        }

        return $this->eligibleCallRecords->buildQuery($filters, $viewerId);
    }
}
