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
        Schema::create('asset_audit_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_id')->constrained('asset_audits')->onDelete('cascade');
            $table->foreignId('asset_id')->nullable()->constrained('assets')->onDelete('restrict');
            $table->string('finding_type', 30)->nullable();

            $table->string('expected_code', 30)->nullable();
            $table->string('expected_asset_number', 100)->nullable();
            $table->string('expected_serial_number', 150)->nullable();
            $table->string('expected_description', 255)->nullable();
            $table->foreignId('expected_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('expected_location_id')->nullable()->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('expected_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('expected_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->string('expected_status', 30)->nullable();
            $table->string('expected_condition', 30)->nullable();

            $table->string('observed_code', 30)->nullable();
            $table->string('observed_serial_number', 150)->nullable();
            $table->string('observed_description', 255)->nullable();
            $table->foreignId('observed_location_id')->nullable()->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('observed_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('observed_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->string('observed_condition', 30)->nullable();

            $table->string('result', 30)->default('pending');
            $table->text('observations')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('corrected_at')->nullable();
            $table->text('correction_reason')->nullable();
            $table->jsonb('document_file_ids')->nullable();

            $table->string('resolution_status', 20)->default('open');
            $table->text('corrective_action')->nullable();
            $table->string('corrective_reference_type', 30)->nullable();
            $table->unsignedBigInteger('corrective_reference_id')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();

            $table->timestamps();

            $table->index('audit_id');
            $table->index('asset_id');
            $table->index('result');
            $table->index('resolution_status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE asset_audit_items ADD CONSTRAINT asset_audit_items_result_valid CHECK (result IN ('pending','verified','not_found','location_mismatch','custodian_mismatch','condition_mismatch','identification_mismatch','multiple_mismatches','requires_review','unregistered'))");
            DB::statement("ALTER TABLE asset_audit_items ADD CONSTRAINT asset_audit_items_resolution_valid CHECK (resolution_status IN ('open','resolved','dismissed'))");
            DB::statement("ALTER TABLE asset_audit_items ADD CONSTRAINT asset_audit_items_finding_valid CHECK (finding_type IS NULL OR finding_type IN ('out_of_scope_identified','unidentified','unknown_identification','possible_duplicate'))");
            DB::statement('ALTER TABLE asset_audit_items ADD CONSTRAINT asset_audit_items_expected_or_finding CHECK ((asset_id IS NOT NULL AND finding_type IS NULL) OR (asset_id IS NULL AND finding_type IS NOT NULL))');
            DB::statement('ALTER TABLE asset_audit_items ADD CONSTRAINT asset_audit_items_observed_custodian_exclusive CHECK ((observed_custodian_employee_id IS NULL AND observed_custodian_unit_id IS NULL) OR (observed_custodian_employee_id IS NULL AND observed_custodian_unit_id IS NOT NULL) OR (observed_custodian_employee_id IS NOT NULL AND observed_custodian_unit_id IS NULL))');
            DB::statement('CREATE UNIQUE INDEX asset_audit_items_one_per_asset ON asset_audit_items (audit_id, asset_id) WHERE asset_id IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX asset_audit_items_one_per_code ON asset_audit_items (audit_id, observed_code) WHERE observed_code IS NOT NULL');
            DB::statement('CREATE UNIQUE INDEX asset_audit_items_one_per_serial ON asset_audit_items (audit_id, observed_serial_number) WHERE observed_serial_number IS NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_audit_items');
    }
};
