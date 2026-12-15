<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aptitud laboral RIP Arts. 22.37-38, 28.10: preocupacional, aptitud ≤6m, anual.
     * EmployeeDisease/Disability registran patologías, no certificación de aptitud.
     */
    public function up(): void
    {
        Schema::create('medical_fitness', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->date('evaluated_at');
            $table->boolean('fit');
            $table->date('next_due_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_fitness');
    }
};
