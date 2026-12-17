<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Clave de idempotencia para sincronización controlada (Fase 4, addendum A4).
        // NULLS NOT DISTINCT: un source siempre viene informado, el otro es NULL.
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS fact_absence_source_unique ON fact_absence (dim_date_id, dim_employee_id, source_exception_id, source_leave_id) NULLS NOT DISTINCT');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS fact_absence_source_unique');
    }
};
