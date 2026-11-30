<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_unit_responsibilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organizational_unit_id')
                ->constrained('organizational_units')
                ->onDelete('cascade');
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('restrict');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');
            $table->string('reason', 500)->nullable();
            $table->timestamps();

            $table->index('organizational_unit_id', 'org_unit_resp_unit_idx');
            $table->index('employee_id', 'org_unit_resp_employee_idx');
            $table->index(['valid_from', 'valid_until'], 'org_unit_resp_dates_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE organizational_unit_responsibilities ADD CONSTRAINT org_unit_resp_valid_dates CHECK (valid_until IS NULL OR valid_until >= valid_from)');
            DB::statement('CREATE UNIQUE INDEX org_unit_resp_one_open ON organizational_unit_responsibilities (organizational_unit_id) WHERE valid_until IS NULL');
            DB::statement("ALTER TABLE organizational_unit_responsibilities ADD CONSTRAINT org_unit_resp_no_overlap EXCLUDE USING gist (organizational_unit_id WITH =, daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)') WITH &&)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_unit_responsibilities');
    }
};
