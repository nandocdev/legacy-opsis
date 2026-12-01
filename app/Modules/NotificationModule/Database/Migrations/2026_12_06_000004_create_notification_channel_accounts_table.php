<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NTF-006: Notification Registry — vinculación OPSIS ↔ canal (diseño: docs/architecture/notification-registry.md §5.4).
// Desvinculación lógica (is_active + unlinked_at); parciales WHERE is_active vía PostgreSQL.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_channel_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('channel', 30);
            $table->string('external_user_id', 160);
            $table->string('external_email', 190)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('linked_at')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('unlinked_at')->nullable();
            $table->timestamps();

            $table->index(['channel', 'external_email'], 'notif_accounts_channel_email_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX notif_accounts_user_channel_uk ON notification_channel_accounts (user_id, channel) WHERE is_active');
            DB::statement('CREATE UNIQUE INDEX notif_accounts_channel_external_uk ON notification_channel_accounts (channel, external_user_id) WHERE is_active');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_channel_accounts');
    }
};
