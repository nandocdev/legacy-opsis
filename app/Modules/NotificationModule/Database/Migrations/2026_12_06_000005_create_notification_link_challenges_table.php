<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NTF-019: Desafíos de vinculación. Solo se persiste el hash (SHA-256) del código.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_link_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('channel', 30)->default('webex');
            $table->string('code_hash', 64);
            $table->timestampTz('expires_at');
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('max_attempts')->default(5);
            $table->timestampTz('consumed_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'channel'], 'notif_challenges_user_channel_idx');
            $table->index(['expires_at'], 'notif_challenges_expires_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE notification_link_challenges ADD CONSTRAINT notif_challenges_attempts_ck CHECK (attempts >= 0)');
            DB::statement('ALTER TABLE notification_link_challenges ADD CONSTRAINT notif_challenges_max_attempts_ck CHECK (max_attempts > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_link_challenges');
    }
};
