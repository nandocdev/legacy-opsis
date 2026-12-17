<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * JATS RIP Arts. 137-153: 5 miembros, 15d designación, vigencia 6+2 meses, quórum 3.
     */
    public function up(): void
    {
        Schema::create('jats_panels', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('case_id')->constrained('disciplinary_cases')->cascadeOnDelete();
            $table->json('member_employee_ids');
            $table->date('designated_at');
            $table->date('expires_at');
            $table->unsignedTinyInteger('approvals')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jats_panels');
    }
};
