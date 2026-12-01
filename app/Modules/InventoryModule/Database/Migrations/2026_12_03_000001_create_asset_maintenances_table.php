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
        Schema::create('asset_maintenances', function (Blueprint $table): void {
            $table->id();
            $table->string('maintenance_number', 30)->unique();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->string('maintenance_type', 20);
            $table->string('status', 20)->default('requested');
            $table->string('priority', 20)->default('medium');

            $table->foreignId('origin_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('origin_location_id')->nullable()->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('origin_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('origin_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->string('origin_status', 30)->nullable();
            $table->string('origin_condition', 30)->nullable();

            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('scheduled_at')->nullable();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('started_at')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('cancellation_reason')->nullable();

            $table->foreignId('technician_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('provider_name', 255)->nullable();
            $table->text('problem_description');
            $table->text('diagnosis')->nullable();
            $table->boolean('is_repairable')->nullable();
            $table->boolean('requires_parts')->nullable();
            $table->text('recommendations')->nullable();
            $table->text('work_performed')->nullable();
            $table->text('spare_parts_used')->nullable();
            $table->string('condition_at_receipt', 30)->nullable();
            $table->string('condition_at_completion', 30)->nullable();
            $table->string('condition_at_close', 30)->nullable();
            $table->string('result', 30)->nullable();
            $table->string('result_status', 30)->nullable();
            $table->decimal('estimated_cost', 14, 2)->nullable();
            $table->decimal('labor_cost', 14, 2)->nullable();
            $table->decimal('materials_cost', 14, 2)->nullable();
            $table->decimal('external_cost', 14, 2)->nullable();
            $table->decimal('actual_cost', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->text('observations')->nullable();
            $table->jsonb('document_file_ids')->nullable();

            $table->timestamps();

            $table->index('asset_id');
            $table->index('status');
            $table->index('maintenance_type');
            $table->index('priority');
            $table->index('requested_by');
            $table->index('scheduled_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_status_valid CHECK (status IN ('requested','scheduled','received','in_progress','completed','closed','cancelled'))");
            DB::statement("ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_type_valid CHECK (maintenance_type IN ('preventive','corrective'))");
            DB::statement("ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_priority_valid CHECK (priority IN ('low','medium','high','urgent'))");
            DB::statement("ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_result_valid CHECK (result IS NULL OR result IN ('repaired_operational','repaired_restricted','irreparable','requires_followup'))");
            DB::statement("ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_result_status_valid CHECK (result_status IS NULL OR result_status IN ('available','assigned','damaged','retired'))");
            DB::statement('ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_origin_custodian_exclusive CHECK ((origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NULL) OR (origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NOT NULL) OR (origin_custodian_employee_id IS NOT NULL AND origin_custodian_unit_id IS NULL))');
            DB::statement('ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_costs_non_negative CHECK ((estimated_cost IS NULL OR estimated_cost >= 0) AND (labor_cost IS NULL OR labor_cost >= 0) AND (materials_cost IS NULL OR materials_cost >= 0) AND (external_cost IS NULL OR external_cost >= 0) AND (actual_cost IS NULL OR actual_cost >= 0))');
            DB::statement('ALTER TABLE asset_maintenances ADD CONSTRAINT asset_maintenances_dates_consistent CHECK ((scheduled_at IS NULL OR scheduled_at >= requested_at) AND (received_at IS NULL OR received_at >= requested_at) AND (started_at IS NULL OR received_at IS NULL OR started_at >= received_at) AND (completed_at IS NULL OR started_at IS NULL OR completed_at >= started_at) AND (closed_at IS NULL OR completed_at IS NULL OR closed_at >= completed_at) AND (cancelled_at IS NULL OR cancelled_at >= requested_at))');
            DB::statement("CREATE UNIQUE INDEX asset_maintenances_one_active ON asset_maintenances (asset_id) WHERE status NOT IN ('closed','cancelled')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenances');
    }
};
