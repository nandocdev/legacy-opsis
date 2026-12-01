<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NTF-006: Notification Registry — entregas por canal (diseño: docs/architecture/notification-registry.md §5.3).
// Una fila por (destinatario, canal); los reintentos actualizan la misma fila (DEC-003).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_log_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_log_recipient_id')->constrained('notification_log_recipients')->onDelete('cascade');
            $table->string('channel', 30);
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('next_retry_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->string('external_message_id', 160)->nullable();
            $table->text('last_error')->nullable();
            $table->jsonb('response')->nullable();
            $table->timestamps();

            $table->unique(['notification_log_recipient_id', 'channel'], 'notif_deliveries_recipient_channel_uk');
            $table->index(['status', 'next_retry_at'], 'notif_deliveries_pending_idx');
            $table->index(['status', 'updated_at'], 'notif_deliveries_status_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE notification_log_deliveries ADD CONSTRAINT notif_deliveries_status_ck CHECK (status IN ('pending','sending','delivered','failed','skipped','cancelled'))");
            DB::statement('ALTER TABLE notification_log_deliveries ADD CONSTRAINT notif_deliveries_attempts_ck CHECK (attempts >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_log_deliveries');
    }
};
