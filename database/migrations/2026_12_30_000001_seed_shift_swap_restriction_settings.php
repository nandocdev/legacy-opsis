<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            [
                'key' => 'swap.max_per_team_monthly',
                'value' => '0',
                'description' => 'Cantidad máxima de cambios de turno permitidos por equipo al mes (0 = sin límite).',
                'category' => 'shift_swap',
            ],
            [
                'key' => 'swap.absence_cooldown_days',
                'value' => '30',
                'description' => 'Días de inhabilitación para solicitar o aceptar cambios de turno tras una ausencia injustificada en un turno intercambiado (0 = desactivado).',
                'category' => 'shift_swap',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('operational_settings')->updateOrInsert(
                ['key' => $row['key']],
                $row + ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        DB::table('operational_settings')
            ->where('category', 'shift_swap')
            ->whereIn('key', [
                'swap.max_per_team_monthly',
                'swap.absence_cooldown_days',
            ])
            ->delete();
    }
};
