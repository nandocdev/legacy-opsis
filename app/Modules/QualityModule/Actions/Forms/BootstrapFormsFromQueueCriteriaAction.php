<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\QualityModule\Actions\Queue\ConfigureQueueQualityAction;
use App\Modules\QualityModule\Enums\FormStatus;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormClassification;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormRedFlag;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\QueueConfiguration;
use App\Modules\QualityModule\Models\QueueCriteria;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BootstrapFormsFromQueueCriteriaAction
{
    /**
     * Prioridad de instrumentos cuando una cola agrupa más de un origen legado.
     * WEB queda fuera de publicación mientras no existan interacciones web elegibles.
     *
     * @var string[]
     */
    private const ORIGIN_PRIORITY = [
        'CM-TR',
        'AU',
        'CM-CANC',
        'CM-CONF',
        'FARM',
        'SIPE',
        'WEB',
    ];

    /**
     * @var array<string, string>
     */
    private const ORIGIN_NAMES = [
        'CM-TR' => 'Citas Médicas - Trámite',
        'CM-CANC' => 'Citas Médicas - Cancelación',
        'CM-CONF' => 'Citas Médicas - Confirmación',
        'AU' => 'Atención al Usuario',
        'FARM' => 'Farmacia',
        'SIPE' => 'SIPE',
        'WEB' => 'Web / Telegram / WhatsApp',
    ];

    /**
     * @var array<int, array{label: string, min_score: int, max_score: int, color: string}>
     */
    private const DEFAULT_CLASSIFICATIONS = [
        ['label' => 'Crítico', 'min_score' => 0, 'max_score' => 59, 'color' => 'red'],
        ['label' => 'Bajo', 'min_score' => 60, 'max_score' => 79, 'color' => 'amber'],
        ['label' => 'Aceptable', 'min_score' => 80, 'max_score' => 89, 'color' => 'blue'],
        ['label' => 'Excelente', 'min_score' => 90, 'max_score' => 100, 'color' => 'green'],
    ];

    public function __construct(
        private readonly CreateFormVersionAction $createVersion,
        private readonly PublishFormVersionAction $publishVersion,
        private readonly ConfigureQueueQualityAction $configureQueue,
    ) {}

    /**
     * @return array{forms_created: int, versions_created: int, forms_published: int, queues_configured: int}
     */
    public function execute(): array
    {
        return DB::transaction(function () {
            $stats = [
                'forms_created' => 0,
                'versions_created' => 0,
                'forms_published' => 0,
                'queues_configured' => 0,
            ];

            $assignments = QueueCriteria::with(['queue', 'criteriaVersion.criteria'])
                ->get()
                ->filter(fn (QueueCriteria $item) => $item->criteriaVersion?->criteria !== null)
                ->groupBy('queue_id');

            $redFlagIds = RedFlagCriteria::where('is_active', true)->pluck('id');
            $configurations = QueueConfiguration::whereIn('queue_id', $assignments->pluck('queue_id')->unique())
                ->get()
                ->keyBy('queue_id');

            foreach ($assignments as $queueAssignments) {
                /** @var CallQueue $queue */
                $queue = $queueAssignments->first()->queue;

                $byOrigin = $queueAssignments->groupBy(
                    fn (QueueCriteria $item) => $this->resolveOrigin($item->criteriaVersion->criteria->code),
                )->sortBy(fn ($items, $origin) => $this->originRank($origin));

                $primaryOrigin = $byOrigin->keys()->first();
                $primaryPublishedVersion = null;

                foreach ($byOrigin as $origin => $originAssignments) {
                    $form = Form::firstOrCreate(
                        ['code' => 'QA-'.$origin],
                        [
                            'name' => self::ORIGIN_NAMES[$origin] ?? $origin,
                            'description' => 'Instrumento derivado de quality_queue_criteria.',
                            'channel_id' => $queue->channel_id,
                            'is_active' => true,
                            'legacy_source' => 'quality_queue_criteria',
                            'legacy_reference' => "queue:{$queue->id}:origin:{$origin}",
                        ],
                    );

                    if ($form->wasRecentlyCreated) {
                        $stats['forms_created']++;
                    }

                    $version = $form->versions()->latest('version')->first();

                    if (! $version) {
                        $version = $this->buildVersion($form, $originAssignments, $redFlagIds, $queue);
                        $stats['versions_created']++;
                    }

                    if ($origin === $primaryOrigin) {
                        if ($version->status === FormStatus::Draft && $version->source === 'bootstrap') {
                            $version = $this->publishVersion->execute($version);
                            $stats['forms_published']++;
                        }

                        if ($version->isPublished()) {
                            $primaryPublishedVersion = $version;
                        }
                    }
                }

                if ($primaryPublishedVersion === null) {
                    continue;
                }

                $configuration = $configurations->get($queue->id);

                if ($configuration === null) {
                    $configuration = $this->configureQueue->execute($queue->id, $primaryPublishedVersion->id);
                    $configurations->put($queue->id, $configuration);
                    $stats['queues_configured']++;
                }
            }

            return $stats;
        });
    }

    private function buildVersion(
        Form $form,
        Collection $assignments,
        Collection $redFlagIds,
        CallQueue $queue,
    ): FormVersion {
        $version = $this->createVersion->execute($form->id, null, [
            'min_score' => 60,
            'notes' => "Bootstrap desde quality_queue_criteria de la cola {$queue->name}.",
        ]);

        $version->update([
            'source' => 'bootstrap',
            'source_reference' => "queue:{$queue->id}",
        ]);

        $section = FormSection::create([
            'form_version_id' => $version->id,
            'name' => 'General',
            'orden' => 1,
        ]);

        foreach ($assignments->sortBy('orden')->values() as $index => $assignment) {
            FormCriterion::create([
                'form_section_id' => $section->id,
                'criteria_version_id' => $assignment->criteria_version_id,
                'orden' => $assignment->orden ?: $index + 1,
                'weight' => $assignment->criteriaVersion->puntaje,
                'comments_required' => false,
                'evidence_required' => false,
                'allow_no_aplica' => true,
            ]);
        }

        foreach (self::DEFAULT_CLASSIFICATIONS as $classification) {
            FormClassification::create([
                'form_version_id' => $version->id,
                ...$classification,
            ]);
        }

        foreach ($redFlagIds as $redFlagId) {
            FormRedFlag::create([
                'form_version_id' => $version->id,
                'red_flag_criteria_id' => $redFlagId,
            ]);
        }

        return $version->refresh();
    }

    private function resolveOrigin(string $criteriaCode): string
    {
        return Str::upper(Str::beforeLast($criteriaCode, '_'));
    }

    private function originRank(string $origin): int
    {
        $position = array_search($origin, self::ORIGIN_PRIORITY, true);

        return $position === false ? 999 : $position;
    }
}
