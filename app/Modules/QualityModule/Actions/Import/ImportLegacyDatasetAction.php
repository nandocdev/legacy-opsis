<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Import;

use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\QualityModule\Actions\Forms\PublishFormVersionAction;
use App\Modules\QualityModule\Enums\CalibrationParticipantRole;
use App\Modules\QualityModule\Enums\CalibrationParticipantStatus;
use App\Modules\QualityModule\Enums\CalibrationSessionStatus;
use App\Modules\QualityModule\Enums\EvaluationAnswer;
use App\Modules\QualityModule\Enums\EvaluationPurpose;
use App\Modules\QualityModule\Enums\EvaluationStatus;
use App\Modules\QualityModule\Enums\FindingImpact;
use App\Modules\QualityModule\Models\CalibrationParticipant;
use App\Modules\QualityModule\Models\CalibrationSession;
use App\Modules\QualityModule\Models\Criteria;
use App\Modules\QualityModule\Models\CriteriaVersion;
use App\Modules\QualityModule\Models\Evaluation;
use App\Modules\QualityModule\Models\EvaluationRedFlag;
use App\Modules\QualityModule\Models\EvaluationScore;
use App\Modules\QualityModule\Models\Feedback;
use App\Modules\QualityModule\Models\Form;
use App\Modules\QualityModule\Models\FormCriterion;
use App\Modules\QualityModule\Models\FormSection;
use App\Modules\QualityModule\Models\FormVersion;
use App\Modules\QualityModule\Models\Interaction;
use App\Modules\QualityModule\Models\ManualInteraction;
use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Importa el dataset legacy (docs/qa_database) al modelo mixto.
 *
 * Idempotente: formularios por código, red flags por texto, evaluaciones por
 * nota legacy en ManualInteraction y sesiones por código. Todo entra como
 * modo C (metadata manual, sin clip) salvo calibración, que agrupa por llamada.
 */
final class ImportLegacyDatasetAction
{
    private const QUEUE_MAP = [
        'CM-Tr' => 'CSQ_CENTRO_CONTACTO',
        'CM-Cn' => 'CSQ_CANCELACION_CITAS',
        'CM-Cnf' => 'CSQ_CONFIRMACION_CITAS',
        'CONF' => 'CSQ_CONFIRMACION_CITAS',
        'TR-FARM' => 'CSQ_FARMACIA',
        'SIPE' => 'CSQ_SIPE',
        'TR-WEB' => 'CSQ_INFORMACION_GENERAL',
        'TR-AyC' => 'CSQ_QUEJAS',
        'AU' => 'CSQ_CENTRO_CONTACTO',
        'CIGESA' => 'CSQ_INFORMACION_GENERAL',
    ];

    private const FORM_PREFIX_MAP = [
        'au' => ['AU'],
        'cm_canc' => ['CM-Cn'],
        'cm_conf' => ['CM-Cnf'],
        'cm_tr' => ['CM-Tr'],
        'conf' => ['CONF'],
        'farm' => ['TR-FARM'],
        'mor' => ['TR-AyC', 'CIGESA'],
        'sipe' => ['SIPE'],
        'web' => ['TR-WEB'],
    ];

    private const NULL_DATE = '3000-01-01';

    /** @var array<string, Employee> */
    private array $employees = [];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, CallQueue> */
    private array $queues = [];

    /** @var array<string, array{v1: FormVersion|null, v2: FormVersion|null}> */
    private array $forms = [];

    /** @var array<string, RedFlagCriteria> */
    private array $redFlags = [];

    private int $createdUsers = 0;

    private function uniqueEmployeeNumber(string $candidate): string
    {
        $number = $candidate;
        $suffix = 1;

        while (Employee::where('employee_number', $number)->exists()) {
            $suffix++;
            $number = "{$candidate}-{$suffix}";
        }

        return $number;
    }

    public function __construct(
        private PublishFormVersionAction $publish,
    ) {}

    /**
     * @param  array<int, string>  $only
     * @return array<string, int>
     */
    public function execute(string $path, array $only = [], ?int $limit = null, bool $dryRun = false): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directorio legacy no encontrado: {$path}");
        }

        $stats = ['forms' => 0, 'versions' => 0, 'criteria' => 0, 'red_flags' => 0, 'employees' => 0, 'users' => 0, 'evaluations' => 0, 'scores' => 0, 'feedbacks' => 0, 'sessions' => 0, 'skipped' => 0];

        if ($this->wants($only, 'forms')) {
            $stats['red_flags'] += $this->importRedFlags($path, $dryRun);
            $forms = $this->importForms($path, $dryRun);
            $stats['forms'] += $forms['forms'];
            $stats['versions'] += $forms['versions'];
            $stats['criteria'] += $forms['criteria'];
        }

        if ($this->wants($only, 'people')) {
            $people = $this->importPeople($path, $dryRun);
            $stats['employees'] += $people['employees'];
            $stats['users'] += $people['users'];
        }

        if ($this->wants($only, 'evaluations')) {
            $stats['evaluations'] += $this->importEvaluations($path, $limit, $dryRun, $stats);
        }

        if ($this->wants($only, 'calibration')) {
            $stats['sessions'] += $this->importCalibration($path, $limit, $dryRun, $stats);
        }

        $stats['users'] += $this->createdUsers;

        return $stats;
    }

    /** @param  array<int, string>  $only */
    private function wants(array $only, string $section): bool
    {
        return $only === [] || in_array($section, $only, true);
    }

    private function importRedFlags(string $path, bool $dryRun): int
    {
        $count = 0;

        foreach (glob($path.'/red_flag_*.csv') ?: [] as $file) {
            foreach ($this->readCsv($file) as $row) {
                $text = trim($row['criterio'] ?? $row['descripcion'] ?? '');

                if ($text === '' || isset($this->redFlags[mb_strtolower($text)])) {
                    continue;
                }

                $perdida = (int) ($row['perdida'] ?? 0);

                if ($dryRun) {
                    $count++;

                    continue;
                }

                $this->redFlags[mb_strtolower($text)] = RedFlagCriteria::firstOrCreate(
                    ['criterio_text' => $text],
                    ['perdida' => $perdida, 'impact_type' => FindingImpact::Penalty->value, 'impact_value' => $perdida, 'is_active' => true],
                );
                $count++;
            }
        }

        foreach (glob($path.'/_red_flag*.csv') ?: [] as $file) {
            foreach ($this->readCsv($file) as $row) {
                $text = trim($row['criterio'] ?? '');

                if ($text === '' || isset($this->redFlags[mb_strtolower($text)])) {
                    continue;
                }

                $perdida = (int) ($row['perdida'] ?? 0);

                if ($dryRun) {
                    $count++;

                    continue;
                }

                $this->redFlags[mb_strtolower($text)] = RedFlagCriteria::firstOrCreate(
                    ['criterio_text' => $text],
                    ['perdida' => $perdida, 'impact_type' => FindingImpact::Penalty->value, 'impact_value' => $perdida, 'is_active' => true],
                );
                $count++;
            }
        }

        return $count;
    }

    /** @return array{forms: int, versions: int, criteria: int} */
    private function importForms(string $path, bool $dryRun): array
    {
        $stats = ['forms' => 0, 'versions' => 0, 'criteria' => 0];

        foreach (glob($path.'/*eval*.csv') ?: [] as $file) {
            $basename = basename($file);
            $headers = $this->headers($file);

            if (! in_array('criterio', $headers, true)) {
                continue;
            }

            $prefix = strtolower(ltrim(explode('_eval', $basename, 2)[0], '_'));

            if (! isset(self::FORM_PREFIX_MAP[$prefix])) {
                continue;
            }

            $isV2 = (bool) preg_match('/24_25|25_26/', $basename);

            foreach (self::FORM_PREFIX_MAP[$prefix] as $tycall) {
                $created = $this->importFormVersion($tycall, $file, $isV2, $dryRun);
                $stats['forms'] += $created['forms'];
                $stats['versions'] += $created['versions'];
                $stats['criteria'] += $created['criteria'];
            }
        }

        return $stats;
    }

    /** @return array{forms: int, versions: int, criteria: int} */
    private function importFormVersion(string $tycall, string $file, bool $isV2, bool $dryRun): array
    {
        $code = "LEGACY-{$tycall}";
        $versionNumber = $isV2 ? 2 : 1;
        $validFrom = $isV2 ? '2025-01-01' : '2023-04-01';

        if ($dryRun) {
            $count = 0;
            foreach ($this->readCsv($file) as $row) {
                if (trim($row['criterio'] ?? '') !== '') {
                    $count++;
                }
            }

            return ['forms' => 0, 'versions' => 1, 'criteria' => $count];
        }

        $form = Form::firstOrCreate(
            ['code' => $code],
            ['name' => "Legado {$tycall}", 'description' => "Formulario importado del sistema legacy ({$tycall}).", 'is_active' => true, 'legacy_source' => 'qa_database', 'legacy_reference' => basename($file)],
        );
        $isNewForm = $form->wasRecentlyCreated;

        $version = FormVersion::firstOrCreate(
            ['form_id' => $form->id, 'version' => $versionNumber],
            ['status' => 'draft', 'notes' => "Importado legacy desde {$file}.", 'source' => 'legacy', 'source_reference' => basename($file)],
        );

        if (! $version->wasRecentlyCreated) {
            return ['forms' => $isNewForm ? 1 : 0, 'versions' => 0, 'criteria' => 0];
        }

        $section = FormSection::create(['form_version_id' => $version->id, 'name' => 'General', 'orden' => 1]);
        $orden = 0;
        $count = 0;

        foreach ($this->readCsv($file) as $row) {
            $text = trim($row['criterio'] ?? '');

            if ($text === '') {
                continue;
            }

            $orden++;
            $legacyId = trim($row['id'] ?? (string) $orden);
            $puntaje = (int) ($row['puntaje'] ?? 0);

            $criteria = Criteria::firstOrCreate(
                ['code' => "LEGACY-{$tycall}-v{$versionNumber}-{$legacyId}"],
            );
            $criteriaVersion = CriteriaVersion::create([
                'criteria_id' => $criteria->id,
                'version' => 1,
                'criterio_text' => $text,
                'puntaje' => $puntaje,
                'descripcion' => trim($row['descripción'] ?? $row['descripcion'] ?? '') ?: null,
                'valid_from' => $validFrom,
            ]);
            FormCriterion::create([
                'form_section_id' => $section->id,
                'criteria_version_id' => $criteriaVersion->id,
                'orden' => $orden,
                'weight' => $puntaje,
            ]);
            $count++;
        }

        $this->publish->execute($version->fresh());

        $this->forms[$tycall][$isV2 ? 'v2' : 'v1'] = $version->fresh();

        return ['forms' => $isNewForm ? 1 : 0, 'versions' => 1, 'criteria' => $count];
    }

    /** @return array{employees: int, users: int} */
    private function importPeople(string $path, bool $dryRun): array
    {
        $stats = ['employees' => 0, 'users' => 0];
        $files = glob($path.'/tbcolaboradores_*.csv') ?: [];

        if ($files === []) {
            return $stats;
        }

        foreach ($this->readCsv($files[0]) as $row) {
            $login = trim($row['login'] ?? '');

            if ($login === '' || $login === '---') {
                continue;
            }

            if ($dryRun) {
                $stats['employees']++;

                continue;
            }

            $email = filter_var(trim($row['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: strtolower($login).'@legado.local';

            $existing = Employee::where('username', $login)
                ->when($email, fn ($query) => $query->orWhere('email', $email))
                ->first();

            if ($existing) {
                $this->employees[$login] = $existing;

                continue;
            }

            $this->employees[$login] = Employee::create(
                [
                    'employee_number' => $this->uniqueEmployeeNumber(trim($row['numemp'] ?? '') !== '' ? trim($row['numemp']) : 'LEG-'.strtoupper($login)),
                    'username' => $login,
                    'first_name' => trim($row['nombre'] ?? $login),
                    'last_name' => trim(trim($row['apellidopat'] ?? '').' '.trim($row['apellidomat'] ?? '')) ?: null,
                    'email' => $email,
                    'is_active' => trim($row['activo'] ?? '') === 'Si',
                    'hire_date' => $this->nullDate($row['inicio_lab'] ?? null),
                    'metadata' => ['legacy_id' => $row['Id'] ?? null, 'legacy_cedula' => $row['cedula'] ?? null, 'legacy_cargo' => trim($row['cargo'] ?? '') ?: null],
                ],
            );
            $stats['employees']++;
        }

        return $stats;
    }

    private function resolveEmployee(string $login): Employee
    {
        if (isset($this->employees[$login])) {
            return $this->employees[$login];
        }

        $employee = Employee::where('username', $login)
            ->orWhere('email', 'like', $login.'@%')
            ->first();

        if (! $employee) {
            $employee = Employee::create([
                'employee_number' => $this->uniqueEmployeeNumber('LEG-'.strtoupper($login)),
                'username' => $login,
                'first_name' => $login,
                'last_name' => 'Legacy',
                'email' => strtolower($login).'@legado.local',
                'is_active' => true,
                'metadata' => ['legacy_stub' => true],
            ]);
        }

        return $this->employees[$login] = $employee;
    }

    private function resolveEvaluator(string $login, ?string $email = null): User
    {
        if (isset($this->users[$login])) {
            return $this->users[$login];
        }

        $user = User::where('email', $email ?? "{$login}@legado.local")->first();

        if (! $user) {
            $user = User::create([
                'name' => $login,
                'email' => $email ?? "{$login}@legado.local",
                'password' => Hash::make(Str::random(32)),
            ]);
            $user->assignRole(Role::findByName('quality-evaluator', 'web'));
            $this->createdUsers++;
        }

        return $this->users[$login] = $user;
    }

    private function resolveQueue(string $tycall): CallQueue
    {
        if (isset($this->queues[$tycall])) {
            return $this->queues[$tycall];
        }

        $name = self::QUEUE_MAP[$tycall] ?? null;

        if ($name === null) {
            throw new RuntimeException("Tycall sin mapa de cola: {$tycall}");
        }

        $queue = CallQueue::firstWhere('name', $name);

        if (! $queue) {
            $queue = CallQueue::create(['name' => $name, 'description' => "Cola importada legacy ({$tycall}).", 'is_active' => true, 'is_quality_evaluable' => true]);
        } elseif (! $queue->is_quality_evaluable) {
            $queue->update(['is_quality_evaluable' => true]);
        }

        return $this->queues[$tycall] = $queue;
    }

    /** @return array<string, array{v1: FormVersion|null, v2: FormVersion|null}> */
    private function formVersions(string $tycall): array
    {
        if (! isset($this->forms[$tycall])) {
            $form = Form::firstWhere('code', "LEGACY-{$tycall}");

            $this->forms[$tycall] = [
                'v1' => $form?->versions()->where('version', 1)->first(),
                'v2' => $form?->versions()->where('version', 2)->first(),
            ];
        }

        return $this->forms[$tycall];
    }

    /** @param  array<string, int>  $stats */
    private function importEvaluations(string $path, ?int $limit, bool $dryRun, array &$stats): int
    {
        $files = array_values(array_filter(
            glob($path.'/teval_*.csv') ?: [],
            fn (string $f) => (bool) preg_match('/^teval_\d+\.csv$/', basename($f)),
        ));

        if ($files === []) {
            return 0;
        }

        $count = 0;
        $chunk = [];

        foreach ($this->readCsv($files[0]) as $row) {
            if ($limit !== null && $count >= $limit) {
                break;
            }

            $chunk[] = $row;

            if (count($chunk) === 500) {
                $count += $this->importEvaluationChunk($chunk, $dryRun, $stats);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            $count += $this->importEvaluationChunk($chunk, $dryRun, $stats);
        }

        return $count;
    }

    /**
     * @param  array<int, array<string, string|null>>  $rows
     * @param  array<string, int>  $stats
     */
    private function importEvaluationChunk(array $rows, bool $dryRun, array &$stats): int
    {
        $count = 0;

        DB::transaction(function () use ($rows, $dryRun, &$count, &$stats) {
            foreach ($rows as $row) {
                if ($this->importEvaluationRow($row, $dryRun, $stats)) {
                    $count++;
                }
            }
        });

        return $count;
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  array<string, int>  $stats
     */
    private function importEvaluationRow(array $row, bool $dryRun, array &$stats): bool
    {
        $legacyId = trim($row['id'] ?? '');
        $tycall = trim($row['tycall'] ?? '');
        $agentLogin = trim($row['loguser'] ?? '');
        $evaluatorLogin = trim($row['logeval'] ?? '');

        if ($legacyId === '' || $tycall === '' || $evaluatorLogin === '' || ! isset(self::QUEUE_MAP[$tycall])) {
            $stats['skipped']++;

            return false;
        }

        if ($agentLogin === '') {
            $stats['skipped']++;

            return false;
        }

        $noteKey = "legacy:operational:{$tycall}:{$legacyId}";

        if (! $dryRun && ManualInteraction::where('notes', $noteKey)->exists()) {
            $stats['skipped']++;

            return false;
        }

        if ($dryRun) {
            return true;
        }

        $versions = $this->formVersions($tycall);
        $version = ($row['dteval'] ?? '') >= '2025-01-01' ? ($versions['v2'] ?? $versions['v1']) : ($versions['v1'] ?? $versions['v2']);

        if (! $version) {
            $stats['skipped']++;

            return false;
        }

        $criteria = $version->sections()->with('criteria.criteriaVersion')->get()->flatMap->criteria->sortBy('orden')->values();

        if ($criteria->isEmpty()) {
            $stats['skipped']++;

            return false;
        }

        $queue = $this->resolveQueue($tycall);
        $agent = $this->resolveEmployee($agentLogin);
        $evaluator = $this->resolveEvaluator($evaluatorLogin, $this->employeeEmail($agentLogin));

        $answers = [];
        for ($i = 1; $i <= $criteria->count(); $i++) {
            $answers[] = (int) ($row["preg{$i}"] ?? 0);
        }

        $score = array_sum($answers);

        $manual = ManualInteraction::create([
            'agent_employee_id' => $agent->id,
            'queue_id' => $queue->id,
            'call_started_at' => $this->dateTime($row['dtcall'] ?? null, $row['tmcall'] ?? null),
            'call_duration_seconds' => 0,
            'clip_duration_seconds' => 0,
            'clip_checksum' => hash('sha256', $noteKey),
            'extracted_by_user_id' => $evaluator->id,
            'extracted_at' => $this->dateTime($row['dteval'] ?? null, $row['tmeval'] ?? null) ?? now(),
            'notes' => $noteKey,
            'source_file_path' => "legado:{$tycall}:{$legacyId}",
        ]);

        $interaction = Interaction::create([
            'source_type' => 'manual_clip_manual_metadata',
            'manual_interaction_id' => $manual->id,
            'agent_employee_id' => $agent->id,
            'queue_id' => $queue->id,
            'call_started_at' => $manual->call_started_at,
            'call_duration_seconds' => 0,
            'metadata_source' => 'manual',
            'created_by_user_id' => $evaluator->id,
        ]);

        $maxScore = $criteria->sum(fn ($c) => (int) ($c->criteriaVersion?->puntaje ?? $c->weight ?? 0));
        $redFlagValue = trim($row['redflag'] ?? '');

        $evaluation = Evaluation::create([
            'queue_id' => $queue->id,
            'interaction_id' => $interaction->id,
            'form_version_id' => $version->id,
            'evaluation_purpose' => EvaluationPurpose::Operational->value,
            'employee_id' => $agent->id,
            'evaluator_id' => $evaluator->id,
            'dtcall' => $this->nullDate($row['dtcall'] ?? null),
            'tmcall' => $this->nullTime($row['tmcall'] ?? null),
            'dteval' => $this->nullDate($row['dteval'] ?? null),
            'tmeval' => $this->nullTime($row['tmeval'] ?? null),
            'score' => $score,
            'score_base' => $score,
            'score_final' => $score,
            'max_score_applicable' => $maxScore,
            'callobs' => $this->observations($row),
            'has_redflag' => $redFlagValue !== '',
            'status' => EvaluationStatus::Completed->value,
        ]);

        foreach ($criteria as $index => $formCriterion) {
            $peso = (int) ($formCriterion->criteriaVersion?->puntaje ?? $formCriterion->weight ?? 0);
            $obtained = $answers[$index] ?? 0;

            EvaluationScore::create([
                'evaluation_id' => $evaluation->id,
                'criteria_version_id' => $formCriterion->criteria_version_id,
                'criterio_text' => $formCriterion->criteriaVersion?->criterio_text,
                'respuesta' => $this->answer($obtained, $peso)->value,
                'peso' => $peso,
                'es_aplicable' => true,
                'puntaje_obtenido' => $obtained,
            ]);
            $stats['scores']++;
        }

        if ($redFlagValue !== '') {
            $this->attachRedFlag($evaluation, $redFlagValue);
        }

        if (! in_array(trim($row['feed'] ?? '0'), ['0', '', '---'], true)) {
            Feedback::create([
                'evaluation_id' => $evaluation->id,
                'obsfeed' => trim($row['obsfeed'] ?? '') !== '' ? trim($row['obsfeed']) : '(feedback legacy sin observaciones)',
                'created_by' => $evaluator->id,
            ]);
            $stats['feedbacks']++;
        }

        return true;
    }

    private function answer(int $obtained, int $peso): EvaluationAnswer
    {
        if ($peso > 0 && $obtained >= $peso) {
            return EvaluationAnswer::Cumple;
        }

        if ($obtained <= 0) {
            return EvaluationAnswer::NoCumple;
        }

        return EvaluationAnswer::Parcial;
    }

    /** @param  array<string, string|null>  $row */
    private function observations(array $row): ?string
    {
        $parts = [];

        $callobs = trim($row['callobs'] ?? '');

        if ($callobs !== '') {
            $parts[] = $callobs;
        }

        $chUser = trim($row['chlogcoor'] ?? '');

        if ($chUser !== '' && $chUser !== '---') {
            $parts[] = sprintf(
                'Challenge %s: score %s → nuevo %s. %s (%s %s)',
                $chUser,
                trim($row['chscore'] ?? '0'),
                trim($row['chnwscore'] ?? '0'),
                trim($row['chobs'] ?? ''),
                trim($row['dtch'] ?? ''),
                trim($row['tmch'] ?? ''),
            );
        }

        return $parts === [] ? null : implode("\n", $parts);
    }

    private function attachRedFlag(Evaluation $evaluation, string $value): void
    {
        $criteria = RedFlagCriteria::where('perdida', (int) $value)->orderBy('id')->first();

        if (! $criteria) {
            return;
        }

        $impact = $criteria->impact_value ?? $criteria->perdida ?? (int) $value;

        EvaluationRedFlag::create([
            'evaluation_id' => $evaluation->id,
            'red_flag_criteria_id' => $criteria->id,
            'impact_type' => $criteria->impact_type ?? FindingImpact::Penalty->value,
            'impact_value' => $impact,
            'penalty_applied' => $impact,
        ]);
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function importCalibration(string $path, ?int $limit, bool $dryRun, array &$stats): int
    {
        $files = glob($path.'/calibracion_*.csv') ?: [];

        if ($files === []) {
            return 0;
        }

        $groups = [];

        foreach ($this->readCsv($files[0]) as $row) {
            if ($limit !== null && count($groups) >= $limit) {
                break;
            }

            $key = trim($row['dtcall'] ?? '').'|'.trim($row['tmcall'] ?? '').'|'.trim($row['tycall'] ?? '');
            $groups[$key][] = $row;
        }

        $count = 0;

        foreach ($groups as $key => $rows) {
            [$dtcall, $tmcall, $tycall] = explode('|', $key);
            $code = 'CAL-LEG-'.str_replace('-', '', $dtcall).'-'.str_replace(':', '', $tmcall).'-'.Str::slug($tycall);

            if ($dryRun) {
                $count++;

                continue;
            }

            if (CalibrationSession::where('code', $code)->exists()) {
                continue;
            }

            DB::transaction(function () use ($rows, $code, $dtcall, $tmcall, $tycall, &$stats) {
                $first = $rows[0];
                $facilitator = $this->resolveEvaluator(trim($first['logeval'] ?? ''));
                $queue = $this->resolveQueue($tycall);

                $versions = $this->formVersions($tycall);
                $version = ($first['dteval'] ?? '') >= '2025-01-01' ? ($versions['v2'] ?? $versions['v1']) : ($versions['v1'] ?? $versions['v2']);

                if (! $version) {
                    return;
                }

                $criteria = $this->versionCriteria($version);

                if ($criteria->isEmpty()) {
                    return;
                }

                $agent = $this->resolveEmployee(trim($first['loguser'] ?? ''));

                $calibrationKey = "legacy:calibration:{$tycall}:{$dtcall}:{$tmcall}";

                $manual = ManualInteraction::create([
                    'agent_employee_id' => $agent->id,
                    'queue_id' => $queue->id,
                    'call_started_at' => $this->dateTime($dtcall, $tmcall),
                    'call_duration_seconds' => 0,
                    'clip_duration_seconds' => 0,
                    'clip_checksum' => hash('sha256', $calibrationKey),
                    'extracted_by_user_id' => $facilitator->id,
                    'extracted_at' => now(),
                    'notes' => $calibrationKey,
                    'source_file_path' => "legado:{$tycall}:calibracion:{$dtcall}:{$tmcall}",
                ]);

                $interaction = Interaction::create([
                    'source_type' => 'manual_clip_manual_metadata',
                    'manual_interaction_id' => $manual->id,
                    'agent_employee_id' => $agent->id,
                    'queue_id' => $queue->id,
                    'call_started_at' => $manual->call_started_at,
                    'call_duration_seconds' => 0,
                    'metadata_source' => 'manual',
                    'created_by_user_id' => $facilitator->id,
                ]);

                $sourceEvaluation = $this->createCalibrationEvaluation($first, $interaction, $version, $criteria, $queue, $stats);

                $session = CalibrationSession::create([
                    'code' => $code,
                    'title' => "Calibración legacy {$tycall} {$dtcall}",
                    'description' => 'Sesión importada del sistema legacy.',
                    'status' => CalibrationSessionStatus::Completed->value,
                    'interaction_id' => $interaction->id,
                    'employee_id' => $agent->id,
                    'queue_id' => $queue->id,
                    'source_evaluation_id' => $sourceEvaluation->id,
                    'form_version_id' => $version->id,
                    'facilitator_id' => $facilitator->id,
                    'created_by' => $facilitator->id,
                    'completed_at' => $this->dateTime($first['dteval'] ?? null, $first['tmeval'] ?? null),
                ]);

                $seenParticipants = [];

                foreach ($rows as $index => $row) {
                    $evaluation = $index === 0
                        ? $sourceEvaluation
                        : $this->createCalibrationEvaluation($row, $interaction, $version, $criteria, $queue, $stats);

                    if (! $evaluation || isset($seenParticipants[$evaluation->evaluator_id])) {
                        continue;
                    }

                    $seenParticipants[$evaluation->evaluator_id] = true;

                    CalibrationParticipant::create([
                        'calibration_session_id' => $session->id,
                        'user_id' => $evaluation->evaluator_id,
                        'role' => CalibrationParticipantRole::Evaluator->value,
                        'status' => CalibrationParticipantStatus::Submitted->value,
                        'evaluation_id' => $evaluation->id,
                        'submitted_at' => $this->dateTime($row['dteval'] ?? null, $row['tmeval'] ?? null),
                    ]);
                }
            });

            $count++;
        }

        return $count;
    }

    /** @return Collection<int, mixed> */
    private function versionCriteria(FormVersion $version)
    {
        return $version->sections()->with('criteria.criteriaVersion')->get()->flatMap->criteria->sortBy('orden')->values();
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  Collection<int, mixed>  $criteria
     * @param  array<string, int>  $stats
     */
    private function createCalibrationEvaluation(array $row, Interaction $interaction, FormVersion $version, $criteria, CallQueue $queue, array &$stats): ?Evaluation
    {
        $evaluatorLogin = trim($row['logeval'] ?? '');

        if ($evaluatorLogin === '') {
            return null;
        }

        $agent = $this->resolveEmployee(trim($row['loguser'] ?? '') ?: 'calibracion-sin-agente');
        $evaluator = $this->resolveEvaluator($evaluatorLogin, $this->employeeEmail($evaluatorLogin));

        $answers = [];
        for ($i = 1; $i <= $criteria->count(); $i++) {
            $answers[] = (int) ($row["preg{$i}"] ?? 0);
        }

        $score = array_sum($answers);
        $maxScore = $criteria->sum(fn ($c) => (int) ($c->criteriaVersion?->puntaje ?? $c->weight ?? 0));

        $evaluation = Evaluation::create([
            'queue_id' => $queue->id,
            'interaction_id' => $interaction->id,
            'form_version_id' => $version->id,
            'evaluation_purpose' => EvaluationPurpose::Calibration->value,
            'employee_id' => $agent->id,
            'evaluator_id' => $evaluator->id,
            'dtcall' => $this->nullDate($row['dtcall'] ?? null),
            'tmcall' => $this->nullTime($row['tmcall'] ?? null),
            'dteval' => $this->nullDate($row['dteval'] ?? null),
            'tmeval' => $this->nullTime($row['tmeval'] ?? null),
            'score' => $score,
            'score_base' => $score,
            'score_final' => $score,
            'max_score_applicable' => $maxScore,
            'callobs' => $this->observations($row),
            'has_redflag' => trim($row['redflag'] ?? '') !== '',
            'status' => EvaluationStatus::Completed->value,
        ]);

        foreach ($criteria as $index => $formCriterion) {
            $peso = (int) ($formCriterion->criteriaVersion?->puntaje ?? $formCriterion->weight ?? 0);
            $obtained = $answers[$index] ?? 0;

            EvaluationScore::create([
                'evaluation_id' => $evaluation->id,
                'criteria_version_id' => $formCriterion->criteria_version_id,
                'criterio_text' => $formCriterion->criteriaVersion?->criterio_text,
                'respuesta' => $this->answer($obtained, $peso)->value,
                'peso' => $peso,
                'es_aplicable' => true,
                'puntaje_obtenido' => $obtained,
            ]);
            $stats['scores']++;
        }

        $redFlagValue = trim($row['redflag'] ?? '');

        if ($redFlagValue !== '') {
            $this->attachRedFlag($evaluation, $redFlagValue);
        }

        return $evaluation;
    }

    private function employeeEmail(string $login): ?string
    {
        if (isset($this->employees[$login])) {
            return $this->employees[$login]->email;
        }

        return Employee::firstWhere('username', $login)?->email;
    }

    private function nullDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === self::NULL_DATE) {
            return null;
        }

        return $value;
    }

    private function nullTime(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '00:00:00') {
            return null;
        }

        return $value;
    }

    private function dateTime(?string $date, ?string $time): ?string
    {
        $date = $this->nullDate($date);

        if ($date === null) {
            return null;
        }

        $time = trim((string) $time);

        if ($time === '' || $time === '00:00:00') {
            $time = '00:00:00';
        }

        return "{$date} {$time}";
    }

    /** @return iterable<int, array<string, string|null>> */
    private function readCsv(string $path): iterable
    {
        $handle = fopen($path, 'r');

        if (! $handle) {
            throw new RuntimeException("No se pudo leer: {$path}");
        }

        $headers = fgetcsv($handle, 0, ',', '"', '');

        if ($headers === false) {
            fclose($handle);

            return;
        }

        $headers = array_map(fn ($h) => trim((string) $h), $headers);

        while (($line = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($line) !== count($headers)) {
                continue;
            }

            $row = array_combine($headers, array_map(fn ($v) => $v === '' ? null : $v, $line));

            yield $row === false ? [] : $row;
        }

        fclose($handle);
    }

    /** @return array<int, string> */
    private function headers(string $path): array
    {
        $handle = fopen($path, 'r');

        if (! $handle) {
            return [];
        }

        $headers = fgetcsv($handle, 0, ',', '"', '');
        fclose($handle);

        if ($headers === false) {
            return [];
        }

        return array_map(fn ($h) => trim((string) $h), $headers);
    }
}
