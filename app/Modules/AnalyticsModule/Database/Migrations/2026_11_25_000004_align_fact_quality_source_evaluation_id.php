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
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE fact_quality ALTER COLUMN source_evaluation_id TYPE char(26) USING source_evaluation_id::text',
            );
        } else {
            Schema::table('fact_quality', function (Blueprint $table) {
                $table->ulid('source_evaluation_id')->change();
            });
        }

        Schema::table('fact_quality', function (Blueprint $table) {
            $table->unique('source_evaluation_id');
        });
    }

    public function down(): void
    {
        Schema::table('fact_quality', function (Blueprint $table) {
            $table->dropUnique(['source_evaluation_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE fact_quality ALTER COLUMN source_evaluation_id TYPE bigint USING NULL',
            );
        } else {
            Schema::table('fact_quality', function (Blueprint $table) {
                $table->unsignedBigInteger('source_evaluation_id')->change();
            });
        }
    }
};
