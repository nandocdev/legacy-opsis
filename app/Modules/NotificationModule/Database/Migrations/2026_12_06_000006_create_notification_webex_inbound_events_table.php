<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// NTF-019: Registro de eventos entrantes de Webex. El UNIQUE por message_id garantiza
// que un reintento de Webex jamás procese dos veces el mismo mensaje.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_webex_inbound_events', function (Blueprint $table) {
            $table->id();
            $table->string('webex_message_id', 160)->unique('notif_inbound_message_uk');
            $table->string('person_id', 160)->nullable();
            $table->string('person_email', 190)->nullable();
            $table->string('room_id', 160)->nullable();
            $table->string('room_type', 30)->nullable();
            $table->boolean('code_matched')->default(false);
            $table->timestampTz('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['person_id', 'created_at'], 'notif_inbound_person_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_webex_inbound_events');
    }
};
