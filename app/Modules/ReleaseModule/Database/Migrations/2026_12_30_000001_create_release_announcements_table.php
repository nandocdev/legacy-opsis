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
        Schema::create('release_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('version', 40);
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->jsonb('changes')->default('[]');
            $table->string('commit_sha', 64)->unique('release_announcements_commit_sha_uk');
            $table->string('previous_sha', 64)->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at'], 'release_announcements_status_pub_idx');
            $table->index('version', 'release_announcements_version_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE release_announcements ADD CONSTRAINT release_announcements_status_ck CHECK (status IN ('draft','published','archived'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('release_announcements');
    }
};
