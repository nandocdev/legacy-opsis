<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * longestWaitDuration de CUIC viene en milisegundos; guardar solo segundos
     * enteros perdía la fracción (1.5s → 1s).
     */
    public function up(): void
    {
        Schema::table('csq_realtime_stats', function (Blueprint $table) {
            $table->decimal('longest_call_in_queue', 8, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('csq_realtime_stats', function (Blueprint $table) {
            $table->integer('longest_call_in_queue')->default(0)->change();
        });
    }
};
