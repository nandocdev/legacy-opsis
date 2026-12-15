<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RIP Arts. 110-111: DJ parentesco al ingreso + sobreviniente (4º consang / 2º afin).
     * EmployeeDependent existente es carga familiar, no vínculo laboral: no se reutiliza.
     */
    public function up(): void
    {
        Schema::create('kinship_declarations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('declarant_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('related_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('relationship_type');
            $table->unsignedTinyInteger('degree');
            $table->boolean('is_sobreviniente')->default(false);
            $table->timestamps();

            $table->index(['declarant_employee_id', 'related_employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kinship_declarations');
    }
};
