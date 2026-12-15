<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            ['key' => 'rip.training_yearly_hours', 'value' => '40', 'description' => 'Art.86: 40h/año', 'category' => 'rip_threshold'],
            ['key' => 'rip.training_cert_days', 'value' => '30', 'description' => 'Art.84: constancia ≤1 mes', 'category' => 'rip_threshold'],
            ['key' => 'rip.eval_min_months', 'value' => '3', 'description' => 'Art.74: mínimo 3 meses', 'category' => 'rip_threshold'],
        ];

        foreach ($rows as $row) {
            DB::table('operational_settings')->updateOrInsert(['key' => $row['key']], $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('operational_settings')->whereIn('key', [
            'rip.training_yearly_hours', 'rip.training_cert_days', 'rip.eval_min_months',
        ])->delete();
    }
};
