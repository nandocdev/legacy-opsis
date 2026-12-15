<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RIP Art. 100: bolsa compensatoria con vencimiento año fiscal (Q4 → Q1 siguiente).
     */
    public function up(): void
    {
        Schema::create('compensatory_balances', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('minutes_earned');
            $table->unsignedInteger('minutes_consumed')->default(0);
            $table->date('earned_at');
            $table->date('expires_at');
            $table->timestamps();

            $table->index(['employee_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compensatory_balances');
    }
};
