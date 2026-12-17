<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fact_quality', function (Blueprint $table) {
            $table->ulid('interaction_id')->nullable()->after('source_evaluation_id');
            $table->string('source_type', 30)->nullable()->after('interaction_id');
            $table->string('metadata_source', 10)->nullable()->after('source_type');
            $table->index('interaction_id');
            $table->index('source_type');
        });
    }

    public function down(): void
    {
        Schema::table('fact_quality', function (Blueprint $table) {
            $table->dropIndex(['interaction_id']);
            $table->dropIndex(['source_type']);
            $table->dropColumn(['interaction_id', 'source_type', 'metadata_source']);
        });
    }
};
