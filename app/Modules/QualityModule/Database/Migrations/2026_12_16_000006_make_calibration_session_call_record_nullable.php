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
        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->dropForeign(['call_record_id']);
        });

        DB::statement('ALTER TABLE quality_calibration_sessions ALTER COLUMN call_record_id DROP NOT NULL');

        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->foreign('call_record_id')->references('id')->on('call_records')->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::statement('DELETE FROM quality_calibration_sessions WHERE call_record_id IS NULL');

        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->dropForeign(['call_record_id']);
        });

        DB::statement('ALTER TABLE quality_calibration_sessions ALTER COLUMN call_record_id SET NOT NULL');

        Schema::table('quality_calibration_sessions', function (Blueprint $table) {
            $table->foreign('call_record_id')->references('id')->on('call_records')->restrictOnDelete();
        });
    }
};
