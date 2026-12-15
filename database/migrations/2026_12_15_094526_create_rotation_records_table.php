<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rotación RIP Art. 49: 6m + prórroga 6m (=1a), aviso 5d hábiles.
     * Ejecución delegada a TransferEmployeeAction (no duplica asignación).
     */
    public function up(): void
    {
        Schema::create('rotation_records', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('organizational_unit_id');
            $table->date('start_at');
            $table->date('end_at');
            $table->boolean('extended')->default(false);
            $table->string('status')->default('active');
            $table->timestamps();

            $table->foreign('organizational_unit_id')->references('id')->on('organizational_units');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rotation_records');
    }
};
