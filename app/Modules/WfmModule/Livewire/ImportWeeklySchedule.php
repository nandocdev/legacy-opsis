<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\OrganizationModule\Models\OrganizationalUnit;
use App\Modules\PersonnelModule\Models\Employee;
use App\Modules\WfmModule\Actions\ImportTeamWeeklyScheduleAction;
use App\Modules\WfmModule\Models\OperationalSetting;
use App\Modules\WfmModule\Models\Schedule;
use App\Modules\WfmModule\Models\WeeklySchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Componente para importar horarios semanales desde archivos CSV.
 */
class ImportWeeklySchedule extends Component
{
    use WithFileUploads;

    public WeeklySchedule $week;

    public $csvFile;

    public array $importedData = [];

    public array $importSelectedDays = [];

    public array $availableSchedules = [];

    public string $delimiter = 'auto';

    public string $layout = 'auto';

    public array $parseNotices = [];

    public string $detectedDelimiter = ',';

    public string $detectedLayout = 'estandar';

    public bool $embedded = false;

    /**
     * Inicializar el componente y verificar permisos.
     */
    public function mount(WeeklySchedule $week): void
    {
        $this->authorize('schedules.manage');
        $this->week = $week;
        $this->availableSchedules = Schedule::where('is_active', true)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'start_time' => Carbon::parse($s->start_time)->format('H:i'),
                'end_time' => Carbon::parse($s->end_time)->format('H:i'),
            ])
            ->toArray();
    }

    /**
     * Disparado automáticamente al subir un archivo.
     */
    public function updatedCsvFile(): void
    {
        $this->processCsv();
    }

    public function updatedDelimiter(): void
    {
        $this->processCsv();
    }

    public function updatedLayout(): void
    {
        $this->processCsv();
    }

    private const DELIMITER_CANDIDATES = [',', ';', "\t", '|'];

    private function detectDelimiter(array $lines): ?string
    {
        $best = null;
        $bestScore = 0;

        foreach (self::DELIMITER_CANDIDATES as $candidate) {
            $counts = [];
            foreach (array_slice($lines, 0, 5) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $counts[] = substr_count($line, $candidate);
            }

            if (empty($counts) || min($counts) < 1) {
                continue;
            }

            // Consistencia entre líneas + volumen total.
            $score = array_sum($counts) - (max($counts) - min($counts)) * 2;

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $bestScore > 0 ? $best : null;
    }

    private function normalizeCell(?string $value): string
    {
        return trim(mb_strtolower($value ?? ''));
    }

    private function headerKey(string $cell): string
    {
        $key = $this->normalizeCell($cell);

        return str_replace(' ', '_', $key);
    }

    private function columnAliases(): array
    {
        return [
            'usuario' => ['usuario', 'username', 'user', 'empleado'],
            'centro' => ['centro', 'center', 'sede'],
            'jornada' => ['jornada', 'turno', 'shift', 'horario_nombre'],
            'horario' => ['horario', 'hora', 'hora_entrada', 'hora_inicio', 'inicio'],
            'almuerzo' => ['almuerzo', 'lunch', 'almuerzo_inicio', 'almuerzo_ini'],
            'descanso' => ['descanso', 'break', 'descanso_inicio', 'descanso_ini'],
            'entrada' => ['entrada', 'hora_inicio', 'hora_entrada', 'inicio', 'start', 'hora_entrada_turno'],
            'salida' => ['salida', 'hora_fin', 'hora_salida', 'fin', 'end', 'hora_fin_turno'],
            'almuerzo_ini' => ['almuerzo_ini', 'almuerzo_inicio', 'lunch_ini', 'lunch_inicio', 'ini_almuerzo', 'almuerzo_inicio_hora'],
            'almuerzo_fin' => ['almuerzo_fin', 'lunch_fin', 'fin_almuerzo', 'almuerzo_fin_hora'],
            'descanso_ini' => ['descanso_ini', 'descanso_inicio', 'break_ini', 'break_inicio', 'ini_descanso', 'descanso_inicio_hora'],
            'descanso_fin' => ['descanso_fin', 'break_fin', 'fin_descanso', 'descanso_fin_hora'],
        ];
    }

    private function findColumn(array $headerMap, array $aliases): ?int
    {
        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $headerMap)) {
                return $headerMap[$alias];
            }
        }

        return null;
    }

    /**
     * Procesa el archivo CSV subido y parsea su contenido.
     * Soporta varios delimitadores y dos perfiles de columnas (estándar y
     * explícito), con validación descriptiva por fila.
     */
    public function processCsv(): void
    {
        $this->parseNotices = [];

        if (! $this->csvFile) {
            return;
        }

        $this->validate([
            'csvFile' => 'required|file|max:2048',
        ]);

        $raw = @file_get_contents($this->csvFile->getRealPath());

        if ($raw === false || trim($raw) === '') {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'El archivo está vacío o no pudo leerse.'];
            \Flux::toast('El archivo está vacío o no es válido.', variant: 'danger');

            return;
        }

        // Normalización: BOM, codificación y saltos de línea.
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
            $this->parseNotices[] = ['level' => 'info', 'message' => 'El archivo no estaba en UTF-8; se convirtió automáticamente desde Windows-1252.'];
        }
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        $lines = array_values(array_filter(explode("\n", $raw), fn ($l) => trim($l) !== ''));

        if (count($lines) < 2) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'El archivo no contiene filas de datos (se requiere encabezado + al menos una fila).'];
            \Flux::toast('El archivo está vacío o no es válido.', variant: 'danger');

            return;
        }

        // Delimitador: manual o autodetectado.
        $delimiter = $this->delimiter;
        if ($delimiter === 'auto' || $delimiter === '') {
            $delimiter = $this->detectDelimiter($lines);
            if ($delimiter === null) {
                $this->importedData = [];
                $this->parseNotices[] = ['level' => 'error', 'message' => 'No se pudo detectar el delimitador. Use punto y coma, coma, tabulación o pipe, o selecciónelo manualmente.'];
                \Flux::toast('No se pudo detectar el delimitador del archivo.', variant: 'danger');

                return;
            }
        } elseif ($delimiter === 'tab') {
            $delimiter = "\t";
        }
        $this->detectedDelimiter = $delimiter;

        $rows = array_map(fn ($line) => str_getcsv($line, $delimiter, '"', '\\'), $lines);
        $header = array_shift($rows);
        $headerKeys = array_map(fn ($c) => $this->headerKey((string) $c), $header);
        $headerMap = [];
        foreach ($headerKeys as $index => $key) {
            if ($key !== '' && ! array_key_exists($key, $headerMap)) {
                $headerMap[$key] = $index;
            }
        }

        // Perfil de columnas: manual o autodetectado.
        $aliases = $this->columnAliases();
        $layout = $this->layout;
        if ($layout === 'auto' || $layout === '') {
            $hasExplicit = $this->findColumn($headerMap, $aliases['entrada']) !== null
                && $this->findColumn($headerMap, $aliases['salida']) !== null;
            $hasStandard = $this->findColumn($headerMap, $aliases['horario']) !== null && ! $hasExplicit;
            $layout = $hasStandard ? 'estandar' : ($hasExplicit ? 'explicito' : null);
        }

        if ($layout === null) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'No se reconoce el formato de columnas. Se esperaba el perfil estándar (usuario, centro, jornada, horario, almuerzo, descanso) o el perfil explícito (usuario, entrada, salida, almuerzo_ini, almuerzo_fin, descanso_ini, descanso_fin).'];
            \Flux::toast('Formato de columnas no reconocido.', variant: 'danger');

            return;
        }
        $this->detectedLayout = $layout;

        $colMap = ['layout' => $layout];
        $wanted = $layout === 'estandar'
            ? ['usuario', 'centro', 'jornada', 'horario', 'almuerzo', 'descanso']
            : ['usuario', 'centro', 'jornada', 'entrada', 'salida', 'almuerzo_ini', 'almuerzo_fin', 'descanso_ini', 'descanso_fin'];
        foreach ($wanted as $canonical) {
            $colMap[$canonical] = $this->findColumn($headerMap, $aliases[$canonical]);
        }

        $knownKeys = [];
        foreach ($aliases as $list) {
            foreach ($list as $alias) {
                $knownKeys[$alias] = true;
            }
        }
        $ignored = array_values(array_diff($headerKeys, array_keys($knownKeys)));
        $ignored = array_filter($ignored, fn ($k) => $k !== '');
        if (! empty($ignored)) {
            $this->parseNotices[] = ['level' => 'info', 'message' => 'Columnas ignoradas (no aportan datos): '.implode(', ', array_slice($ignored, 0, 8)).'.'];
        }

        if ($colMap['usuario'] === null) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'Falta la columna de colaborador (usuario).'];
            \Flux::toast('Falta la columna requerida: usuario.', variant: 'danger');

            return;
        }

        if ($layout === 'estandar' && $colMap['horario'] === null) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'Falta la columna requerida en CSV: horario.'];
            \Flux::toast('Falta la columna requerida en CSV: horario', variant: 'danger');

            return;
        }

        if ($layout === 'explicito' && ($colMap['entrada'] === null || $colMap['salida'] === null)) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'El perfil explícito requiere las columnas de entrada y salida (se aceptan alias: hora_inicio/hora_fin, inicio/fin).'];
            \Flux::toast('Faltan columnas de entrada y salida.', variant: 'danger');

            return;
        }

        $data = [];
        foreach ($rows as $row) {
            if (empty(array_filter($row, fn ($c) => trim((string) $c) !== ''))) {
                continue;
            }
            $data[] = $row;
        }

        if (empty($data)) {
            $this->importedData = [];
            $this->parseNotices[] = ['level' => 'error', 'message' => 'El archivo no contiene filas de datos.'];
            \Flux::toast('El archivo no contiene filas de datos.', variant: 'danger');

            return;
        }

        // Cargar configuraciones operativas
        $settings = OperationalSetting::pluck('value', 'key');
        $shiftMinutes = (int) ($settings['default_shift_minutes'] ?? 28800) / 60; // 8 horas = 480 min
        $lunchMinutes = (int) ($settings['default_lunch_minutes'] ?? 2700) / 60;   // 45 min
        $breakMinutes = (int) ($settings['default_break_minutes'] ?? 900) / 60;   // 15 min

        // Pre-validación de usuarios
        $usernamesInCsv = array_unique(array_map(fn ($row) => strtolower(trim($row[$colMap['usuario']] ?? '')), $data));
        $existingUsers = Employee::whereIn(DB::raw('LOWER(username)'), $usernamesInCsv)
            ->orWhereIn(DB::raw('LOWER(email)'), $usernamesInCsv)
            ->get()
            ->map(fn ($e) => [strtolower($e->username), strtolower($e->email)])
            ->flatten()
            ->unique()
            ->toArray();

        $scheduleNames = Schedule::where('is_active', true)->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->all();

        $delimiterLabel = $delimiter === "\t" ? 'tabulación' : ('\''.$delimiter.'\'');
        $this->parseNotices[] = ['level' => 'info', 'message' => 'Delimitador detectado: '.$delimiterLabel.' · Perfil: '.($layout === 'estandar' ? 'estándar' : 'explícito').'.'];

        // Resolución dinámica de Centro/Unidad según username (adscripción vigente).
        $unitCodesByUser = app(ImportTeamWeeklyScheduleAction::class)->resolveUnitCodesForUsernames($usernamesInCsv);

        $this->importedData = [];
        $autoFilled = 0;
        foreach ($data as $row) {
            $cell = fn (?int $index) => $index === null ? '' : trim((string) ($row[$index] ?? ''));

            $usuario = $cell($colMap['usuario']);
            $userExists = $usuario !== '' && in_array(strtolower($usuario), $existingUsers);

            if ($layout === 'estandar') {
                $parsed = $this->parseStandardRow($cell, $colMap, $shiftMinutes, $lunchMinutes, $breakMinutes);
            } else {
                $parsed = $this->parseExplicitRow($cell, $colMap);
            }

            $issues = $this->validateParsedRow($usuario, $userExists, $parsed, $scheduleNames, $layout);

            $jornadaLabel = $cell($colMap['jornada'] ?? null);
            $centroLabel = $cell($colMap['centro'] ?? null);

            if ($centroLabel === '' && $userExists) {
                $resolved = $unitCodesByUser[mb_strtolower($usuario)] ?? null;
                if ($resolved !== null) {
                    $centroLabel = $resolved;
                    $autoFilled++;
                }
            }

            if ($jornadaWarning = $this->jornadaWarning($jornadaLabel, $scheduleNames)) {
                $issues[] = $jornadaWarning;
            }

            if ($centroWarning = $this->centroWarning($centroLabel)) {
                $issues[] = $centroWarning;
            }

            $this->importedData[] = array_merge([
                'id' => uniqid(),
                'usuario' => $usuario,
                'user_exists' => $userExists,
                'jornada' => $jornadaLabel,
                'centro' => $centroLabel,
                'issues' => $issues,
            ], $parsed);
        }

        if ($autoFilled > 0) {
            $this->parseNotices[] = ['level' => 'info', 'message' => "Centro/Unidad autocompletado desde la adscripción vigente para {$autoFilled} fila(s). Verifique antes de aplicar."];
        }

        $summary = $this->validationSummary();
        if ($summary['errors'] > 0) {
            \Flux::toast("Se detectaron {$summary['errors']} fila(s) con errores. Revíselas antes de aplicar.", variant: 'danger');
        } elseif ($summary['warnings'] > 0) {
            \Flux::toast("Archivo válido con {$summary['warnings']} advertencia(s). Puede aplicar o corregir.", variant: 'warning');
        } else {
            \Flux::toast("Archivo válido: {$summary['valid']} fila(s) listas para aplicar.", variant: 'success');
        }
    }

    private function parseStandardRow(callable $cell, array $colMap, $shiftMinutes, $lunchMinutes, $breakMinutes): array
    {
        $entradaCarbon = $this->parseTime($cell($colMap['horario']));
        $salida = $entradaCarbon ? $entradaCarbon->copy()->addMinutes((int) $shiftMinutes)->format('H:i') : null;

        $iniAlmuerzo = $this->parseTime($cell($colMap['almuerzo']));
        $finAlmuerzo = $iniAlmuerzo ? (clone $iniAlmuerzo)->addMinutes((int) $lunchMinutes)->format('H:i') : null;

        $iniDescanso = $this->parseTime($cell($colMap['descanso']));
        $finDescanso = $iniDescanso ? (clone $iniDescanso)->addMinutes((int) $breakMinutes)->format('H:i') : null;

        return [
            'entrada' => $entradaCarbon?->format('H:i'),
            'entrada_raw' => $cell($colMap['horario']),
            'salida' => $salida,
            'ini_almuerzo' => $iniAlmuerzo?->format('H:i'),
            'ini_almuerzo_raw' => $cell($colMap['almuerzo']),
            'fin_almuerzo' => $finAlmuerzo,
            'ini_descanso' => $iniDescanso?->format('H:i'),
            'ini_descanso_raw' => $cell($colMap['descanso']),
            'fin_descanso' => $finDescanso,
        ];
    }

    private function parseExplicitRow(callable $cell, array $colMap): array
    {
        $entrada = $this->parseTime($cell($colMap['entrada']));
        $salida = $this->parseTime($cell($colMap['salida']));

        $iniAlmuerzo = $colMap['almuerzo_ini'] !== null ? $this->parseTime($cell($colMap['almuerzo_ini'])) : null;
        $finAlmuerzo = $colMap['almuerzo_fin'] !== null ? $this->parseTime($cell($colMap['almuerzo_fin'])) : null;
        $iniDescanso = $colMap['descanso_ini'] !== null ? $this->parseTime($cell($colMap['descanso_ini'])) : null;
        $finDescanso = $colMap['descanso_fin'] !== null ? $this->parseTime($cell($colMap['descanso_fin'])) : null;

        return [
            'entrada' => $entrada?->format('H:i'),
            'entrada_raw' => $cell($colMap['entrada']),
            'salida' => $salida?->format('H:i'),
            'salida_raw' => $cell($colMap['salida']),
            'ini_almuerzo' => $iniAlmuerzo?->format('H:i'),
            'ini_almuerzo_raw' => $cell($colMap['almuerzo_ini']),
            'fin_almuerzo' => $finAlmuerzo?->format('H:i'),
            'fin_almuerzo_raw' => $cell($colMap['almuerzo_fin']),
            'ini_descanso' => $iniDescanso?->format('H:i'),
            'ini_descanso_raw' => $cell($colMap['descanso_ini']),
            'fin_descanso' => $finDescanso?->format('H:i'),
            'fin_descanso_raw' => $cell($colMap['descanso_fin']),
            'almuerzo_ini_given' => $colMap['almuerzo_ini'] !== null && trim($cell($colMap['almuerzo_ini'])) !== '',
            'almuerzo_fin_given' => $colMap['almuerzo_fin'] !== null && trim($cell($colMap['almuerzo_fin'])) !== '',
            'descanso_ini_given' => $colMap['descanso_ini'] !== null && trim($cell($colMap['descanso_ini'])) !== '',
            'descanso_fin_given' => $colMap['descanso_fin'] !== null && trim($cell($colMap['descanso_fin'])) !== '',
        ];
    }

    private function parseTime(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '' || strcasecmp($value, 'NULL') === 0 || $value === '-') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $th) {
            return null;
        }
    }

    private function validateParsedRow(string $usuario, bool $userExists, array $parsed, array $scheduleNames, string $layout): array
    {
        $issues = [];
        $error = fn (string $message) => ['level' => 'error', 'message' => $message];
        $warn = fn (string $message) => ['level' => 'warning', 'message' => $message];
        $rawOf = fn (string $key) => trim((string) ($parsed[$key.'_raw'] ?? $parsed[$key] ?? ''));
        $timeOf = fn (string $key) => ($r = $rawOf($key)) === '' ? null : $this->parseTime($r);

        if ($usuario === '') {
            $issues[] = $error('Falta el identificador del colaborador (columna usuario vacía).');
        } elseif (! $userExists) {
            $issues[] = $error("El colaborador '{$usuario}' no existe en el personal y será omitido al aplicar.");
        }

        $rawEntrada = $rawOf('entrada');
        $entrada = $timeOf('entrada');
        if ($rawEntrada === '') {
            $issues[] = $error('Falta la hora de entrada; es obligatoria.');
        } elseif ($entrada === null) {
            $issues[] = $error("Hora de entrada '{$rawEntrada}' inválida. Use formato 24h (ej. 08:00).");
        }

        if ($layout === 'explicito') {
            $rawSalida = $rawOf('salida');
            $salida = $timeOf('salida');
            if ($rawSalida === '') {
                $issues[] = $error('Falta la hora de salida; es obligatoria en el perfil explícito.');
            } elseif ($salida === null) {
                $issues[] = $error("Hora de salida '{$rawSalida}' inválida. Use formato 24h (ej. 17:00).");
            } elseif ($entrada !== null && $salida <= $entrada) {
                $issues[] = $warn("La salida ({$salida->format('H:i')}) no es posterior a la entrada ({$entrada->format('H:i')}); verifique si es un turno nocturno.");
            }

            foreach ([['almuerzo_ini', 'almuerzo_fin', 'almuerzo'], ['descanso_ini', 'descanso_fin', 'descanso']] as [$iniKey, $finKey, $label]) {
                $iniGiven = trim((string) ($parsed[$iniKey.'_raw'] ?? $parsed[$iniKey] ?? '')) !== '';
                $finGiven = trim((string) ($parsed[$finKey.'_raw'] ?? $parsed[$finKey] ?? '')) !== '';
                $iniVal = $timeOf($iniKey);
                $finVal = $timeOf($finKey);
                if ($iniGiven !== $finGiven) {
                    $issues[] = $warn("Par de {$label} incompleto: se ignorará al aplicar.");
                } elseif ($iniGiven && $iniVal === null) {
                    $issues[] = $error("Hora de {$label} '{$rawOf($iniKey)}' inválida. Use formato 24h.");
                } elseif ($finGiven && $finVal === null) {
                    $issues[] = $error("Hora de fin de {$label} '{$rawOf($finKey)}' inválida. Use formato 24h.");
                }
            }
        } else {
            foreach ([['ini_almuerzo', 'almuerzo'], ['ini_descanso', 'descanso']] as [$key, $label]) {
                $raw = $rawOf($key);
                if ($raw !== '' && strcasecmp($raw, 'NULL') !== 0 && $timeOf($key) === null) {
                    $issues[] = $error("Hora de {$label} '{$raw}' inválida. Use formato 24h o déjela vacía.");
                }
            }
        }

        return $issues;
    }

    private function jornadaWarning(?string $jornada, array $scheduleNames): ?array
    {
        $jornada = trim((string) $jornada);

        if ($jornada === '') {
            return null;
        }

        if (! in_array(mb_strtolower($jornada), $scheduleNames, true)) {
            return ['level' => 'warning', 'message' => "Jornada '{$jornada}' no coincide con ningún turno del catálogo; se usará el turno base por defecto."];
        }

        return null;
    }

    private function centroWarning(?string $centro): ?array
    {
        $centro = trim((string) $centro);

        if ($centro === '') {
            return null;
        }

        $exists = OrganizationalUnit::query()
            ->where('is_active', true)
            ->where(function ($q) use ($centro) {
                $q->where('code', $centro)
                    ->orWhereRaw('LOWER(code) = ?', [mb_strtolower($centro)])
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($centro)])
                    ->orWhereRaw('LOWER(acronym) = ?', [mb_strtolower($centro)]);
            })
            ->exists();

        if (! $exists) {
            return ['level' => 'warning', 'message' => "Centro '{$centro}' no coincide con ninguna unidad organizacional activa; se usará la adscripción vigente del colaborador."];
        }

        return null;
    }

    public function validationSummary(): array
    {
        $valid = 0;
        $warnings = 0;
        $errors = 0;

        foreach ($this->importedData as $row) {
            $hasError = false;
            $hasWarning = false;
            foreach ($row['issues'] ?? [] as $issue) {
                if (($issue['level'] ?? '') === 'error') {
                    $hasError = true;
                } elseif (($issue['level'] ?? '') === 'warning') {
                    $hasWarning = true;
                }
            }

            if ($hasError) {
                $errors++;
            } elseif ($hasWarning) {
                $warnings++;
            } else {
                $valid++;
            }
        }

        return ['valid' => $valid, 'warnings' => $warnings, 'errors' => $errors, 'total' => count($this->importedData)];
    }

    public function discardInvalidRows(): void
    {
        $this->importedData = array_values(array_filter($this->importedData, function ($row) {
            foreach ($row['issues'] ?? [] as $issue) {
                if (($issue['level'] ?? '') === 'error') {
                    return false;
                }
            }

            return true;
        }));

        \Flux::toast('Filas con errores descartadas de la previsualización.');
    }

    /**
     * Revalida una fila y, si el centro está vacío, lo resuelve dinámicamente
     * según el username (adscripción organizacional vigente).
     *
     * @param  array<string, string>|null  $unitCodesByUser  mapa precalculado (evita N+1 en lotes)
     */
    public function refreshRowValidation(int $index, ?array $unitCodesByUser = null): void
    {
        if (! isset($this->importedData[$index])) {
            return;
        }

        $row = &$this->importedData[$index];

        // Las celdas editan los valores visibles: se toman como nuevo contenido crudo.
        foreach (['entrada', 'salida', 'ini_almuerzo', 'fin_almuerzo', 'ini_descanso', 'fin_descanso'] as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field.'_raw'] = $row[$field];
            }
        }

        // Centro dinámico: solo autocompletar si está vacío (respeta edición manual).
        if (trim((string) ($row['centro'] ?? '')) === '' && trim((string) ($row['usuario'] ?? '')) !== '') {
            $map = $unitCodesByUser
                ?? app(ImportTeamWeeklyScheduleAction::class)->resolveUnitCodesForUsernames([(string) $row['usuario']]);
            $resolved = $map[mb_strtolower(trim((string) $row['usuario']))] ?? null;

            if ($resolved !== null) {
                $row['centro'] = $resolved;
                $row['user_exists'] = true;
            }
        }

        $scheduleNames = Schedule::where('is_active', true)->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->all();
        $issues = $this->validateParsedRow(
            (string) ($row['usuario'] ?? ''),
            (bool) ($row['user_exists'] ?? false),
            $row,
            $scheduleNames,
            $this->detectedLayout
        );

        if ($jornadaWarning = $this->jornadaWarning($row['jornada'] ?? null, $scheduleNames)) {
            $issues[] = $jornadaWarning;
        }

        if ($centroWarning = $this->centroWarning($row['centro'] ?? null)) {
            $issues[] = $centroWarning;
        }

        $row['issues'] = $issues;
    }

    /**
     * Hook reactivo para actualizar la hora de salida al cambiar la entrada.
     */
    public function updatedImportedData($value, $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2 && $parts[1] === 'entrada' && $this->detectedLayout !== 'explicito') {
            $index = (int) $parts[0];
            if ($value) {
                try {
                    $entradaCarbon = Carbon::parse($value);
                    $settings = OperationalSetting::pluck('value', 'key');
                    $shiftMinutes = (int) ($settings['default_shift_minutes'] ?? 28800) / 60;

                    $this->importedData[$index]['salida'] = $entradaCarbon->copy()->addMinutes($shiftMinutes)->format('H:i');
                } catch (\Exception $e) {
                }
            }
        }

        if (count($parts) === 2 && is_numeric($parts[0])) {
            $this->refreshRowValidation((int) $parts[0]);
        }
    }

    /**
     * Remueve una fila de los datos previsualizados.
     *
     * @param  int  $index
     */
    public function removeImportedRow($index): void
    {
        unset($this->importedData[$index]);
        $this->importedData = array_values($this->importedData);
    }

    /**
     * Resultado de la última aplicación (verificación posterior).
     *
     * @var array{created: int, updated: int, skipped: array, verified_assignments: int, verified_employees: int, fully_verified: bool}|null
     */
    public ?array $lastApplyResult = null;

    /**
     * Aplica la importación y guarda la información en la base de datos.
     *
     * Flujo en 4 estados: previsualización → aplicación pendiente →
     * verificación posterior → resultado confirmado. El éxito se mide
     * con lo efectivamente persistido, nunca con lo previsualizado.
     */
    public function applyImport(ImportTeamWeeklyScheduleAction $action): void
    {
        $this->validate([
            'importSelectedDays' => 'required|array|min:1',
            'importedData' => 'required|array|min:1',
        ]);

        $unitCodesByUser = $action->resolveUnitCodesForUsernames(array_column($this->importedData, 'usuario'));

        foreach ($this->importedData as $index => $row) {
            $this->refreshRowValidation((int) $index, $unitCodesByUser);
        }

        $summary = $this->validationSummary();

        if ($summary['errors'] > 0) {
            \Flux::toast("Hay {$summary['errors']} fila(s) con errores. Corrjalas o descártelas antes de aplicar.", variant: 'danger');

            return;
        }

        try {
            $result = $action->execute($this->week->id, 0, $this->importSelectedDays, $this->importedData);
        } catch (\Throwable $th) {
            report($th);
            \Flux::toast('La importación no se aplicó (cambios revertidos): '.$th->getMessage(), variant: 'danger');

            return;
        }

        $this->lastApplyResult = [
            'created' => $result->created,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
            'verified_assignments' => $result->verifiedAssignments,
            'verified_employees' => $result->verifiedEmployees,
            'fully_verified' => $result->isFullyVerified(),
        ];

        $this->importedData = [];
        $this->csvFile = null;
        $this->importSelectedDays = [];

        if (! $result->isFullyVerified()) {
            \Flux::toast("Verificación posterior: {$result->verifiedAssignments} de {$result->appliedRows()} asignación(es) persistidas. Revise el resultado.", variant: 'warning');
        } else {
            \Flux::toast("Aplicación confirmada: {$result->created} creada(s), {$result->updated} actualizada(s) en {$result->verifiedEmployees} colaborador(es).", variant: 'success');
        }

        if ($result->skippedCount() > 0) {
            \Flux::toast("{$result->skippedCount()} fila(s) omitida(s) con motivo registrado.", variant: 'warning');
        }

        if ($this->embedded) {
            $this->dispatch('import-applied');
        } else {
            $this->redirectRoute('schedules.planning.teams', ['week' => $this->week->id], navigate: true);
        }
    }

    public function render()
    {
        return view('wfm::livewire.import-weekly-schedule', [
            'days' => [
                1 => __('Lunes'),
                2 => __('Martes'),
                3 => __('Miércoles'),
                4 => __('Jueves'),
                5 => __('Viernes'),
                6 => __('Sábado'),
                7 => __('Domingo'),
            ],
        ]);
    }
}

/**
 * [RIESGOS]
 * - Carga de archivos CSV muy pesados que consuman memoria de ejecución → mitigado limitando a max:2048 KB de tamaño de archivo.
 * - Intentos de importar usuarios inexistentes → mitigado marcando en la interfaz visual a los agentes no coincidentes.
 * - Sobreescritura accidental de horarios previos → mitigado requiriendo selección manual de días específicos del periodo antes de la aplicación final.
 */
