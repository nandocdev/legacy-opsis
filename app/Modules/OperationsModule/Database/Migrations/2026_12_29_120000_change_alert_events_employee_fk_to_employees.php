<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE alert_events DROP CONSTRAINT IF EXISTS alert_events_employee_id_foreign');

        // Valores legacy que contienen users.id y tienen un Employee asociado.
        DB::statement(<<<'SQL'
            UPDATE alert_events ae
            SET employee_id = (
                SELECT e.id
                FROM employees e
                WHERE e.user_id = ae.employee_id
                ORDER BY (e.deleted_at IS NULL) DESC, e.id ASC
                LIMIT 1
            )
            WHERE ae.employee_id IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM employees direct WHERE direct.id = ae.employee_id)
              AND EXISTS (SELECT 1 FROM employees mapped WHERE mapped.user_id = ae.employee_id)
        SQL);

        // Valores sin empleado resoluble: se preserva el id original en context y se
        // libera la FK para no perder trazabilidad ni bloquear la migración.
        DB::statement(<<<'SQL'
            UPDATE alert_events ae
            SET context = CASE
                    WHEN ae.context IS NULL THEN jsonb_build_object('legacy_alert_event_employee_id', ae.employee_id)
                    WHEN jsonb_typeof(ae.context) = 'object' THEN ae.context || jsonb_build_object('legacy_alert_event_employee_id', ae.employee_id)
                    ELSE jsonb_build_object('legacy_alert_event_employee_id', ae.employee_id, 'legacy_context', ae.context)
                END,
                employee_id = NULL
            WHERE ae.employee_id IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM employees e WHERE e.id = ae.employee_id)
        SQL);

        DB::statement('ALTER TABLE alert_events ADD CONSTRAINT alert_events_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE alert_events DROP CONSTRAINT IF EXISTS alert_events_employee_id_foreign');

        DB::statement(<<<'SQL'
            UPDATE alert_events ae
            SET employee_id = (SELECT e.user_id FROM employees e WHERE e.id = ae.employee_id LIMIT 1)
            WHERE ae.employee_id IS NOT NULL
              AND EXISTS (SELECT 1 FROM employees e WHERE e.id = ae.employee_id)
        SQL);

        DB::statement(<<<'SQL'
            UPDATE alert_events ae
            SET employee_id = NULL
            WHERE ae.employee_id IS NOT NULL
              AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id = ae.employee_id)
        SQL);

        DB::statement('ALTER TABLE alert_events ADD CONSTRAINT alert_events_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES users(id) ON DELETE SET NULL');
    }
};
