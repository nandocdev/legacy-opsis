<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_forms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignUlid('channel_id')->nullable()->constrained('channels')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('legacy_source', 50)->nullable();
            $table->string('legacy_reference', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('quality_form_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_id')->constrained('quality_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('min_score')->nullable();
            $table->unsignedSmallInteger('partial_credit_percentage')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('source', 30)->default('manual');
            $table->string('source_reference', 100)->nullable();
            $table->timestamps();

            $table->unique(['form_id', 'version']);
            $table->index('status');
        });

        Schema::create('quality_form_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_version_id')->constrained('quality_form_versions')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->unsignedSmallInteger('weight')->nullable();
            $table->timestamps();

            $table->unique(['form_version_id', 'orden']);
        });

        Schema::create('quality_form_criteria', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_section_id')->constrained('quality_form_sections')->cascadeOnDelete();
            $table->foreignUlid('criteria_version_id')->constrained('quality_criteria_versions')->restrictOnDelete();
            $table->unsignedSmallInteger('orden')->default(1);
            $table->unsignedSmallInteger('weight')->nullable();
            $table->boolean('comments_required')->default(false);
            $table->boolean('evidence_required')->default(false);
            $table->boolean('allow_no_aplica')->default(true);
            $table->timestamps();

            $table->unique(['form_section_id', 'criteria_version_id'], 'uq_form_section_criteria');
        });

        Schema::create('quality_form_classifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_version_id')->constrained('quality_form_versions')->cascadeOnDelete();
            $table->string('label', 50);
            $table->unsignedSmallInteger('min_score');
            $table->unsignedSmallInteger('max_score');
            $table->string('color', 20)->nullable();
            $table->timestamps();

            $table->unique(['form_version_id', 'label']);
            $table->index(['form_version_id', 'min_score']);
        });

        Schema::create('quality_form_red_flags', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_version_id')->constrained('quality_form_versions')->cascadeOnDelete();
            $table->foreignUlid('red_flag_criteria_id')->constrained('quality_red_flag_criteria')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['form_version_id', 'red_flag_criteria_id'], 'uq_form_red_flag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_form_red_flags');
        Schema::dropIfExists('quality_form_classifications');
        Schema::dropIfExists('quality_form_criteria');
        Schema::dropIfExists('quality_form_sections');
        Schema::dropIfExists('quality_form_versions');
        Schema::dropIfExists('quality_forms');
    }
};
