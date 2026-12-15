<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renuncia RIP Arts. 51-52: 15 días hábiles, silencio positivo.
     * Reutiliza is_active de employees en lugar de DeleteEmployeeAction.
     */
    public function up(): void
    {
        Schema::create('resignations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('requested_at');
            $table->date('effective_at');
            $table->string('status')->default('pending');
            $table->timestampTz('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resignations');
    }
};
