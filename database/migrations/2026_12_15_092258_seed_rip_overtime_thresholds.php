<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['key' => 'rip.overtime_max_pct', 'value' => '25', 'description' => 'Art.97.3: tope 25% sueldo', 'category' => 'rip_threshold'],
            ['key' => 'rip.overtime_dg_max_pct', 'value' => '50', 'description' => 'Art.97.4: DG hasta 50%', 'category' => 'rip_threshold'],
            ['key' => 'rip.overtime_rate_low', 'value' => '5.50', 'description' => 'Art.99: ≤B/.1000', 'category' => 'rip_threshold'],
            ['key' => 'rip.overtime_rate_high', 'value' => '6.00', 'description' => 'Art.99: >B/.1000', 'category' => 'rip_threshold'],
            ['key' => 'rip.overtime_claim_years', 'value' => '1', 'description' => 'Art.98: prescripción cobro 1 año', 'category' => 'rip_threshold'],
            ['key' => 'rip.viatic_food', 'value' => '4.00', 'description' => 'Art.103: alimentación', 'category' => 'rip_threshold'],
            ['key' => 'rip.viatic_transport_max', 'value' => '10.00', 'description' => 'Art.103: transporte máx', 'category' => 'rip_threshold'],
            ['key' => 'rip.regular_jornada_minutes', 'value' => '480', 'description' => 'Art.96: jornada regular referencia', 'category' => 'rip_threshold'],
        ];

        foreach ($rows as $row) {
            DB::table('operational_settings')->updateOrInsert(['key' => $row['key']], $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('operational_settings')->whereIn('key', [
            'rip.overtime_max_pct', 'rip.overtime_dg_max_pct', 'rip.overtime_rate_low',
            'rip.overtime_rate_high', 'rip.overtime_claim_years', 'rip.viatic_food',
            'rip.viatic_transport_max', 'rip.regular_jornada_minutes',
        ])->delete();
    }
};
