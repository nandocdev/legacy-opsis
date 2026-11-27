<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\Queue\ConfigureQueueQualityAction;
use App\Modules\QualityModule\Actions\Sampling\CalculateSamplingComplianceAction;
use App\Modules\QualityModule\Actions\Sampling\UpsertSamplingTargetAction;
use App\Modules\QualityModule\Enums\SamplingStrategy;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\SamplingTarget;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class QueueQualityConfig extends Component
{
    public ?int $selectedQueueId = null;

    public ?string $formVersionId = null;

    public bool $isActive = true;

    public ?string $validFrom = null;

    public ?string $validTo = null;

    public string $samplingStrategy = 'manual';

    public string $periodType = 'monthly';

    public string $periodStart = '';

    public string $periodEnd = '';

    public ?int $targetPerAgent = null;

    public ?int $targetTotal = null;

    public bool $samplingActive = true;

    public string $exclusionsText = '';

    public function mount(): void
    {
        $first = CallQueue::qualityEvaluable()->orderBy('name')->first();
        $this->selectedQueueId = request()->filled('queue') ? (int) request('queue') : $first?->id;
        $this->periodStart = now()->startOfMonth()->toDateString();
        $this->periodEnd = now()->endOfMonth()->toDateString();

        $this->loadQueue();
    }

    public function selectQueue(int $queueId): void
    {
        $this->selectedQueueId = $queueId;
        $this->loadQueue();
    }

    public function save(
        ConfigureQueueQualityAction $configure,
        UpsertSamplingTargetAction $upsertSampling,
    ): void {
        Gate::authorize('update', QueueConfiguration::class);

        $this->validate([
            'formVersionId' => ['nullable', 'string', 'exists:quality_form_versions,id'],
            'validFrom' => ['nullable', 'date'],
            'validTo' => ['nullable', 'date', 'after_or_equal:validFrom'],
            'samplingStrategy' => ['required', 'string'],
            'periodType' => ['required', 'string', 'in:monthly,weekly,custom'],
            'periodStart' => ['required', 'date'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart'],
            'targetPerAgent' => ['nullable', 'integer', 'min:0'],
            'targetTotal' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($this->selectedQueueId === null) {
            return;
        }

        $configure->execute(
            $this->selectedQueueId,
            $this->formVersionId,
            $this->isActive,
            SamplingStrategy::from($this->samplingStrategy),
            ['valid_from' => $this->validFrom, 'valid_to' => $this->validTo],
        );

        if ($this->targetPerAgent !== null || $this->targetTotal !== null) {
            $upsertSampling->execute(
                $this->selectedQueueId,
                $this->periodType,
                $this->periodStart,
                $this->periodEnd,
                $this->targetPerAgent,
                $this->targetTotal,
                SamplingStrategy::from($this->samplingStrategy),
                $this->exclusionsText !== '' ? array_values(array_filter(array_map('trim', explode(',', $this->exclusionsText)))) : null,
                $this->samplingActive,
            );
        }

        $this->loadQueue();
        session()->flash('message', 'Configuración de calidad guardada.');
    }

    public function render(CalculateSamplingComplianceAction $compliance)
    {
        $queues = CallQueue::with('channel')
            ->qualityEvaluable()
            ->orderBy('name')
            ->get();

        $configurations = QueueConfiguration::with('formVersion')
            ->whereIn('queue_id', $queues->pluck('id'))
            ->get()
            ->keyBy('queue_id');

        $selected = $queues->firstWhere('id', $this->selectedQueueId);
        $configuration = $configurations->get($this->selectedQueueId);
        $formVersion = $configuration?->formVersion;
        $redFlags = $formVersion !== null
            ? $formVersion->redFlags()->with('redFlagCriteria')->get()
            : collect();

        $complianceResult = $this->selectedQueueId !== null
            ? $compliance->execute($this->selectedQueueId, $this->periodStart, $this->periodEnd)
            : null;

        return view('quality::livewire.queue-quality-config', [
            'queues' => $queues,
            'selected' => $selected,
            'configuration' => $configuration,
            'formVersion' => $formVersion,
            'publishedVersions' => FormVersion::with('form')
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->get(),
            'configurationVersionObsolete' => $configuration?->formVersion !== null
                && ! $configuration->formVersion->isAvailableForNewEvaluations(),
            'redFlags' => $redFlags,
            'compliance' => $complianceResult,
        ])->layout('layouts.app', ['title' => 'Configuración de Calidad por Cola']);
    }

    private function loadQueue(): void
    {
        if ($this->selectedQueueId === null) {
            return;
        }

        $configuration = QueueConfiguration::where('queue_id', $this->selectedQueueId)->first();
        $target = SamplingTarget::where('queue_id', $this->selectedQueueId)->latest('period_start')->first();

        $this->formVersionId = $configuration?->form_version_id;
        $this->isActive = $configuration?->is_active ?? true;
        $this->validFrom = $configuration?->valid_from?->toDateString();
        $this->validTo = $configuration?->valid_to?->toDateString();
        $this->samplingStrategy = $configuration?->sampling_strategy?->value ?? 'manual';

        if ($target !== null) {
            $this->periodType = $target->period_type;
            $this->periodStart = $target->period_start->toDateString();
            $this->periodEnd = $target->period_end->toDateString();
            $this->targetPerAgent = $target->target_per_agent;
            $this->targetTotal = $target->target_total;
            $this->samplingActive = $target->is_active;
            $this->exclusionsText = implode(', ', $target->exclusions ?? []);
        } else {
            $this->targetPerAgent = null;
            $this->targetTotal = null;
            $this->samplingActive = true;
            $this->exclusionsText = '';
        }
    }
}
