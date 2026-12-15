<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Expediente disciplinario RIP Arts. 119-130.
     * Verbal no va al expediente (Art. 120): se registra con in_record=false.
     */
    public function up(): void
    {
        Schema::create('disciplinary_cases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('sanction_id')->constrained('sanction_catalog');
            $table->date('known_at');
            $table->date('firm_at')->nullable();
            $table->string('sanction_applied');
            $table->text('discharge_text')->nullable();
            $table->timestampTz('discharge_at')->nullable();
            $table->string('status')->default('open');
            $table->boolean('in_record')->default(true);
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_cases');
    }
};
