<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_queue_configurations', function (Blueprint $table) {
            $table->string('sampling_mode', 10)->default('acd')->after('sampling_strategy');
        });
    }

    public function down(): void
    {
        Schema::table('quality_queue_configurations', function (Blueprint $table) {
            $table->dropColumn('sampling_mode');
        });
    }
};
