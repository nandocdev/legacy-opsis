<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['key' => 'rip.sick_max_yearly', 'value' => '15', 'description' => 'Art.55: tope fondo enfermedad/año', 'category' => 'rip_threshold'],
            ['key' => 'rip.sick_accrual_every_days', 'value' => '24', 'description' => 'Art.55: 1 día por 24 trabajados', 'category' => 'rip_threshold'],
            ['key' => 'rip.license_notice_days', 'value' => '30', 'description' => 'Art.54: preaviso licencias', 'category' => 'rip_threshold'],
            ['key' => 'rip.marriage_notice_days', 'value' => '15', 'description' => 'Art.14.7: aviso matrimonio', 'category' => 'rip_threshold'],
            ['key' => 'rip.union_notice_days', 'value' => '5', 'description' => 'Art.19: aviso gremial', 'category' => 'rip_threshold'],
            ['key' => 'rip.boss_permit_quarter_hours', 'value' => '8', 'description' => 'Art.18: 8h cada 4 meses', 'category' => 'rip_threshold'],
        ];

        foreach ($rows as $row) {
            DB::table('operational_settings')->updateOrInsert(['key' => $row['key']], $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('operational_settings')->whereIn('key', [
            'rip.sick_max_yearly', 'rip.sick_accrual_every_days', 'rip.license_notice_days',
            'rip.marriage_notice_days', 'rip.union_notice_days', 'rip.boss_permit_quarter_hours',
        ])->delete();
    }
};
