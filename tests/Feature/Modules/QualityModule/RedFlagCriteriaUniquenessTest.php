<?php

declare(strict_types=1);

use App\Modules\QualityModule\Models\RedFlagCriteria;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('rechaza criterios red flag duplicados por criterio_text', function () {
    RedFlagCriteria::create([
        'criterio_text' => 'Omisión de seguridad',
        'perdida' => 25,
        'impact_type' => 'penalty',
        'impact_value' => 25,
        'is_active' => true,
    ]);

    try {
        RedFlagCriteria::create([
            'criterio_text' => 'Omisión de seguridad',
            'perdida' => 10,
            'impact_type' => 'penalty',
            'impact_value' => 10,
            'is_active' => true,
        ]);
        $this->fail('Se esperaba violación del UNIQUE de quality_red_flag_criteria.criterio_text.');
    } catch (UniqueConstraintViolationException $exception) {
        expect($exception->getMessage())->toContain('quality_red_flag_criteria_criterio_text_unique');
    }

    DB::rollBack();
    DB::beginTransaction();

    expect(RedFlagCriteria::where('criterio_text', 'Omisión de seguridad')->count())->toBe(0);
});

it('consolida criterios red flag duplicados históricos antes de crear el índice único', function () {
    DB::statement('DROP INDEX IF EXISTS quality_red_flag_criteria_criterio_text_unique');

    $firstId = (string) Str::ulid();
    $secondId = (string) Str::ulid();

    DB::table('quality_red_flag_criteria')->insert([
        [
            'id' => $firstId,
            'criterio_text' => 'Criterio duplicado legacy',
            'perdida' => 10,
            'is_active' => true,
            'impact_type' => 'penalty',
            'impact_value' => 10,
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ],
        [
            'id' => $secondId,
            'criterio_text' => 'Criterio duplicado legacy',
            'perdida' => 20,
            'is_active' => true,
            'impact_type' => 'penalty',
            'impact_value' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $migration = require app_path('Modules/QualityModule/Database/Migrations/2026_12_29_130200_add_unique_criterio_text_to_quality_red_flag_criteria.php');
    $migration->up();

    expect(DB::table('quality_red_flag_criteria')->where('criterio_text', 'Criterio duplicado legacy')->pluck('id')->all())
        ->toBe([$firstId])
        ->and(DB::table('pg_indexes')
            ->where('tablename', 'quality_red_flag_criteria')
            ->where('indexname', 'quality_red_flag_criteria_criterio_text_unique')
            ->exists())->toBeTrue();
});
