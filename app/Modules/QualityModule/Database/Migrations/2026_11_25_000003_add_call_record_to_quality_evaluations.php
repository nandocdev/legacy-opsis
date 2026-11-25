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
            $table->foreignId('call_record_id')
                ->nullable()
                ->after('queue_id')
                ->constrained('call_records')
                ->nullOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE quality_evaluations DROP CONSTRAINT IF EXISTS quality_evaluations_clip_id_foreign',
            );
        }

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropColumn('clip_id');
        });
    }

    public function down(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->unsignedBigInteger('clip_id')->nullable()->after('evaluator_id');
        });

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('call_record_id');
        });
    }
};
