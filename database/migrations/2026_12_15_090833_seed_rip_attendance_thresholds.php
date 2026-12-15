<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * RIP Arts. 6-12, 15, 136: umbrales versionados, sin hardcode.
     */
    public function up(): void
    {
        $thresholds = [
            ['key' => 'rip.max_lunch_minutes', 'value' => '45', 'description' => 'Art.9: pausa alimentación máxima', 'category' => 'rip_threshold'],
            ['key' => 'rip.early_notice_hours', 'value' => '2', 'description' => 'Art.14/16: aviso ausencia primeras 2h', 'category' => 'rip_threshold'],
            ['key' => 'rip.medical_cert_deadline_days', 'value' => '2', 'description' => 'Art.14/16: certificado incapacidad 2 días hábiles post-reintegro', 'category' => 'rip_threshold'],
            ['key' => 'rip.max_justifiable_tardies_per_month', 'value' => '3', 'description' => 'Art.12: 4ª tardanza no justificable por jefe', 'category' => 'rip_threshold'],
            ['key' => 'rip.abandonment_consecutive_days', 'value' => '3', 'description' => 'Art.15/136.1: >3 días consecutivos = abandono/destitución', 'category' => 'rip_threshold'],
            ['key' => 'rip.monday_friday_limit_12m', 'value' => '4', 'description' => 'Art.136.2: >4 lunes/viernes en 12m = destitución', 'category' => 'rip_threshold'],
            ['key' => 'rip.monthly_report_deadline_day', 'value' => '5', 'description' => 'Art.10: reporte mensual primeros 5 días', 'category' => 'rip_threshold'],
        ];

        foreach ($thresholds as $row) {
            DB::table('operational_settings')->updateOrInsert(['key' => $row['key']], $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('operational_settings')->where('category', 'rip_threshold')->delete();
    }
};
