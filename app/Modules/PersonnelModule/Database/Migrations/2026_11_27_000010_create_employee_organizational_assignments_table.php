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
        Schema::create('employee_organizational_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->onDelete('restrict');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index('employee_id', 'emp_org_assign_employee_idx');
            $table->index('organizational_unit_id', 'emp_org_assign_unit_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE employee_organizational_assignments ADD CONSTRAINT emp_org_assign_valid_dates CHECK (valid_until IS NULL OR valid_until >= valid_from)');
            DB::statement('CREATE UNIQUE INDEX emp_org_assign_one_current ON employee_organizational_assignments (employee_id) WHERE valid_until IS NULL');
            DB::statement("ALTER TABLE employee_organizational_assignments ADD CONSTRAINT emp_org_assign_no_overlap EXCLUDE USING gist (employee_id WITH =, daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)') WITH &&)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_organizational_assignments');
    }
};
