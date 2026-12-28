<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder institucional para la gestión de Roles y Permisos.
 * Centraliza la definición de capacidades por módulo.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        config()->set('permission.cache.store', 'array');
        app()->forgetInstance(PermissionRegistrar::class);

        // Limpiar caché de permisos antes de iniciar
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. DEFINICIÓN DE TODOS LOS PERMISOS
        $permissions = [
            // Core Module
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'roles.view',
            'roles.create',
            'roles.edit',
            'organizational_scopes.viewAny',
            'organizational_scopes.manage',
            'admin.system',

            // Organization Module
            'directorates.viewAny',
            'directorates.create',
            'directorates.update',
            'directorates.delete',
            'departments.viewAny',
            'departments.create',
            'departments.update',
            'departments.delete',
            'teams.viewAny',
            'teams.create',
            'teams.update',
            'teams.delete',
            'teams.members.viewAny',
            'teams.members.manage',
            'positions.viewAny',
            'positions.create',
            'positions.update',
            'positions.delete',

            // Employees Module
            'employees.view',
            'employees.view.others',
            'employees.view.all',
            'employees.create',
            'employees.edit',
            'employees.edit.others',
            'employees.edit.all',
            'employees.delete',
            'employees.delete.others',
            'employees.delete.all',
            'employees.force_delete',
            'employees.force_delete.others',
            'employees.force_delete.all',
            'employees.manageTeamAssignments',
            'employees.export',
            'employees.import',
            'employees.salary.view',
            'employees.salary.view.all',
            'employees.salary.edit',
            'employees.salary.edit.all',

            // Communications Module - Contenido
            'news.viewAny',
            'news.view',
            'news.create',
            'news.edit',
            'news.delete',
            'shoutouts.manage',
            'react_to_shoutouts',
            'comment_on_news',
            'polls.manage',
            'news.moderate',

            // Communications Module - Gestión
            'communications.manage',
            'communications.moderate',
            'communications.approve',
            'communications.reject',
            'communications.archive',
            'communications.view_pending',

            // Communications Module - Comentarios
            'comments.view',
            'comments.create',
            'comments.edit',
            'comments.delete',
            'comments.restore',
            'comments.force_delete',

            // Contact Center
            'call_records.viewAny',
            'call_records.create',
            'call_records.update',
            'call_queues.manage',
            'channels.manage',
            'case_subtypes.viewAny',
            'case_subtypes.manage',

            // Communications Module - Reacciones
            'reactions.view',
            'reactions.create',
            'reactions.edit',
            'reactions.delete',
            'reactions.restore',
            'reactions.force_delete',

            // Communications Module - Menciones
            'mentions.view',
            'mentions.create',
            'mentions.edit',
            'mentions.delete',
            'mentions.restore',
            'mentions.force_delete',

            // Communications Module - Notificaciones
            'notifications.view',
            'notifications.create',
            'notifications.edit',
            'notifications.delete',
            'notifications.restore',
            'notifications.force_delete',
            'notifications.send',
            'leave_requests.notify',
            'shift_swaps.notify',

            // Schedule Module (Refactorizado y Granular)
            'schedules.view_own',
            'schedules.view_team',
            'schedules.view_all',
            'schedules.manage',
            'schedules.swap_request',
            'schedules.leave_request',
            'schedules.justification_upload',
            'schedules.approve_requests',
            'operations.view',
            'operations.manage',
            'requests.view',
            'requests.create',
            'requests.manage',
            'analytics.view',
            'analytics.export',

            // Audit Module
            'audit.view',
            'audit.export',

            // Report Module
            'reports.view',
            'reports.scorecard',
            'reports.attendance',
            'reports.attendance.view',
            'reports.compliance',
            'reports.staffing',
            'reports.requests',
            'reports.reports',
            'reports.export',
            'reports.activities.view',
            'reports.volume.view',
            'reports.performance.view',
            'reports.performance.agent.view',
            'reports.performance.team.view',
            'reports.performance.ranking.view',

            // Helpdesk Module
            'helpdesk.view',
            'helpdesk.manage',

            // Filesystem Module
            'filesystem.public.manage',

            // Documentation Module
            'articles.viewAny',
            'articles.view',
            'articles.manage',

            // Knowledge Base Module
            'knowledge.viewAny',
            'knowledge.manage',

            // Directory Module
            'directory.manage',

            // Navigation Menu Permissions
            'menu.admin',
            'menu.organization',
            'menu.employees',
            'menu.operations',
            'menu.planning',
            'menu.team',
            'menu.reports',
            'menu.wfm_config',
            'menu.contact_center',
            'menu.communications',

            // Granular WFM / Operation Permissions
            'wfm.realtime.view',
            'wfm.availability.view',
            'wfm.intraday.manage',
            'wfm.intraday.periods.manage',
            'wfm.intraday.assign',
            'wfm.swaps.manage',
            'wfm.leaves.manage',
            'wfm.planning.manage',
            'wfm.exceptions.manage',
            'wfm.catalogs.shifts',
            'wfm.catalogs.activities',
            'wfm.catalogs.absences',
            'wfm.catalogs.agent_states',
            'wfm.catalogs.scheduled_defs',
            'wfm.settings.manage',

            // Inventory Module
            'inventory.viewAny',
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
            'inventory.assign',
            'inventory.return',
            'inventory.transfer',
            'inventory.transferApprove',
            'inventory.transferReject',
            'inventory.transferExecute',
            'inventory.transferCancel',
            'inventory.maintenance',
            'inventory.maintenanceSchedule',
            'inventory.maintenanceReceive',
            'inventory.maintenanceStart',
            'inventory.maintenanceDiagnose',
            'inventory.maintenanceComplete',
            'inventory.maintenanceClose',
            'inventory.maintenanceCancel',
            'inventory.audit.viewAny',
            'inventory.audit.view',
            'inventory.audit.create',
            'inventory.audit.update',
            'inventory.audit.plan',
            'inventory.audit.start',
            'inventory.audit.verify',
            'inventory.audit.finding',
            'inventory.audit.complete',
            'inventory.audit.review',
            'inventory.audit.approve',
            'inventory.audit.reject',
            'inventory.audit.close',
            'inventory.audit.cancel',
            'inventory.audit.resolve',
            'inventory.disposal.viewAny',
            'inventory.disposal.view',
            'inventory.disposal.create',
            'inventory.disposal.update',
            'inventory.disposal.submit',
            'inventory.disposal.review',
            'inventory.disposal.assess',
            'inventory.disposal.approve',
            'inventory.disposal.reject',
            'inventory.disposal.execute',
            'inventory.disposal.cancel',

            // Quality Module
            'quality.evaluations.view',
            'quality.evaluations.create',
            'quality.evaluations.delete',
            'quality.evaluations.assign',
            'quality.evaluations.evaluate',
            'quality.evaluations.reopen',
            'quality.evaluations.review',
            'quality.feedback.create',
            'quality.calibrations.create',
            'quality.calibrations.view',
            'quality.calibrations.manage',
            'quality.calibrations.compare',
            'quality.calibrations.discuss',
            'quality.calibrations.resolve',
            'quality.calibrations.agreements.manage',
            'quality.calibrations.recommendations.manage',
            'quality.calibrations.close',
            'quality.calibrations.result.view',
            'quality.criteria.view',
            'quality.criteria.create',
            'quality.criteria.update',
            'quality.queues.manage',
            'quality.dashboard.view',
            'quality.forms.view',
            'quality.forms.manage',
            'quality.redflags.view',
            'quality.redflags.manage',
            'quality.coaching.view',
            'quality.coaching.manage',
            'quality.analytics.view',
            'quality.assignments.view',
            'quality.assignments.manage',
            'quality.access.all',

            // Workflows Module
            'workflows.viewAny',
            'workflows.create',
            'workflows.approve',
        ];

        // Registro masivo de permisos ANTES de cualquier asignación
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // 2. CREACIÓN DE ROLES
        $rolesData = [
            'operator' => ['name' => 'operator', 'code' => 'OP', 'level' => 1],
            'supervisor' => ['name' => 'supervisor', 'code' => 'SUP', 'level' => 2],
            'coordinator' => ['name' => 'coordinator', 'code' => 'COOR', 'level' => 3],
            'chief' => ['name' => 'chief', 'code' => 'JEF', 'level' => 4],
            'wfm' => ['name' => 'wfm', 'code' => 'WFM', 'level' => 5],
            'director' => ['name' => 'director', 'code' => 'DIR', 'level' => 6],
            'admin' => ['name' => 'admin', 'code' => 'ADM', 'level' => 99],
            'auditor' => ['name' => 'auditor', 'code' => 'AUD', 'level' => 5],
        ];

        foreach ($rolesData as $roleInfo) {
            Role::firstOrCreate(
                ['name' => $roleInfo['name'], 'guard_name' => 'web'],
                [
                    'code' => $roleInfo['code'],
                    'hierarchy_level' => $roleInfo['level'],
                ]
            );
        }

        // 3. ASIGNACIÓN DE PERMISOS POR ROL

        // Admin: acceso total. WFM: acceso total excepto administración del sistema.
        $allPermissions = Permission::all();
        $wfmPermissions = $allPermissions->reject(
            fn (Permission $permission): bool => $permission->name === 'admin.system',
        );

        Role::findByName('admin', 'web')->syncPermissions($allPermissions);
        Role::findByName('wfm', 'web')->syncPermissions($wfmPermissions);

        // Operator
        Role::findByName('operator', 'web')->syncPermissions([
            'schedules.view_own',
            'schedules.swap_request',
            'schedules.leave_request',
            'schedules.justification_upload',
            'notifications.view',
            'helpdesk.view',
            'articles.viewAny',
            'knowledge.viewAny',
        ]);

        // Supervisor
        Role::findByName('supervisor', 'web')->syncPermissions([
            'menu.team',
            'menu.reports',
            'schedules.view_own',
            'schedules.view_team',
            'schedules.swap_request',
            'schedules.leave_request',
            'schedules.approve_requests',
            'wfm.leaves.manage',
            'schedules.justification_upload',
            'notifications.view',
            'notifications.send',
            'helpdesk.view',
            'articles.viewAny',
            'knowledge.viewAny',
            'directory.manage',
            'quality.evaluations.view',
            'quality.dashboard.view',
            'quality.feedback.create',
            'quality.evaluations.review',
            'quality.calibrations.view',
            'quality.coaching.view',
            'quality.coaching.manage',
            'workflows.viewAny',
            'workflows.approve',
            'reports.export',
            'reports.attendance.view',
            'reports.activities.view',
            'reports.volume.view',
            'reports.performance.view',
            'reports.performance.agent.view',
            'reports.performance.team.view',
            'reports.performance.ranking.view',
        ]);

        // Coordinator
        Role::findByName('coordinator', 'web')->syncPermissions([
            'menu.team',
            'menu.operations',
            'menu.reports',
            'wfm.realtime.view',
            'wfm.availability.view',
            'wfm.leaves.manage',
            'schedules.view_own',
            'schedules.view_team',
            'schedules.approve_requests',
            'operations.view',
            'operations.manage',
            'requests.view',
            'requests.manage',
            'reports.scorecard',
            'reports.export',
            'reports.attendance.view',
            'reports.activities.view',
            'reports.volume.view',
            'reports.performance.view',
            'reports.performance.agent.view',
            'reports.performance.team.view',
            'reports.performance.ranking.view',
            'analytics.view',
            'notifications.view',
            'notifications.send',
            'articles.viewAny',
            'knowledge.viewAny',
            'quality.evaluations.view',
            'quality.dashboard.view',
            'quality.evaluations.create',
            'quality.feedback.create',
            'quality.calibrations.view',
            'quality.coaching.view',
            'workflows.viewAny',
            'workflows.approve',
        ]);

        // Chief
        Role::findByName('chief', 'web')->syncPermissions([
            'menu.team',
            'menu.operations',
            'menu.reports',
            'wfm.realtime.view',
            'wfm.availability.view',
            'wfm.leaves.manage',
            'schedules.view_own',
            'schedules.view_team',
            'schedules.approve_requests',
            'operations.view',
            'requests.view',
            'reports.scorecard',
            'reports.attendance',
            'reports.attendance.view',
            'reports.compliance',
            'reports.export',
            'reports.activities.view',
            'reports.volume.view',
            'reports.performance.view',
            'reports.performance.agent.view',
            'reports.performance.team.view',
            'reports.performance.ranking.view',
            'analytics.view',
            'analytics.export',
            'notifications.view',
            'articles.viewAny',
            'knowledge.viewAny',
            'workflows.viewAny',
            'workflows.approve',
            'employees.salary.view',
        ]);

        // Director
        Role::findByName('director', 'web')->syncPermissions([
            'menu.team',
            'menu.operations',
            'menu.employees',
            'menu.communications',
            'menu.reports',
            'schedules.view_all',
            'operations.view',
            'reports.scorecard',
            'reports.attendance',
            'reports.attendance.view',
            'reports.compliance',
            'reports.export',
            'reports.activities.view',
            'reports.volume.view',
            'reports.performance.view',
            'reports.performance.agent.view',
            'reports.performance.team.view',
            'reports.performance.ranking.view',
            'analytics.view',
            'analytics.export',
            'news.viewAny',
            'articles.viewAny',
            'knowledge.viewAny',
            'quality.evaluations.view',
            'quality.dashboard.view',
            'quality.access.all',
            'employees.salary.view',
            'employees.salary.edit',
        ]);

        // 4. CREACIÓN DE ROLES ESPECÍFICOS DE CALIDAD
        $qualityRoles = [
            'quality-evaluator' => [
                'quality.evaluations.view',
                'quality.evaluations.create',
                'quality.evaluations.evaluate',
                'quality.dashboard.view',
                'quality.feedback.create',
                'quality.calibrations.view',
                'quality.calibrations.discuss',
                'quality.calibrations.result.view',
                'quality.coaching.view',
                'quality.criteria.view',
                'quality.forms.view',
                'quality.redflags.view',
                'quality.assignments.view',
            ],
            'quality-supervisor' => [
                'quality.evaluations.view',
                'quality.evaluations.create',
                'quality.evaluations.evaluate',
                'quality.evaluations.review',
                'quality.dashboard.view',
                'quality.feedback.create',
                'quality.calibrations.create',
                'quality.calibrations.view',
                'quality.calibrations.manage',
                'quality.calibrations.compare',
                'quality.calibrations.discuss',
                'quality.calibrations.resolve',
                'quality.calibrations.agreements.manage',
                'quality.calibrations.recommendations.manage',
                'quality.calibrations.close',
                'quality.calibrations.result.view',
                'quality.coaching.view',
                'quality.coaching.manage',
                'quality.criteria.view',
                'quality.forms.view',
                'quality.redflags.view',
                'quality.analytics.view',
                'quality.assignments.view',
            ],
            'quality-coordinator' => [
                'quality.evaluations.view',
                'quality.evaluations.create',
                'quality.evaluations.delete',
                'quality.evaluations.assign',
                'quality.evaluations.evaluate',
                'quality.evaluations.reopen',
                'quality.evaluations.review',
                'quality.dashboard.view',
                'quality.feedback.create',
                'quality.coaching.view',
                'quality.coaching.manage',
                'quality.calibrations.create',
                'quality.calibrations.view',
                'quality.calibrations.manage',
                'quality.calibrations.compare',
                'quality.calibrations.discuss',
                'quality.calibrations.resolve',
                'quality.calibrations.agreements.manage',
                'quality.calibrations.recommendations.manage',
                'quality.calibrations.close',
                'quality.calibrations.result.view',
                'quality.criteria.view',
                'quality.forms.view',
                'quality.redflags.view',
                'quality.analytics.view',
                'quality.assignments.view',
                'quality.assignments.manage',
                'quality.access.all',
            ],
            'quality-admin' => [
                'quality.evaluations.view',
                'quality.evaluations.create',
                'quality.evaluations.delete',
                'quality.evaluations.assign',
                'quality.evaluations.evaluate',
                'quality.evaluations.reopen',
                'quality.evaluations.review',
                'quality.feedback.create',
                'quality.coaching.view',
                'quality.coaching.manage',
                'quality.calibrations.create',
                'quality.calibrations.view',
                'quality.calibrations.manage',
                'quality.calibrations.compare',
                'quality.calibrations.discuss',
                'quality.calibrations.resolve',
                'quality.calibrations.agreements.manage',
                'quality.calibrations.recommendations.manage',
                'quality.calibrations.close',
                'quality.calibrations.result.view',
                'quality.criteria.view',
                'quality.criteria.create',
                'quality.criteria.update',
                'quality.queues.manage',
                'quality.dashboard.view',
                'quality.forms.view',
                'quality.forms.manage',
                'quality.redflags.view',
                'quality.redflags.manage',
                'quality.analytics.view',
                'quality.assignments.view',
                'quality.assignments.manage',
                'quality.access.all',
            ],
            'auditor' => [
                'quality.evaluations.view',
                'quality.dashboard.view',
                'quality.criteria.view',
                'quality.forms.view',
                'quality.redflags.view',
                'quality.calibrations.view',
                'quality.calibrations.compare',
                'quality.calibrations.result.view',
                'quality.coaching.view',
                'quality.analytics.view',
                'quality.assignments.view',
                'quality.access.all',
                'reports.export',
            ],
        ];

        foreach ($qualityRoles as $name => $perms) {
            $role = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web']
            );
            $role->syncPermissions($perms);
        }

        // Limpiar caché final
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
