<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * RIP Arts. 11-12: estado de justificación + compensación + bloqueo 4ª tardanza.
     */
    public function up(): void
    {
        Schema::table('attendance_incidents', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('admin_comment');
            $table->foreignId('justified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestampTz('justified_at')->nullable()->after('justified_by');
            $table->boolean('requires_compensation')->default(false)->after('justified_at');
            $table->timestampTz('compensated_at')->nullable()->after('requires_compensation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('justified_by');
            $table->dropColumn(['status', 'justified_at', 'requires_compensation', 'compensated_at']);
        });
    }
};
