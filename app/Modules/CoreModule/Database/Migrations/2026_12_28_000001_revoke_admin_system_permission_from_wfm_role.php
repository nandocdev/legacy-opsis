<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Revoca admin.system del rol operativo wfm en instalaciones existentes.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $roleId = DB::table('roles')
            ->where('name', 'wfm')
            ->where('guard_name', 'web')
            ->value('id');

        $permissionId = DB::table('permissions')
            ->where('name', 'admin.system')
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId === null || $permissionId === null) {
            return;
        }

        DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * No se restaura automáticamente una concesión de seguridad revocada.
     */
    public function down(): void
    {
        // Intencionalmente no-op: revertir reabriría el acceso de wfm a admin.system.
    }
};
