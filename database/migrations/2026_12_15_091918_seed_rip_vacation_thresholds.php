<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['key' => 'rip.vacation_accrual_every_days', 'value' => '11', 'description' => 'Art.42: 1 día por 11 trabajados', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_max_accumulation', 'value' => '60', 'description' => 'Art.43.3: tope 2 meses', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_min_fraction', 'value' => '7', 'description' => 'Art.43.6: fraccionamiento mínimo 7 días', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_notice_days', 'value' => '30', 'description' => 'Art.44: aviso 30 días al subalterno', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_postpone_notice_days', 'value' => '15', 'description' => 'Art.43.5: posposición aviso 15 días hábiles', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_postpone_max_months', 'value' => '3', 'description' => 'Art.43.5: reprogramación máx 3 meses', 'category' => 'rip_threshold'],
            ['key' => 'rip.vacation_settlement_days', 'value' => '30', 'description' => 'Art.47: liquidación ≤30 días', 'category' => 'rip_threshold'],
        ];

        foreach ($rows as $row) {
            DB::table('operational_settings')->updateOrInsert(['key' => $row['key']], $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('operational_settings')->where('category', 'rip_threshold')->where('key', 'like', 'rip.vacation\_%')->delete();
    }
};
