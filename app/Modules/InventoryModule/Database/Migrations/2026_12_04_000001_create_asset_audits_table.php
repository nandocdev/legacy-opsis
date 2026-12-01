<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_audits', function (Blueprint $table): void {
            $table->id();
            $table->string('audit_number', 30)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('scope_type', 20);
            $table->foreignId('scope_unit_id')->nullable()->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('scope_location_id')->nullable()->constrained('asset_locations')->onDelete('restrict');
            $table->jsonb('scope_asset_ids')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('responsible_user_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('started_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('approval_comments')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('scope_type');
            $table->index('scope_unit_id');
            $table->index('scope_location_id');
            $table->index('responsible_user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE asset_audits ADD CONSTRAINT asset_audits_status_valid CHECK (status IN ('draft','planned','in_progress','under_review','approved','closed','cancelled'))");
            DB::statement("ALTER TABLE asset_audits ADD CONSTRAINT asset_audits_scope_valid CHECK (scope_type IN ('all','unit','location','selection'))");
            DB::statement('ALTER TABLE asset_audits ADD CONSTRAINT asset_audits_scope_consistent CHECK ((scope_type = \'all\' AND scope_unit_id IS NULL AND scope_location_id IS NULL AND scope_asset_ids IS NULL) OR (scope_type = \'unit\' AND scope_unit_id IS NOT NULL AND scope_location_id IS NULL AND scope_asset_ids IS NULL) OR (scope_type = \'location\' AND scope_location_id IS NOT NULL AND scope_unit_id IS NULL AND scope_asset_ids IS NULL) OR (scope_type = \'selection\' AND scope_asset_ids IS NOT NULL AND scope_unit_id IS NULL AND scope_location_id IS NULL))');
            DB::statement('ALTER TABLE asset_audits ADD CONSTRAINT asset_audits_dates_consistent CHECK ((scheduled_at IS NULL OR scheduled_at >= created_at) AND (started_at IS NULL OR started_at >= created_at) AND (completed_at IS NULL OR started_at IS NULL OR completed_at >= started_at) AND (approved_at IS NULL OR completed_at IS NULL OR approved_at >= completed_at) AND (closed_at IS NULL OR approved_at IS NULL OR closed_at >= approved_at) AND (cancelled_at IS NULL OR cancelled_at >= created_at))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_audits');
    }
};
