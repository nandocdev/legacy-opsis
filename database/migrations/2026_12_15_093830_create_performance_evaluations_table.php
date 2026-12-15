<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RIP Arts. 72-74, 136.25: ordinaria/especial/extraordinaria, 2 insatisfactorias = destitución.
     * Quality Evaluation mide llamadas, no desempeño anual: dominio separado.
     */
    public function up(): void
    {
        Schema::create('performance_evaluations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('result');
            $table->foreignId('evaluator_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_evaluations');
    }
};
