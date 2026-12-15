<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * RIP Art. 55: fondo enfermedad no profesional 1 día/24 trabajados, tope 15/año.
     */
    public function up(): void
    {
        Schema::create('sick_leave_ledgers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('accrued_days', 5, 2)->default(0);
            $table->decimal('consumed_days', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sick_leave_ledgers');
    }
};
