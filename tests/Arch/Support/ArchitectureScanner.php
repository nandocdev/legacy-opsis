<?php

declare(strict_types=1);

namespace Tests\Arch\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ArchitectureScanner
{
    /**
     * @return array<string, list<string>>
     */
    public static function scan(): array
    {
        $root = dirname(__DIR__, 3);
        $modules = self::modules($root);
        $tableOwners = self::tableOwners($root, $modules);

        $violations = [
            'R1_cross_module_models' => [],
            'R2_cross_module_symbols' => [],
            'R3_cross_module_relations' => [],
            'R4_cross_module_tables' => [],
            'R5_cross_module_container' => [],
            'R6_circular_pairs' => [],
            'R7_internal_access' => [],
            'R8_shared_domain_events' => [],
            'R8_shared_module_imports' => [],
            'LAYER_wrong_direction' => [],
        ];

        $edges = [];
        $phpFiles = self::phpFiles($root.'/app/Modules');

        foreach ($phpFiles as $path) {
            $relative = ltrim(substr($path, strlen($root) + 1), '/');
            $module = self::moduleOfPath($relative, $modules);

            if ($module === null) {
                continue;
            }

            $content = (string) file_get_contents($path);
            $imports = self::imports($content);

            foreach ($imports as $import) {
                if (! str_starts_with($import, 'App\\Modules\\')) {
                    continue;
                }

                $other = self::moduleOfClass($import, $modules);

                if ($other === null || $other === $module) {
                    continue;
                }

                $edges[$module][$other] = true;

                if (str_contains($import, '\\Internal\\') || str_ends_with($import, '\\Internal')) {
                    $violations['R7_internal_access'][] = $relative.'|'.$import;
                } elseif (str_contains($import, '\\Models\\') || str_contains($import, '\\Alerts\\Models\\')) {
                    $violations['R1_cross_module_models'][] = $relative.'|'.$import;
                } else {
                    $violations['R2_cross_module_symbols'][] = $relative.'|'.$import;
                }
            }

            $importMap = self::importMap($content);

            foreach (self::relations($content) as $relation) {
                [$relationType, $symbol] = $relation;
                $resolved = self::resolveClass($symbol, $importMap);

                if (! str_starts_with($resolved, 'App\\Modules\\')) {
                    continue;
                }

                $other = self::moduleOfClass($resolved, $modules);

                if ($other === null || $other === $module) {
                    continue;
                }

                $violations['R3_cross_module_relations'][] = $relative.'|'.$relationType.'|'.$resolved;
            }

            foreach (self::tableReferences($content) as [$kind, $table]) {
                $owner = $tableOwners[$table] ?? null;

                if ($owner === null || $owner === self::moduleKey($module)) {
                    continue;
                }

                $violations['R4_cross_module_tables'][] = $relative.'|'.$kind.'|'.$table;
            }

            foreach (self::containerResolutions($content) as $symbol) {
                $resolved = self::resolveClass($symbol, $importMap);

                if (! str_starts_with($resolved, 'App\\Modules\\')) {
                    continue;
                }

                $other = self::moduleOfClass($resolved, $modules);

                if ($other === null || $other === $module) {
                    continue;
                }

                $violations['R5_cross_module_container'][] = $relative.'|'.$resolved;
            }

            $layerViolations = self::layerViolations($relative, $imports);

            foreach ($layerViolations as $layerViolation) {
                $violations['LAYER_wrong_direction'][] = $relative.'|'.$layerViolation.'|'.$module;
            }
        }

        $violations['R6_circular_pairs'] = self::circularPairs($edges);
        $violations = array_map(
            static fn (array $items): array => self::uniqueSorted($items),
            $violations
        );

        $violations['R8_shared_domain_events'] = self::sharedDomainEvents($root);
        $violations['R8_shared_module_imports'] = self::sharedModuleImports($root);

        return $violations;
    }

    /**
     * @return array<string, int>
     */
    public static function counts(): array
    {
        return array_map(static fn (array $items): int => count($items), self::scan());
    }

    /**
     * @return list<string>
     */
    private static function modules(string $root): array
    {
        $modules = [];

        foreach (glob($root.'/app/Modules/*Module', GLOB_ONLYDIR) ?: [] as $dir) {
            $modules[] = basename($dir);
        }

        sort($modules);

        return $modules;
    }

    private static function moduleKey(string $module): string
    {
        return (string) preg_replace('/Module$/', '', $module);
    }

    private static function moduleOfPath(string $relative, array $modules): ?string
    {
        if (! preg_match('#^app/Modules/([^/]+)/#', $relative, $matches)) {
            return null;
        }

        return in_array($matches[1], $modules, true) ? $matches[1] : null;
    }

    private static function moduleOfClass(string $class, array $modules): ?string
    {
        if (! preg_match('/^App\\\\Modules\\\\([^\\\\]+)\\\\/', $class, $matches)) {
            return null;
        }

        return in_array($matches[1], $modules, true) ? $matches[1] : null;
    }

    /**
     * @return list<SplFileInfo|string>
     */
    private static function phpFiles(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private static function imports(string $content): array
    {
        preg_match_all(
            '/^\s*use\s+(?:(function|const)\s+)?([A-Za-z0-9_\\\\]+)(?:\s+as\s+[A-Za-z0-9_]+)?\s*;/m',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        $imports = [];

        foreach ($matches as $match) {
            if (($match[1] ?? '') !== '') {
                continue;
            }

            $imports[] = ltrim($match[2], '\\');
        }

        return array_values(array_unique($imports));
    }

    /**
     * @return array<string, string>
     */
    private static function importMap(string $content): array
    {
        preg_match_all(
            '/^\s*use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+([A-Za-z0-9_]+))?\s*;/m',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        $map = [];

        foreach ($matches as $match) {
            $class = ltrim($match[1], '\\');
            $alias = $match[2] ?? basename(str_replace('\\', '/', $class));
            $map[$alias] = $class;
        }

        return $map;
    }

    private static function resolveClass(string $symbol, array $importMap): string
    {
        $symbol = ltrim($symbol, '\\');

        if (str_contains($symbol, '\\')) {
            return $symbol;
        }

        return $importMap[$symbol] ?? $symbol;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private static function relations(string $content): array
    {
        $methods = 'belongsTo|hasOne|hasMany|belongsToMany|hasOneThrough|hasManyThrough|morphTo|morphMany|morphOne|morphToMany|morphedByMany';

        preg_match_all(
            '/->(?:'.$methods.')\s*\(\s*([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)::class/',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        return array_map(
            static fn (array $match): array => [self::relationFromMatch($match[0]), ltrim($match[1], '\\')],
            $matches
        );
    }

    private static function relationFromMatch(string $match): string
    {
        return preg_match('/->([A-Za-z]+)/', $match, $m) ? $m[1] : 'relation';
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private static function tableReferences(string $content): array
    {
        $references = [];

        preg_match_all('/DB::table\s*\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $references[] = ['db_table', $match[1]];
        }

        preg_match_all('/->from\s*\(\s*[\'"]([A-Za-z0-9_]+)(?:\s+as\s+[A-Za-z0-9_]+)?[\'"]/', $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $references[] = ['from', $match[1]];
        }

        preg_match_all('/->(?:join|leftJoin|rightJoin|crossJoin)\s*\(\s*[\'"]([A-Za-z0-9_]+)(?:\s+as\s+[A-Za-z0-9_]+)?[\'"]/', $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $kind = preg_match('/->([A-Za-z]+)/', $match[0], $m) ? $m[1] : 'join';
            $references[] = [$kind, $match[1]];
        }

        return $references;
    }

    /**
     * @return list<string>
     */
    private static function containerResolutions(string $content): array
    {
        preg_match_all(
            '/(?:app|resolve)\s*\(\s*([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)::class/',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        return array_map(static fn (array $match): string => ltrim($match[1], '\\'), $matches);
    }

    /**
     * @param  list<string>  $imports
     * @return list<string>
     */
    private static function layerViolations(string $relative, array $imports): array
    {
        $violations = [];
        $isModel = (bool) preg_match('#^app/Modules/[^/]+/(?:Models|Alerts/Models)/#', $relative);
        $isApplicationLayer = (bool) preg_match('#^app/Modules/[^/]+/(?:Actions|Services)/#', $relative);

        foreach ($imports as $import) {
            if (! preg_match('#^App\\\\Modules\\\\[^\\\\]+\\\\([^\\\\]+)\\\\#', $import, $matches)) {
                continue;
            }

            $layer = $matches[1];

            if ($isModel && in_array($layer, ['Http', 'Livewire', 'Actions', 'Jobs', 'Console', 'Providers'], true)) {
                $violations[] = 'module_'.$layer;
            }

            if ($isApplicationLayer && in_array($layer, ['Http', 'Livewire'], true)) {
                $violations[] = 'module_'.$layer;
            }
        }

        return array_values(array_unique($violations));
    }

    /**
     * @param  array<string, array<string, bool>>  $edges
     * @return list<string>
     */
    private static function circularPairs(array $edges): array
    {
        $pairs = [];

        foreach (array_keys($edges) as $source) {
            foreach (array_keys($edges[$source]) as $target) {
                if ($source === $target) {
                    continue;
                }

                if (isset($edges[$target][$source])) {
                    $pair = [$source, $target];
                    sort($pair);
                    $pairs[] = $pair[0].'<->'.$pair[1];
                }
            }
        }

        return array_values(array_unique($pairs));
    }

    /**
     * @return list<string>
     */
    private static function sharedDomainEvents(string $root): array
    {
        $events = [];

        foreach (self::phpFiles($root.'/app/Shared/Events') as $path) {
            $events[] = ltrim(substr($path, strlen($root) + 1), '/');
        }

        return $events;
    }

    /**
     * @return list<string>
     */
    private static function sharedModuleImports(string $root): array
    {
        $violations = [];

        foreach (self::phpFiles($root.'/app/Shared') as $path) {
            $relative = ltrim(substr($path, strlen($root) + 1), '/');
            $content = (string) file_get_contents($path);

            foreach (self::imports($content) as $import) {
                if (str_starts_with($import, 'App\\Modules\\')) {
                    $violations[] = $relative.'|'.$import;
                }
            }
        }

        return $violations;
    }

    /**
     * @param  array<string, array<string, bool>>  $edges
     * @return list<string>
     */
    private static function uniqueSorted(array $items): array
    {
        $items = array_values(array_unique($items));
        sort($items);

        return $items;
    }

    /**
     * @param  list<string>  $modules
     * @return array<string, string>
     */
    private static function tableOwners(string $root, array $modules): array
    {
        $owners = [];

        $auditPath = $root.'/docs/roadmap/evidence/F2-S01/schema-audit.json';

        if (is_file($auditPath)) {
            $audit = json_decode((string) file_get_contents($auditPath), true);

            foreach ((array) ($audit['table_ownership'] ?? []) as $owner => $tables) {
                foreach ((array) $tables as $table) {
                    $owners[(string) $table] = (string) $owner;
                }
            }
        }

        foreach ($modules as $module) {
            $key = self::moduleKey($module);

            foreach (self::phpFiles($root.'/app/Modules/'.$module.'/Database/Migrations') as $path) {
                $content = (string) file_get_contents($path);
                preg_match_all('/Schema::create\s*\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $content, $matches);
                foreach ($matches[1] as $table) {
                    $owners[$table] = $key;
                }
            }

            foreach (self::phpFiles($root.'/app/Modules/'.$module.'/Models') as $path) {
                $content = (string) file_get_contents($path);
                if (preg_match('/protected\s+\$table\s*=\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $content, $match)) {
                    $owners[$match[1]] = $key;
                }
            }
        }

        return $owners;
    }
}
