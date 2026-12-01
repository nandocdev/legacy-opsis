<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NTF-006: Notification Registry — notificación lógica (diseño: docs/architecture/notification-registry.md §5.1).
// Familia notification_log_* para no colisionar con la tabla nativa Laravel `notifications`.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 120);
            $table->string('source_module', 80);
            $table->string('event_type', 120);
            $table->string('event_key', 160);
            $table->string('event_id', 160)->nullable();
            $table->jsonb('context')->default('{}');
            $table->string('severity', 20)->default('info');
            $table->timestampTz('occurred_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->unique(['event_type', 'event_key', 'type'], 'notif_logs_event_key_uk');
            $table->index('type', 'notif_logs_type_idx');
            $table->index(['event_type', 'created_at'], 'notif_logs_event_created_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notification_logs ADD CONSTRAINT notif_logs_severity_ck CHECK (severity IN ('info','warning','critical'))");
            DB::statement("ALTER TABLE notification_logs ADD CONSTRAINT notif_logs_status_ck CHECK (status IN ('pending','processed','cancelled'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
