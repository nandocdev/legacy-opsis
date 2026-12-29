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
        DB::statement('ALTER TABLE attendance_incidents DROP CONSTRAINT IF EXISTS attendance_incidents_employee_id_incident_date_unique');

        Schema::table('attendance_incidents', function (Blueprint $table): void {
            $table->unique(['employee_id', 'incident_type_id', 'incident_date'], 'attendance_incidents_employee_type_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_incidents', function (Blueprint $table): void {
            $table->dropUnique('attendance_incidents_employee_type_date_unique');
        });

        Schema::table('attendance_incidents', function (Blueprint $table): void {
            $table->unique(['employee_id', 'incident_date'], 'attendance_incidents_employee_id_incident_date_unique');
        });
    }
};
