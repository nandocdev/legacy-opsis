<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->unsignedSmallInteger('score_base')->nullable()->after('score');
            $table->unsignedSmallInteger('score_final')->nullable()->after('score_base');
            $table->unsignedSmallInteger('max_score_applicable')->nullable()->after('score_final');
        });

        Schema::table('quality_evaluation_scores', function (Blueprint $table) {
            $table->string('respuesta', 20)->default('no_cumple')->after('criteria_version_id');
            $table->unsignedSmallInteger('peso')->default(0)->after('respuesta');
            $table->boolean('es_aplicable')->default(true)->after('peso');
        });

        Schema::table('quality_evaluation_red_flags', function (Blueprint $table) {
            $table->string('impact_type', 20)->default('penalty')->after('red_flag_criteria_id');
            $table->unsignedSmallInteger('impact_value')->default(0)->after('impact_type');
            $table->unsignedSmallInteger('penalty_applied')->default(0)->after('impact_value');
        });

        Schema::table('quality_red_flag_criteria', function (Blueprint $table) {
            $table->string('impact_type', 20)->default('penalty')->after('perdida');
            $table->unsignedSmallInteger('impact_value')->nullable()->after('impact_type');
        });
    }

    public function down(): void
    {
        Schema::table('quality_red_flag_criteria', function (Blueprint $table) {
            $table->dropColumn(['impact_type', 'impact_value']);
        });

        Schema::table('quality_evaluation_red_flags', function (Blueprint $table) {
            $table->dropColumn(['impact_type', 'impact_value', 'penalty_applied']);
        });

        Schema::table('quality_evaluation_scores', function (Blueprint $table) {
            $table->dropColumn(['respuesta', 'peso', 'es_aplicable']);
        });

        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropColumn(['score_base', 'score_final', 'max_score_applicable']);
        });
    }
};
