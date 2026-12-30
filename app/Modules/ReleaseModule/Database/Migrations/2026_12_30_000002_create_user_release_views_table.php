<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_release_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('release_id')->constrained('release_announcements')->cascadeOnDelete();
            $table->timestampTz('viewed_at');
            $table->timestamps();

            $table->unique(['user_id', 'release_id'], 'user_release_views_user_release_uk');
            $table->index(['user_id', 'viewed_at'], 'user_release_views_user_viewed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_release_views');
    }
};
