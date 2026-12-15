<?php

declare(strict_types=1);

namespace App\Shared\Helpers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Support\Str;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class MenuHelper
{
    protected static $currentUser = null;

    public static function getSidebarItems($user = null, array $counts = []): Collection
    {
        self::$currentUser = $user ?: AuthFacade::user();

        $items = self::buildItems();

        return collect(self::filterByPermission(self::markActive($items)));
    }

    // ─────────────────────────────────────────────────────────
    // Construcción del árbol
    // ─────────────────────────────────────────────────────────

    private static function buildItems(): array
    {
        return [

            // 📊 Dashboard
            [
                'label' => __('Dashboard'),
                'icon' => 'home',
                'route' => 'dashboard',
                'pattern' => 'dashboard*',
            ],

            // 🗓 Mi Trabajo
            [
                'label' => __('Mi Trabajo'),
                'icon' => 'user',
                'submenu' => [
                    ['label' => __('Mi Dashboard'), 'route' => 'schedules.my-dashboard', 'pattern' => 'schedules/my-dashboard*', 'icon' => 'presentation-chart-bar'],
                    ['label' => __('Mi Horario'), 'route' => 'schedules.my-schedule', 'pattern' => 'schedules/my-schedule*', 'icon' => 'calendar'],
                    ['label' => __('Mi Jornada'), 'route' => 'schedules.my-day', 'pattern' => 'schedules/my-day*', 'icon' => 'clock'],
                    ['label' => __('Mis Permisos'), 'route' => 'schedules.leave-management', 'pattern' => 'schedules/leave-management*|schedules/leave-request*|schedules/leave-history*', 'icon' => 'clipboard-document-check'],
                    ['label' => __('Cambios de Turno'), 'route' => 'schedules.swap-management', 'pattern' => 'schedules/swap-management*|schedules/swap-request*|schedules/swap-history*|schedules/wfm-approvals*', 'icon' => 'arrows-right-left'],
                    ['label' => __('Comunicaciones'), 'route' => 'home', 'icon' => 'megaphone'],
                ],
            ],

            // 👥 Mi Equipo
            [
                'label' => __('Mi Equipo'),
                'icon' => 'users',
                'permission' => 'schedules.view_team',
                'submenu' => [
                    ['label' => __('Dashboard del Equipo'), 'route' => 'schedules.team-dashboard', 'pattern' => 'schedules/team-dashboard*', 'permission' => 'schedules.view_team', 'icon' => 'presentation-chart-bar'],
                    ['label' => __('Integrantes y Asistencia'), 'route' => 'schedules.my-team', 'pattern' => 'schedules/my-team*', 'permission' => 'schedules.view_team', 'icon' => 'user-group'],
                    ['label' => __('Solicitudes y Aprobaciones'), 'route' => 'schedules.request-manager', 'pattern' => 'schedules/request-manager*|schedules/manager-approvals*|workflows/pending*|schedules/reports/requests*', 'permission' => ['schedules.approve_requests', 'workflows.viewAny', 'schedules.view_team', 'reports.requests'], 'icon' => 'clipboard-document-check'],
                    ['label' => __('Excepciones'), 'route' => 'schedules.exceptions', 'pattern' => 'schedules/exceptions*', 'permission' => ['schedules.view_team', 'wfm.exceptions.manage'], 'icon' => 'exclamation-triangle'],
                ],
            ],

            // 📋 Planificación
            [
                'label' => __('Planificación'),
                'icon' => 'calendar-days',
                'permission' => ['schedules.view_all', 'wfm.planning.manage', 'wfm.intraday.manage', 'wfm.intraday.assign', 'wfm.catalogs.activities', 'wfm.settings.manage'],
                'submenu' => [
                    ['label' => __('Planificación Semanal'), 'route' => 'schedules.planning', 'pattern' => 'schedules/planning*', 'permission' => ['schedules.manage', 'wfm.planning.manage'], 'icon' => 'calendar-date-range'],
                    ['label' => __('Forecast'), 'route' => 'operations.forecast', 'pattern' => 'operations/forecast*', 'permission' => 'schedules.view_all', 'icon' => 'chart-bar'],
                    ['label' => __('Dotación'), 'route' => 'operations.staffing', 'pattern' => 'operations/staffing*', 'permission' => 'schedules.view_all', 'icon' => 'users'],
                    ['label' => __('Capacidad'), 'route' => 'operations.capacity', 'pattern' => 'operations/capacity*', 'permission' => 'schedules.view_all', 'icon' => 'chart-bar'],
                    ['label' => __('Merma'), 'route' => 'operations.shrinkage', 'pattern' => 'operations/shrinkage*', 'permission' => 'schedules.view_all', 'icon' => 'clock'],
                    ['label' => __('Escenarios'), 'route' => 'operations.scenarios', 'pattern' => 'operations/scenarios*', 'permission' => 'schedules.view_all', 'icon' => 'arrow-right-circle'],
                    ['label' => __('Turnos Base'), 'route' => 'schedules.shifts', 'pattern' => 'schedules/shifts*', 'permission' => ['schedules.manage', 'wfm.catalogs.shifts'], 'icon' => 'clock'],
                    ['label' => __('Actividades Intradía'), 'route' => 'schedules.intraday-activities.manage', 'pattern' => 'schedules/intraday-activities*', 'permission' => ['wfm.intraday.manage', 'wfm.intraday.periods.manage', 'wfm.intraday.assign'], 'icon' => 'list-bullet'],
                    ['label' => __('Actividades Programadas'), 'route' => 'schedules.scheduled-activities', 'pattern' => 'schedules/scheduled-activities*', 'permission' => 'wfm.catalogs.scheduled_defs', 'icon' => 'queue-list'],
                    ['label' => __('Catálogos WFM'), 'route' => 'schedules.activity-types', 'pattern' => 'schedules/activity-types*|schedules/absence-reasons*|schedules/agent-states*', 'permission' => ['wfm.catalogs.activities', 'wfm.catalogs.absences', 'wfm.catalogs.agent_states'], 'icon' => 'tag'],
                    ['label' => __('Configuración Operativa'), 'route' => 'schedules.operational-settings', 'pattern' => 'schedules/operational-settings*', 'permission' => 'wfm.settings.manage', 'icon' => 'cog'],
                ],
            ],

            // 🔄 Operación
            [
                'label' => __('Operación'),
                'icon' => 'chart-bar-square',
                'permission' => ['operations.view', 'wfm.realtime.view', 'wfm.availability.view'],
                'submenu' => [
                    ['label' => __('Torre de Control'), 'route' => 'operations.dashboard', 'pattern' => 'operations/dashboard|operations/control-tower*', 'permission' => 'operations.view', 'icon' => 'presentation-chart-line'],
                    ['label' => __('Tiempo Real'), 'route' => 'operations.realtime', 'pattern' => 'operations/realtime*', 'permission' => 'wfm.realtime.view', 'icon' => 'cpu-chip'],
                    ['label' => __('Disponibilidad'), 'route' => 'operations.availability', 'pattern' => 'operations/availability*', 'permission' => ['operations.view', 'wfm.availability.view'], 'icon' => 'clock'],
                    ['label' => __('Estado de Colas'), 'route' => 'operations.queues', 'pattern' => 'operations/queues|operations/queue-performance*', 'permission' => 'operations.view', 'icon' => 'phone'],
                    ['label' => __('Intervalos'), 'route' => 'operations.intervals', 'pattern' => 'operations/intervals*', 'permission' => 'operations.view', 'icon' => 'clock'],
                    ['label' => __('Monitor de Llamadas'), 'route' => 'operations.calls', 'pattern' => 'operations/calls*', 'permission' => 'operations.view', 'icon' => 'phone-arrow-down-left'],
                ],
            ],

            // 📊 Analítica
            [
                'label' => __('Analítica'),
                'icon' => 'chart-bar',
                'permission' => 'analytics.view',
                'submenu' => [
                    ['label' => __('KPIs'), 'route' => 'operations.kpis', 'pattern' => 'operations/kpis*', 'icon' => 'chart-bar'],
                    ['label' => __('Tendencias'), 'route' => 'operations.trends', 'pattern' => 'operations/trends*', 'icon' => 'arrow-trending-up'],
                    ['label' => __('Skills'), 'route' => 'operations.skills', 'pattern' => 'operations/skills*', 'icon' => 'academic-cap'],
                    ['label' => __('Comparativos'), 'route' => 'operations.comparison', 'pattern' => 'operations/comparison*', 'icon' => 'arrows-right-left'],
                    ['label' => __('Explorador de Datos'), 'route' => 'operations.explorer', 'pattern' => 'operations/explorer*', 'icon' => 'magnifying-glass-circle'],
                    [
                        'label' => __('Desempeño'),
                        'icon' => 'presentation-chart-line',
                        'submenu' => [
                            ['label' => __('Scorecard'), 'route' => 'operations.performance', 'pattern' => 'operations/performance*', 'icon' => 'chart-bar'],
                            ['label' => __('Dashboard de Agente'), 'route' => 'operations.agent-performance', 'pattern' => 'operations/agent-performance*', 'icon' => 'presentation-chart-bar'],
                            ['label' => __('Resumen por Equipo'), 'route' => 'operations.team-performance', 'pattern' => 'operations/team-performance*', 'permission' => 'schedules.view_team', 'icon' => 'user-group'],
                            ['label' => __('Productividad'), 'route' => 'operations.advanced-analytics', 'pattern' => 'operations/advanced-analytics*', 'icon' => 'chart-pie'],
                        ],
                    ],
                ],
            ],

            // ⭐ Calidad
            [
                'label' => __('Calidad'),
                'icon' => 'clipboard-document-check',
                'permission' => [
                    'quality.dashboard.view',
                    'quality.evaluations.view',
                    'quality.calibrations.view',
                    'quality.coaching.view',
                    'quality.forms.view',
                    'quality.criteria.view',
                    'quality.redflags.view',
                    'quality.analytics.view',
                ],
                'submenu' => [
                    ['label' => __('Panel de Calidad'), 'route' => 'quality.dashboard', 'pattern' => 'quality/panel*', 'permission' => 'quality.dashboard.view', 'icon' => 'presentation-chart-line'],
                    ['label' => __('Inteligencia de Calidad'), 'route' => 'quality.intelligence', 'pattern' => 'quality/inteligencia*', 'permission' => ['quality.analytics.view', 'quality.dashboard.view'], 'icon' => 'sparkles'],
                    ['label' => __('Evaluaciones'), 'route' => 'quality.evaluations.index', 'pattern' => 'quality/evaluaciones*', 'permission' => 'quality.evaluations.view', 'icon' => 'list-bullet'],
                    ['label' => __('Calibración'), 'route' => 'quality.calibrations.index', 'pattern' => 'quality/calibraciones*', 'permission' => 'quality.calibrations.view', 'icon' => 'scale'],
                    ['label' => __('Coaching y Feedback'), 'route' => 'quality.coaching.index', 'pattern' => 'quality/coaching*', 'permission' => 'quality.coaching.view', 'icon' => 'academic-cap'],
                    [
                        'label' => __('Administración de QA'),
                        'icon' => 'cog-6-tooth',
                        'permission' => ['quality.forms.view', 'quality.criteria.view', 'quality.redflags.view'],
                        'submenu' => [
                            ['label' => __('Formularios'), 'route' => 'quality.forms.index', 'pattern' => 'quality/formularios*', 'permission' => 'quality.forms.view', 'icon' => 'document-text'],
                            ['label' => __('Criterios'), 'route' => 'quality.criteria.index', 'pattern' => 'quality/criterios*', 'permission' => 'quality.criteria.view', 'icon' => 'clipboard-document'],
                            ['label' => __('Hallazgos críticos'), 'route' => 'quality.red-flags.index', 'pattern' => 'quality/hallazgos*', 'permission' => 'quality.redflags.view', 'icon' => 'exclamation-triangle'],
                            ['label' => __('Configuración por cola'), 'route' => 'quality.queues.criteria', 'pattern' => 'quality/colas/criterios*', 'permission' => 'quality.criteria.view', 'icon' => 'queue-list'],
                        ],
                    ],
                ],
            ],

            // 📞 Centro de Contacto
            [
                'label' => __('Centro de Contacto'),
                'icon' => 'phone',
                'permission' => ['call_records.viewAny', 'call_records.create', 'call_records.update'],
                'submenu' => [
                    ['label' => __('Mi Panel'), 'route' => 'contact-center.agent-dashboard', 'pattern' => 'contact-center/my-dashboard*', 'permission' => ['call_records.viewAny', 'call_records.create'], 'icon' => 'user-circle'],
                    ['label' => __('Panel General'), 'route' => 'contact-center.general-dashboard', 'pattern' => 'contact-center/general-dashboard*', 'permission' => 'call_records.viewAny', 'icon' => 'presentation-chart-line'],
                    ['label' => __('Registro de Casos y Llamadas'), 'route' => 'contact-center.calls.index', 'pattern' => 'contact-center/calls*', 'permission' => ['call_records.viewAny', 'call_records.create', 'call_records.update'], 'icon' => 'phone-arrow-down-left'],
                ],
            ],

            // 🏛️ Inventario
            [
                'label' => __('Inventario'),
                'icon' => 'archive-box',
                'permission' => ['inventory.viewAny', 'inventory.audit.viewAny'],
                'submenu' => [
                    ['label' => __('Bienes'), 'route' => 'inventory.assets.index', 'pattern' => 'inventory/assets*', 'permission' => 'inventory.viewAny', 'icon' => 'cube'],
                    ['label' => __('Auditorías'), 'route' => 'inventory.audits.index', 'pattern' => 'inventory/audits*', 'permission' => ['inventory.audit.viewAny', 'inventory.audit.verify', 'inventory.audit.approve'], 'icon' => 'clipboard-document-check'],
                    [
                        'label' => __('Configuración'),
                        'icon' => 'cog-6-tooth',
                        'permission' => 'inventory.viewAny',
                        'submenu' => [
                            ['label' => __('Categorías'), 'route' => 'inventory.categories.index', 'pattern' => 'inventory/categories*', 'permission' => 'inventory.viewAny', 'icon' => 'tag'],
                            ['label' => __('Marcas'), 'route' => 'inventory.brands.index', 'pattern' => 'inventory/brands*', 'permission' => 'inventory.viewAny', 'icon' => 'briefcase'],
                            ['label' => __('Ubicaciones'), 'route' => 'inventory.locations.index', 'pattern' => 'inventory/locations*', 'permission' => 'inventory.viewAny', 'icon' => 'map-pin'],
                        ],
                    ],
                ],
            ],

            // 📢 Comunicaciones
            [
                'label' => __('Comunicaciones'),
                'icon' => 'megaphone',
                'permission' => ['news.create', 'polls.manage', 'shoutouts.manage', 'communications.manage', 'communications.moderate'],
                'submenu' => [
                    ['label' => __('Noticias'), 'route' => 'communications.news.index', 'pattern' => 'admin/communications/news*', 'permission' => 'news.create', 'icon' => 'document-text'],
                    ['label' => __('Encuestas'), 'route' => 'communications.polls.index', 'pattern' => 'admin/communications/polls*', 'permission' => 'polls.manage', 'icon' => 'chart-bar'],
                    ['label' => __('Reconocimientos'), 'route' => 'communications.shoutouts.index', 'pattern' => 'admin/communications/shoutouts*', 'permission' => 'shoutouts.manage', 'icon' => 'hand-thumb-up'],
                    ['label' => __('Moderación de Contenido'), 'route' => 'communications.moderation.index', 'pattern' => 'admin/communications/moderation*', 'permission' => 'communications.moderate', 'icon' => 'shield-exclamation'],
                    [
                        'label' => __('Taxonomías'),
                        'icon' => 'tag',
                        'permission' => 'communications.manage',
                        'submenu' => [
                            ['label' => __('Categorías'), 'route' => 'communications.admin.categories.index', 'pattern' => 'admin/communications/categories*', 'permission' => 'communications.manage', 'icon' => 'tag'],
                            ['label' => __('Etiquetas'), 'route' => 'communications.admin.tags.index', 'pattern' => 'admin/communications/tags*', 'permission' => 'communications.manage', 'icon' => 'tag'],
                        ],
                    ],
                ],
            ],

            // 🎫 Soporte
            [
                'label' => __('Soporte'),
                'icon' => 'lifebuoy',
                'submenu' => [
                    ['label' => __('Mis Tickets'), 'route' => 'helpdesk.my-tickets', 'pattern' => 'helpdesk/my-tickets*|helpdesk/ticket/*', 'permission' => 'helpdesk.view', 'icon' => 'ticket'],
                    ['label' => __('Bandeja de Soporte'), 'route' => 'helpdesk.manage', 'pattern' => 'helpdesk/manage*', 'permission' => 'helpdesk.manage', 'icon' => 'inbox'],
                ],
            ],

            // 📚 Base de Conocimiento
            [
                'label' => __('Base de Conocimiento'),
                'icon' => 'book-open',
                'permission' => ['knowledge.viewAny', 'knowledge.manage'],
                'submenu' => [
                    ['label' => __('Buscar Artículos'), 'route' => 'knowledge.index', 'pattern' => 'knowledge*', 'permission' => 'knowledge.viewAny', 'icon' => 'magnifying-glass'],
                    ['label' => __('Administrar Artículos'), 'route' => 'knowledge.admin', 'pattern' => 'admin/knowledge*', 'permission' => 'knowledge.manage', 'icon' => 'pencil-square'],
                ],
            ],

            // 🏢 Directorio Institucional
            [
                'label' => __('Directorio Institucional'),
                'icon' => 'building-office',
                'route' => 'directory.index',
                'pattern' => 'admin/directory*',
                'permission' => 'directory.manage',
            ],

            // 📊 Reportes
            [
                'label' => __('Reportes'),
                'icon' => 'document-chart-bar',
                'permission' => 'menu.reports',
                'submenu' => [
                    ['label' => __('Generador de Reportes'), 'route' => 'reports.index', 'pattern' => 'reportes*', 'icon' => 'document-text'],
                    ['label' => __('Reporte Diario'), 'route' => 'operations.daily-report', 'pattern' => 'operations/reporte-diario*', 'permission' => 'operations.view', 'icon' => 'clipboard-document-list'],
                    ['label' => __('Reportes de Personal'), 'route' => 'personnel.staffing-summary', 'pattern' => 'personnel/reports*', 'permission' => 'reports.staffing', 'icon' => 'presentation-chart-line'],
                ],
            ],

            // 📚 Documentación
            [
                'label' => __('Documentación'),
                'icon' => 'book-open-text',
                'submenu' => [
                    ['label' => __('Wiki / Ayuda'), 'route' => 'documentation.index', 'pattern' => 'docs*', 'icon' => 'document-text'],
                    ['label' => __('Administrar Artículos'), 'route' => 'documentation.admin.articles', 'pattern' => 'admin/documentation*', 'permission' => 'articles.manage', 'icon' => 'pencil-square'],
                ],
            ],

            // 🗃 Archivos
            [
                'label' => __('Archivos'),
                'icon' => 'folder',
                'submenu' => [
                    ['label' => __('Explorador de Archivos'), 'route' => 'filesystem.index', 'pattern' => 'filesystem', 'icon' => 'folder-open'],
                    ['label' => __('Centro de Descargas'), 'route' => 'filesystem.download-center', 'pattern' => 'descargas*', 'icon' => 'folder-arrow-down'],
                ],
            ],

            // ⚙️ Administración
            [
                'label' => __('Administración'),
                'icon' => 'cog-6-tooth',
                'permission' => ['employees.view', 'directorates.viewAny', 'positions.viewAny', 'teams.viewAny', 'users.view', 'roles.view', 'organizational_scopes.viewAny', 'call_queues.manage', 'channels.manage', 'case_subtypes.manage', 'admin.system', 'audit.view'],
                'submenu' => [
                    [
                        'label' => __('Personas y Organización'),
                        'icon' => 'building-office',
                        'submenu' => [
                            ['label' => __('Empleados'), 'route' => 'employees.index', 'pattern' => 'employees|employees/*', 'permission' => 'employees.view', 'icon' => 'user-group'],
                            ['label' => __('Estructura Organizacional'), 'route' => 'organization.structure', 'pattern' => 'organization/structure*|organization/units*', 'permission' => 'directorates.viewAny', 'icon' => 'rectangle-group'],
                            ['label' => __('Asignaciones Organizacionales'), 'route' => 'personnel.organizational-assignments', 'pattern' => 'personnel/organizational-assignments*', 'permission' => 'employees.view', 'icon' => 'arrows-right-left'],
                            ['label' => __('Supervisión'), 'route' => 'personnel.supervision', 'pattern' => 'personnel/supervision*', 'permission' => 'employees.view', 'icon' => 'users'],
                            ['label' => __('Cargos'), 'route' => 'organization.positions.index', 'pattern' => 'organization/positions*', 'permission' => 'positions.viewAny', 'icon' => 'briefcase'],
                            ['label' => __('Equipos'), 'route' => 'organization.teams.index', 'pattern' => 'organization/teams*', 'permission' => 'teams.viewAny', 'icon' => 'users'],
                            ['label' => __('Usuarios'), 'route' => 'users.index', 'pattern' => 'admin/users*', 'permission' => 'users.view', 'icon' => 'user-circle'],
                            ['label' => __('Roles y Permisos'), 'route' => 'roles.index', 'pattern' => 'admin/roles*', 'permission' => 'roles.view', 'icon' => 'shield-check'],
                            ['label' => __('Ámbitos Organizacionales'), 'route' => 'admin.organizational-scopes', 'pattern' => 'admin/organizational-scopes*', 'permission' => ['roles.view', 'organizational_scopes.viewAny'], 'icon' => 'shield-check'],
                        ],
                    ],
                    [
                        'label' => __('Catálogos y Sistema'),
                        'icon' => 'wrench-screwdriver',
                        'submenu' => [
                            ['label' => __('Ubicaciones'), 'route' => 'location.index', 'pattern' => 'location*', 'permission' => ['directorates.viewAny', 'admin.system'], 'icon' => 'map-pin'],
                            ['label' => __('Colas del Contact Center'), 'route' => 'contact-center.admin.queues.index', 'pattern' => 'contact-center/catalogs/queues*', 'permission' => 'call_queues.manage', 'icon' => 'queue-list'],
                            ['label' => __('Canales'), 'route' => 'contact-center.admin.channels.index', 'pattern' => 'contact-center/catalogs/channels*', 'permission' => 'channels.manage', 'icon' => 'signal'],
                            ['label' => __('Subtipos de Caso'), 'route' => 'contact-center.admin.subtypes.index', 'pattern' => 'contact-center/catalogs/subtypes*', 'permission' => 'case_subtypes.manage', 'icon' => 'tag'],
                            ['label' => __('Cuotas de Almacenamiento'), 'route' => 'filesystem.quotas', 'pattern' => 'filesystem/quotas*', 'permission' => 'admin.system', 'icon' => 'server'],
                            ['label' => __('Mantenimiento del Sistema'), 'route' => 'admin.system.maintenance', 'pattern' => 'admin/system/maintenance*', 'permission' => 'admin.system', 'icon' => 'wrench-screwdriver'],
                            ['label' => __('Auditoría'), 'route' => 'audit.index', 'pattern' => 'admin/audit*', 'permission' => 'audit.view', 'icon' => 'clipboard-document-list'],
                            ['label' => __('Notificaciones del Sistema'), 'route' => 'admin.notifications', 'pattern' => 'admin/notifications*', 'permission' => 'admin.system', 'icon' => 'bell'],
                        ],
                    ],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────
    // Marcar elemento activo según la ruta actual
    // ─────────────────────────────────────────────────────────

    private static function markActive(array $items): array
    {
        $currentRoute = RequestFacade::route()?->getName();
        $currentPath = RequestFacade::path();

        foreach ($items as &$item) {
            $isActive = false;

            if (isset($item['route']) && $item['route'] === $currentRoute) {
                $isActive = true;
            }

            if (isset($item['pattern'])) {
                $patterns = explode('|', $item['pattern']);
                foreach ($patterns as $pattern) {
                    if (Str::is($pattern, $currentPath) || str_starts_with($currentPath, rtrim($pattern, '*'))) {
                        $isActive = true;
                        break;
                    }
                }
            }

            if (isset($item['submenu'])) {
                $item['submenu'] = self::markActive($item['submenu']);
                if (! $isActive) {
                    foreach ($item['submenu'] as $sub) {
                        if ($sub['is_active'] ?? false) {
                            $isActive = true;
                            break;
                        }
                    }
                }
            }

            $item['is_active'] = $isActive;
        }

        return $items;
    }

    // ─────────────────────────────────────────────────────────
    // Filtrar por permisos del usuario
    // ─────────────────────────────────────────────────────────

    private static function filterByPermission(array $items): array
    {
        $user = self::$currentUser;

        if (! $user) {
            return [];
        }

        return array_values(array_filter(array_map(function ($item) use ($user) {
            if (isset($item['permission'])) {
                if (! self::userCan($user, $item['permission'])) {
                    return null;
                }
            }

            if (isset($item['submenu'])) {
                $item['submenu'] = self::filterByPermission($item['submenu']);
                if (empty($item['submenu'])) {
                    return null;
                }
            }

            return $item;
        }, $items)));
    }

    /**
     * Comprueba si el usuario posee el permiso. Acepta un único permiso
     * (string) o un array de permisos en el que basta con tener uno (OR).
     */
    private static function userCan($user, string|array $permissions): bool
    {
        foreach ((array) $permissions as $permission) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (PermissionDoesNotExist) {
                continue;
            }
        }

        return false;
    }

    public static function getFooterItems($user = null): array
    {
        return [
            [
                'label' => __('Configuración'),
                'icon' => 'cog',
                'route' => 'profile.edit',
                'is_active' => request()->routeIs('profile.edit'),
            ],
            [
                'label' => __('Cerrar Sesión'),
                'icon' => 'arrow-right-start-on-rectangle',
                'route' => 'logout',
                'is_active' => false,
            ],
        ];
    }
}
