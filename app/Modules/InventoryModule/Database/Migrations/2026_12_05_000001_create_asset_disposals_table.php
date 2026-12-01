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
        Schema::create('asset_disposals', function (Blueprint $table): void {
            $table->id();
            $table->string('disposal_number', 30)->unique();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->string('status', 20)->default('draft');
            $table->string('reason', 30);
            $table->string('method', 30);
            $table->text('justification');

            $table->string('origin_code', 30)->nullable();
            $table->string('origin_asset_number', 100)->nullable();
            $table->string('origin_serial_number', 150)->nullable();
            $table->text('origin_description')->nullable();
            $table->foreignId('origin_category_id')->nullable()->constrained('asset_categories')->onDelete('restrict');
            $table->foreignId('origin_brand_id')->nullable()->constrained('asset_brands')->onDelete('restrict');
            $table->string('origin_status', 30)->nullable();
            $table->string('origin_condition', 30)->nullable();
            $table->foreignId('origin_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('origin_location_id')->nullable()->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('origin_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('origin_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');

            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->timestamp('requested_at')->useCurrent();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('review_started_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('review_started_at')->nullable();
            $table->foreignId('assessment_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('assessment_at')->nullable();
            $table->text('assessment_notes')->nullable();
            $table->string('assessment_recommendation', 20)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_comments')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('effective_at')->nullable();

            $table->foreignId('source_maintenance_id')->nullable()->constrained('asset_maintenances')->onDelete('restrict');
            $table->foreignId('source_finding_id')->nullable()->constrained('asset_audit_items')->onDelete('restrict');

            $table->jsonb('document_file_ids')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index('asset_id');
            $table->index('status');
            $table->index('reason');
            $table->index('method');
            $table->index('requested_by');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_status_valid CHECK (status IN ('draft','pending_review','under_review','approved','rejected','executed','cancelled'))");
            DB::statement("ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_reason_valid CHECK (reason IN ('irreparable','obsolete','surplus','lost','stolen','destroyed','damaged','other'))");
            DB::statement("ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_method_valid CHECK (method IN ('recycling','donation','sale','destruction','return_to_supplier','scrapping','not_applicable'))");
            DB::statement("ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_recommendation_valid CHECK (assessment_recommendation IS NULL OR assessment_recommendation IN ('proceed','reject'))");
            DB::statement("ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_method_reason_matrix CHECK ((reason IN ('lost','stolen') AND method = 'not_applicable') OR (reason = 'destroyed' AND method IN ('not_applicable','destruction','scrapping','recycling')) OR (reason IN ('irreparable','obsolete','surplus','damaged','other')))");
            DB::statement('ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_origin_custodian_exclusive CHECK ((origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NULL) OR (origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NOT NULL) OR (origin_custodian_employee_id IS NOT NULL AND origin_custodian_unit_id IS NULL))');
            DB::statement('ALTER TABLE asset_disposals ADD CONSTRAINT asset_disposals_dates_consistent CHECK ((submitted_at IS NULL OR submitted_at >= requested_at) AND (review_started_at IS NULL OR submitted_at IS NULL OR review_started_at >= submitted_at) AND (assessment_at IS NULL OR review_started_at IS NULL OR assessment_at >= review_started_at) AND (approved_at IS NULL OR assessment_at IS NULL OR approved_at >= assessment_at) AND (rejected_at IS NULL OR review_started_at IS NULL OR rejected_at >= review_started_at) AND (executed_at IS NULL OR approved_at IS NULL OR executed_at >= approved_at) AND (effective_at IS NULL OR executed_at IS NULL OR effective_at >= executed_at) AND (cancelled_at IS NULL OR cancelled_at >= requested_at))');
            DB::statement("CREATE UNIQUE INDEX asset_disposals_one_active ON asset_disposals (asset_id) WHERE status NOT IN ('executed','rejected','cancelled')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_disposals');
    }
};
