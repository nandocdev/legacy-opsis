<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nombramientos RIP Arts. 35-41: permanente/eventual/interino/definido ≤1a/libre.
     * EmploymentStatus es catálogo genérico: no se reutiliza para tipificación legal.
     */
    public function up(): void
    {
        Schema::create('employee_appointments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->date('start_at');
            $table->date('end_at')->nullable();
            $table->boolean('has_stability')->default(false);
            $table->timestamps();

            $table->index(['employee_id', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_appointments');
    }
};
