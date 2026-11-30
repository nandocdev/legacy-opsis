<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connect_organizational_unit_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')->onDelete('set null');
            $table->string('external_source', 50)->default('cisco_finesse');
            $table->string('external_team_id', 100);
            $table->string('external_team_name', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('sync_status', 50)->default('synced');
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->unique(['external_source', 'external_team_id'], 'connect_ou_map_source_ext_unique');
            $table->index('organizational_unit_id', 'connect_ou_map_unit_idx');
            $table->index('sync_status', 'connect_ou_map_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connect_organizational_unit_mappings');
    }
};
