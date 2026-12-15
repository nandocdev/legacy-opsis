<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RIP Art. 42: 1 día por cada 11 trabajados, 30 días por 11 meses continuos.
     */
    public function up(): void
    {
        Schema::create('vacation_ledgers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('accrued_days', 6, 2)->default(0);
            $table->decimal('consumed_days', 6, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacation_ledgers');
    }
};
