<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'organizational_unit_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropForeign(['organizational_unit_id']);
                $table->dropColumn('organizational_unit_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'organizational_unit_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->foreignId('organizational_unit_id')
                    ->nullable()
                    ->constrained('organizational_units')
                    ->onDelete('set null');
            });
        }
    }
};
