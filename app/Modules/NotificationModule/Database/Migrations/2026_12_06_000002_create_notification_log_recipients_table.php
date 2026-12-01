<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NTF-006: Notification Registry — destinatarios (diseño: docs/architecture/notification-registry.md §5.2).
// FK a users con RESTRICT: la eliminación de usuarios no destruye historial.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_log_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_log_id')->constrained('notification_logs')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('status', 20)->default('pending');
            $table->timestampTz('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['notification_log_id', 'user_id'], 'notif_recipients_log_user_uk');
            $table->index(['user_id', 'created_at'], 'notif_recipients_user_created_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notification_log_recipients ADD CONSTRAINT notif_recipients_status_ck CHECK (status IN ('pending','processed','cancelled'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_log_recipients');
    }
};
