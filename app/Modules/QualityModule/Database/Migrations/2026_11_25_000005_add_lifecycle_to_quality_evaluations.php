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
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('evaluator_id')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('due_at')->nullable()->after('assigned_to');
            $table->string('review_status', 20)->default('none')->after('status');
            $table->string('feedback_status', 20)->default('none')->after('review_status');
            $table->string('calibration_status', 20)->default('none')->after('feedback_status');
            $table->timestamp('reopened_at')->nullable()->after('calibration_status');
            $table->foreignId('reopened_by')->nullable()->after('reopened_at')
                ->constrained('users')->nullOnDelete();
        });

        // Migración de estados históricos al ciclo de vida único.
        DB::table('quality_evaluations')->where('status', 'activa')->update(['status' => 'completed']);
        DB::table('quality_evaluations')->where('status', 'eliminada')->update(['status' => 'voided']);
        DB::table('quality_evaluations')->where('status', 'con_feedback')->update([
            'status' => 'completed',
            'feedback_status' => 'delivered',
        ]);
        DB::table('quality_evaluations')->where('status', 'pendiente_calibracion')->update([
            'status' => 'completed',
            'calibration_status' => 'pending',
        ]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE quality_evaluations ALTER COLUMN status SET DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reopened_by');
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['due_at', 'review_status', 'feedback_status', 'calibration_status', 'reopened_at']);
        });
    }
};
