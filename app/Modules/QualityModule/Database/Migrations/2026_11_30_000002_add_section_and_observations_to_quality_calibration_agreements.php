<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_calibration_agreements', function (Blueprint $table) {
            $table->foreignUlid('form_section_id')
                ->nullable()
                ->constrained('quality_form_sections')
                ->restrictOnDelete();
            $table->text('observations')->nullable();

            $table->index('form_section_id');
        });
    }

    public function down(): void
    {
        Schema::table('quality_calibration_agreements', function (Blueprint $table) {
            $table->dropIndex(['form_section_id']);
            $table->dropConstrainedForeignId('form_section_id');
            $table->dropColumn('observations');
        });
    }
};
