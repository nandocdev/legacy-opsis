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
            $table->foreignUlid('form_version_id')
                ->nullable()
                ->after('call_record_id')
                ->constrained('quality_form_versions')
                ->restrictOnDelete();

            $table->string('classification', 50)->nullable()->after('score_final');
        });
    }

    public function down(): void
    {
        Schema::table('quality_evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('form_version_id');
            $table->dropColumn('classification');
        });
    }
};
