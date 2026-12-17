<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\PersonnelModule\Models\SanctionCatalog;
use Illuminate\Database\Seeder;

class RipSanctionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'RIP-2', 'nature' => 'Tardanzas injustificadas (Art. 9)', 'first_sanction' => 'verbal', 'repeat_sanction' => 'suspensión 3 días', 'direct_dismissal' => false],
            ['code' => 'RIP-4', 'nature' => 'Ausencia injustificada lunes/viernes (Art. 15)', 'first_sanction' => 'escrita', 'repeat_sanction' => 'destitución', 'direct_dismissal' => false],
            ['code' => 'RIP-7', 'nature' => 'Abandono >3 días (Art. 136.1)', 'first_sanction' => 'destitución', 'repeat_sanction' => null, 'direct_dismissal' => true],
            ['code' => 'RIP-27', 'nature' => 'Falsificar registro de asistencia (Art. 23.33)', 'first_sanction' => 'destitución', 'repeat_sanction' => null, 'direct_dismissal' => true],
            ['code' => 'RIP-37', 'nature' => 'Acoso sexual/laboral (Art. 23.28)', 'first_sanction' => 'destitución', 'repeat_sanction' => null, 'direct_dismissal' => true],
            ['code' => 'RIP-46', 'nature' => 'Omitir DJ parentesco (Art. 110)', 'first_sanction' => 'destitución', 'repeat_sanction' => null, 'direct_dismissal' => true],
        ];

        foreach ($rows as $row) {
            SanctionCatalog::updateOrCreate(['code' => $row['code']], $row);
        }
    }
}
