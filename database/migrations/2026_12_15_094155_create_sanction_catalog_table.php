<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuadro de Aplicación de Sanciones RIP Art. 157 (55 faltas, semilla crítica ampliable).
     */
    public function up(): void
    {
        Schema::create('sanction_catalog', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code')->unique();
            $table->string('nature');
            $table->string('first_sanction');
            $table->string('repeat_sanction')->nullable();
            $table->boolean('direct_dismissal')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanction_catalog');
    }
};
