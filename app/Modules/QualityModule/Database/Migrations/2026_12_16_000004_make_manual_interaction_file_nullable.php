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
        Schema::table('quality_manual_interactions', function (Blueprint $table) {
            $table->dropForeign(['file_id']);
        });

        DB::statement('ALTER TABLE quality_manual_interactions ALTER COLUMN file_id DROP NOT NULL');

        Schema::table('quality_manual_interactions', function (Blueprint $table) {
            $table->foreign('file_id')->references('id')->on('files')->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::statement('DELETE FROM quality_manual_interactions WHERE file_id IS NULL');

        Schema::table('quality_manual_interactions', function (Blueprint $table) {
            $table->dropForeign(['file_id']);
        });

        DB::statement('ALTER TABLE quality_manual_interactions ALTER COLUMN file_id SET NOT NULL');

        Schema::table('quality_manual_interactions', function (Blueprint $table) {
            $table->foreign('file_id')->references('id')->on('files')->restrictOnDelete();
        });
    }
};
