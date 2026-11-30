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
        Schema::create('asset_transfers', function (Blueprint $table): void {
            $table->id();
            $table->string('transfer_number', 30)->unique();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->string('transfer_type', 20);
            $table->string('status', 20)->default('pending');

            $table->foreignId('origin_unit_id')->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('origin_location_id')->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('origin_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('origin_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->string('origin_status', 30);
            $table->string('origin_condition', 30)->nullable();

            $table->foreignId('destination_unit_id')->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('destination_location_id')->constrained('asset_locations')->onDelete('restrict');
            $table->foreignId('destination_custodian_employee_id')->nullable()->constrained('employees')->onDelete('restrict');
            $table->foreignId('destination_custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');

            $table->boolean('requires_approval')->default(true);
            $table->text('reason');
            $table->text('observations')->nullable();
            $table->string('condition_at_transfer', 30)->nullable();
            $table->jsonb('document_file_ids')->nullable();

            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->timestamp('requested_at')->useCurrent();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_comments')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index('asset_id');
            $table->index('status');
            $table->index('destination_unit_id');
            $table->index('requested_by');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE asset_transfers ADD CONSTRAINT asset_transfers_status_valid CHECK (status IN ('pending','approved','executed','rejected','cancelled'))");
            DB::statement("ALTER TABLE asset_transfers ADD CONSTRAINT asset_transfers_type_valid CHECK (transfer_type IN ('unit_change','custodian_change','location_change'))");
            DB::statement('ALTER TABLE asset_transfers ADD CONSTRAINT asset_transfers_origin_custodian_exclusive CHECK ((origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NOT NULL) OR (origin_custodian_employee_id IS NOT NULL AND origin_custodian_unit_id IS NULL) OR (origin_custodian_employee_id IS NULL AND origin_custodian_unit_id IS NULL))');
            DB::statement('ALTER TABLE asset_transfers ADD CONSTRAINT asset_transfers_destination_custodian_exclusive CHECK ((destination_custodian_employee_id IS NULL AND destination_custodian_unit_id IS NOT NULL) OR (destination_custodian_employee_id IS NOT NULL AND destination_custodian_unit_id IS NULL))');
            DB::statement('ALTER TABLE asset_transfers ADD CONSTRAINT asset_transfers_dates_consistent CHECK ((approved_at IS NULL OR approved_at >= requested_at) AND (rejected_at IS NULL OR rejected_at >= requested_at) AND (executed_at IS NULL OR executed_at >= requested_at) AND (cancelled_at IS NULL OR cancelled_at >= requested_at))');
            DB::statement("CREATE UNIQUE INDEX asset_transfers_open_one ON asset_transfers (asset_id) WHERE status IN ('pending','approved')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_transfers');
    }
};
