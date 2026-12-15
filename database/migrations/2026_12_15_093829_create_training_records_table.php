<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RIP Arts. 84-86: constancia ≤1 mes, meta 40h/año, permanencia 2x patrocinado.
     * EmployeeSkill existente mide nivel operativo, no horas anuales: no se reutiliza.
     */
    public function up(): void
    {
        Schema::create('training_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('hours', 5, 2);
            $table->string('activity_type');
            $table->boolean('sponsored')->default(false);
            $table->date('completed_at');
            $table->date('certificate_due_at');
            $table->string('certificate_path')->nullable();
            $table->foreignId('certified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('certified_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_records');
    }
};
