<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->string('movement_type', 40);
            $table->timestamp('occurred_at')->useCurrent();
            $table->foreignId('performed_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('source_unit_id')->nullable()->constrained('organizational_units')->onDelete('set null');
            $table->foreignId('destination_unit_id')->nullable()->constrained('organizational_units')->onDelete('set null');
            $table->foreignId('source_location_id')->nullable()->constrained('asset_locations')->onDelete('set null');
            $table->foreignId('destination_location_id')->nullable()->constrained('asset_locations')->onDelete('set null');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->string('previous_condition', 30)->nullable();
            $table->string('new_condition', 30)->nullable();
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('asset_id');
            $table->index('movement_type');
            $table->index('occurred_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE asset_movements ADD CONSTRAINT asset_movements_no_update CHECK (created_at <= NOW() + INTERVAL \'1 minute\')');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
