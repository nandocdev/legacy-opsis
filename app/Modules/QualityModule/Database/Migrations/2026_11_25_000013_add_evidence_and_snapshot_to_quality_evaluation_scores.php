<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_evaluation_scores', function (Blueprint $table) {
            $table->string('criterio_text')->nullable()->after('criteria_version_id');
            $table->text('comentario')->nullable()->after('puntaje_obtenido');
            $table->text('evidencia')->nullable()->after('comentario');
        });
    }

    public function down(): void
    {
        Schema::table('quality_evaluation_scores', function (Blueprint $table) {
            $table->dropColumn(['criterio_text', 'comentario', 'evidencia']);
        });
    }
};
