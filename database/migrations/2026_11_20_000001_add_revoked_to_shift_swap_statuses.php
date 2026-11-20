<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $this->replacePgCheck('shift_swap_requests', ['pending', 'accepted', 'rejected', 'approved', 'cancelled', 'revoked']);
            $this->replacePgCheck('shift_swap_approvals', ['pending', 'approved', 'rejected', 'revoked']);

            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE shift_swap_requests MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE shift_swap_approvals MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");

            return;
        }

        // SQLite y otros: texto libre, sin CHECK que actualizar.
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $this->replacePgCheck('shift_swap_approvals', ['pending', 'approved', 'rejected']);
            $this->replacePgCheck('shift_swap_requests', ['pending', 'accepted', 'rejected', 'approved', 'cancelled']);

            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE shift_swap_requests MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE shift_swap_approvals MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");
        }
    }

    private function replacePgCheck(string $table, array $values): void
    {
        DB::statement('ALTER TABLE '.$table.' DROP CONSTRAINT IF EXISTS '.$table.'_status_check');

        $escaped = array_map(fn ($value) => "'".$value."'", $values);
        $list = implode(', ', $escaped);

        DB::statement(
            'ALTER TABLE '.$table.' ADD CONSTRAINT '.$table.'_status_check '.
            'CHECK (status IN ('.$list.'))'
        );
    }
};
