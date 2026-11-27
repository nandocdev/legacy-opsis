<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_calibration_discrepancies', function (Blueprint $table) {
            $table->string('resolution_type', 30)->nullable();
            $table->text('resolution')->nullable();
            $table->text('resolution_justification')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('discussion_started_at')->nullable();

            $table->index('resolution_type');
            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('quality_calibration_discrepancies', function (Blueprint $table) {
            $table->dropIndex(['resolution_type']);
            $table->dropIndex(['resolved_at']);
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn([
                'resolution_type',
                'resolution',
                'resolution_justification',
                'resolved_at',
                'discussion_started_at',
            ]);
        });
    }
};
