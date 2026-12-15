<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\QualityModule\Actions\Queue\ConfigureQueueQualityAction;
use App\Modules\QualityModule\Actions\Queue\FindQueueConfigContextAction;
use App\Modules\QualityModule\Actions\Sampling\UpsertSamplingTargetAction;
use App\Modules\QualityModule\Enums\SamplingMode;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\QueueConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Component;

class QueueQualityConfig extends Component
{
    public ?int $selectedQueueId = null;

    public ?string $formVersionId = null;

    public bool $isActive = true;

    public ?string $validFrom = null;

    public ?string $validTo = null;

    public string $samplingStrategy = 'manual';

    public string $samplingMode = 'acd';

    public string $periodType = 'monthly';

    public string $periodStart = '';

    public string $periodEnd = '';

    public ?int $targetPerAgent = null;

    public ?int $targetTotal = null;

    public bool $samplingActive = true;

    /** @var array<int, int|string> */
    public array $excludedEmployeeIds = [];

    /** @var array<int, int|string> */
    public array $excludedSubtypeIds = [];

    /** @var array<int, string> */
    public array $excludedPhones = [];

    public string $phoneInput = '';

    public ?string $errorMessage = null;

    public function mount(FindQueueConfigContextAction $contextAction): void
    {
        $this->periodStart = now()->startOfMonth()->toDateString();
        $this->periodEnd = now()->endOfMonth()->toDateString();

        $requestedQueue = request()->filled('queue') ? (int) request('queue') : null;
        $context = $contextAction->execute($requestedQueue, $this->periodStart, $this->periodEnd, auth()->user());
        $this->selectedQueueId = $context['selectedQueueId'];

        $this->hydrateFromContext($context);
    }

    public function selectQueue(int $queueId, FindQueueConfigContextAction $contextAction): void
    {
        $this->selectedQueueId = $queueId;
        $this->errorMessage = null;
        $context = $contextAction->execute($queueId, $this->periodStart, $this->periodEnd, auth()->user());
        $this->hydrateFromContext($context);
    }

    public function addPhoneExclusion(): void
    {
        $this->errorMessage = null;
        $entries = array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->phoneInput) ?: []));

        foreach ($entries as $phone) {
            if (! in_array($phone, $this->excludedPhones, true)) {
                $this->excludedPhones[] = $phone;
            }
        }

        $this->phoneInput = '';
    }

    public function removePhoneExclusion(string $phone): void
    {
        $this->excludedPhones = array_values(array_filter(
            $this->excludedPhones,
            fn (string $item): bool => $item !== $phone,
        ));
    }

    public function save(
        ConfigureQueueQualityAction $configure,
        UpsertSamplingTargetAction $upsertSampling,
        FindQueueConfigContextAction $contextAction,
    ): void {
        Gate::authorize('update', QueueConfiguration::class);
        $this->errorMessage = null;

        if ($this->phoneInput !== '') {
            $this->addPhoneExclusion();
        }

        $this->validate([
            'formVersionId' => ['nullable', 'string', 'exists:quality_form_versions,id'],
            'validFrom' => ['nullable', 'date'],
            'validTo' => ['nullable', 'date', 'after_or_equal:validFrom'],
            'samplingStrategy' => ['required', 'string'],
            'samplingMode' => ['required', 'string', 'in:acd,mixed,manual'],
            'periodType' => ['required', 'string', 'in:monthly,weekly,custom'],
            'periodStart' => ['required', 'date'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart'],
            'targetPerAgent' => ['nullable', 'integer', 'min:0'],
            'targetTotal' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($this->selectedQueueId === null) {
            return;
        }

        try {
            $strategy = SamplingStrategy::from($this->samplingStrategy);
            $mode = SamplingMode::from($this->samplingMode);

            $configure->execute(
                $this->selectedQueueId,
                $this->formVersionId !== '' ? $this->formVersionId : null,
                $this->isActive,
                $strategy,
                [
                    'valid_from' => $this->validFrom !== '' ? $this->validFrom : null,
                    'valid_to' => $this->validTo !== '' ? $this->validTo : null,
                ],
                $mode,
            );

            if ($this->targetPerAgent !== null || $this->targetTotal !== null) {
                $exclusionsPayload = [
                    'employee_ids' => array_values(array_map('intval', $this->excludedEmployeeIds)),
                    'case_subtype_ids' => array_values(array_map('intval', $this->excludedSubtypeIds)),
                    'phones' => $this->excludedPhones,
                ];

                $upsertSampling->execute(
                    $this->selectedQueueId,
                    $this->periodType,
                    $this->periodStart,
                    $this->periodEnd,
                    $this->targetPerAgent,
                    $this->targetTotal,
                    $strategy,
                    $exclusionsPayload,
                    $this->samplingActive,
                    auth()->user(),
                );
            }
        } catch (InvalidArgumentException|AuthorizationException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $context = $contextAction->execute($this->selectedQueueId, $this->periodStart, $this->periodEnd, auth()->user());
        $this->hydrateFromContext($context);
        session()->flash('message', 'Configuración de calidad guardada.');
    }

    public function render(FindQueueConfigContextAction $contextAction)
    {
        $context = $contextAction->execute($this->selectedQueueId, $this->periodStart, $this->periodEnd, auth()->user());

        return view('quality::livewire.queue-quality-config', $context)
            ->layout('layouts.app', ['title' => 'Configuración de Calidad por Cola']);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function hydrateFromContext(array $context): void
    {
        $configuration = $context['configuration'];
        $target = $context['target'];

        $this->formVersionId = $configuration?->form_version_id;
        $this->isActive = $configuration?->is_active ?? true;
        $this->validFrom = $configuration?->valid_from?->toDateString();
        $this->validTo = $configuration?->valid_to?->toDateString();
        $this->samplingStrategy = $configuration?->sampling_strategy?->value ?? 'manual';
        $this->samplingMode = $configuration?->sampling_mode?->value ?? 'acd';

        if ($target !== null) {
            $this->periodType = $target->period_type;
            $this->periodStart = $target->period_start->toDateString();
            $this->periodEnd = $target->period_end->toDateString();
            $this->targetPerAgent = $target->target_per_agent;
            $this->targetTotal = $target->target_total;
            $this->samplingActive = $target->is_active;

            $rawExclusions = $target->exclusions ?? [];
            $isAssoc = is_array($rawExclusions) && $rawExclusions !== [] && array_keys($rawExclusions) !== range(0, count($rawExclusions) - 1);

            if ($isAssoc) {
                $this->excludedEmployeeIds = array_values(array_map('intval', (array) ($rawExclusions['employee_ids'] ?? [])));
                $this->excludedSubtypeIds = array_values(array_map('intval', (array) ($rawExclusions['case_subtype_ids'] ?? [])));
                $this->excludedPhones = array_values(array_map('strval', (array) ($rawExclusions['phones'] ?? [])));
            } else {
                $this->excludedEmployeeIds = [];
                $this->excludedSubtypeIds = [];
                $this->excludedPhones = array_values(array_map('strval', (array) $rawExclusions));
            }
        } else {
            $this->targetPerAgent = null;
            $this->targetTotal = null;
            $this->samplingActive = true;
            $this->excludedEmployeeIds = [];
            $this->excludedSubtypeIds = [];
            $this->excludedPhones = [];
        }

        $this->phoneInput = '';
    }
}
