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
        Schema::create('asset_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->foreignId('custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('location_id')->constrained('asset_locations')->onDelete('restrict');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('ended_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('condition_at_assignment', 30)->nullable();
            $table->string('condition_at_return', 30)->nullable();
            $table->text('end_reason')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index('asset_id');
            $table->index('custodian_employee_id');
            $table->index('custodian_unit_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX asset_assignments_one_active ON asset_assignments (asset_id) WHERE ended_at IS NULL');
            DB::statement('ALTER TABLE asset_assignments ADD CONSTRAINT asset_assignments_custodian_exclusive CHECK ((custodian_employee_id IS NULL AND custodian_unit_id IS NOT NULL) OR (custodian_employee_id IS NOT NULL AND custodian_unit_id IS NULL))');
            DB::statement('ALTER TABLE asset_assignments ADD CONSTRAINT asset_assignments_dates_consistent CHECK (ended_at IS NULL OR ended_at >= assigned_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};
