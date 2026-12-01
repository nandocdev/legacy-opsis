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
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('asset_number', 100)->nullable();
            $table->foreignId('category_id')->constrained('asset_categories')->onDelete('restrict');
            $table->foreignId('brand_id')->nullable()->constrained('asset_brands')->onDelete('set null');
            $table->string('description', 255);
            $table->string('model', 150)->nullable();
            $table->string('serial_number', 150)->nullable();
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->onDelete('restrict');
            $table->foreignId('location_id')->constrained('asset_locations')->onDelete('restrict');
            $table->string('custodian_type', 20)->nullable();
            $table->foreignId('custodian_employee_id')->nullable()->constrained('employees')->onDelete('set null');
            $table->foreignId('custodian_unit_id')->nullable()->constrained('organizational_units')->onDelete('set null');
            $table->string('status', 30)->default('available');
            $table->string('condition', 30)->default('good');
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_value', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index('category_id');
            $table->index('organizational_unit_id');
            $table->index('location_id');
            $table->index('status');
            $table->index('condition');
            $table->index('custodian_employee_id');
            $table->index('custodian_unit_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX assets_asset_number_unique ON assets (asset_number) WHERE asset_number IS NOT NULL AND deleted_at IS NULL');
            DB::statement('ALTER TABLE assets ADD CONSTRAINT assets_acquisition_value_non_negative CHECK (acquisition_value IS NULL OR acquisition_value >= 0)');
            DB::statement("ALTER TABLE assets ADD CONSTRAINT assets_custodian_consistency CHECK ((custodian_type IS NULL AND custodian_employee_id IS NULL AND custodian_unit_id IS NULL) OR (custodian_type = 'employee' AND custodian_employee_id IS NOT NULL AND custodian_unit_id IS NULL) OR (custodian_type = 'organizational_unit' AND custodian_unit_id IS NOT NULL AND custodian_employee_id IS NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
