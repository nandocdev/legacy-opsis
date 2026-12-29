<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_swap_requests', function (Blueprint $table): void {
            $table->timestampTz('processed_at')->nullable();
            $table->foreignId('processed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shift_swap_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('processed_by_user_id');
            $table->dropColumn('processed_at');
        });
    }
};
