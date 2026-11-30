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
        Schema::create('user_organizational_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('organizational_unit_id')->constrained('organizational_units')->onDelete('cascade');
            $table->boolean('include_descendants')->default(false);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('revoked_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index('user_id', 'user_org_scopes_user_idx');
            $table->index('organizational_unit_id', 'user_org_scopes_unit_idx');
            $table->index(['user_id', 'organizational_unit_id'], 'user_org_scopes_user_unit_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_organizational_scopes ADD CONSTRAINT user_org_scopes_valid_dates CHECK (valid_until IS NULL OR valid_until >= valid_from)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_organizational_scopes');
    }
};
