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
        Schema::create('employee_supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('supervisor_employee_id')->constrained('employees')->onDelete('restrict');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('employee_id', 'emp_sup_employee_idx');
            $table->index('supervisor_employee_id', 'emp_sup_supervisor_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE employee_supervisors ADD CONSTRAINT emp_sup_not_self CHECK (employee_id <> supervisor_employee_id)');
            DB::statement('ALTER TABLE employee_supervisors ADD CONSTRAINT emp_sup_valid_dates CHECK (valid_until IS NULL OR valid_until >= valid_from)');
            DB::statement('CREATE UNIQUE INDEX emp_sup_one_current ON employee_supervisors (employee_id) WHERE valid_until IS NULL');
            DB::statement("ALTER TABLE employee_supervisors ADD CONSTRAINT emp_sup_no_overlap EXCLUDE USING gist (employee_id WITH =, daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)') WITH &&)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_supervisors');
    }
};
