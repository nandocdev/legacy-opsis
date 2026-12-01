<?php

declare(strict_types=1);

use App\Modules\CoreModule\Models\Permission;
use App\Modules\CoreModule\Models\Role;
use App\Modules\CoreModule\Models\User;
use App\Shared\Helpers\MenuHelper;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findByName('admin', 'web'));
});

function menuHelperBuildItems(): array
{
    $method = new ReflectionMethod(MenuHelper::class, 'buildItems');
    $method->setAccessible(true);

    return $method->invoke(null);
}

function menuHelperFlattenRoutes(array $items, array &$flat = []): array
{
    foreach ($items as $item) {
        if (isset($item['route'])) {
            $flat[] = $item['route'];
        }
        if (isset($item['submenu'])) {
            menuHelperFlattenRoutes($item['submenu'], $flat);
        }
    }

    return $flat;
}

it('no tiene rutas duplicadas en el árbol del menú', function () {
    $routes = menuHelperFlattenRoutes(menuHelperBuildItems());

    expect(count($routes))->toBe(count(array_unique($routes)));
});

it('cada ruta del menú está registrada', function () {
    $routes = menuHelperFlattenRoutes(menuHelperBuildItems());

    foreach ($routes as $route) {
        expect(Route::has($route))->toBeTrue("La ruta del menú [{$route}] no existe.");
    }
});

it('el administrador ve todos los grupos del menú', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $labels = collect($items)->pluck('label')->all();

    expect($labels)->toContain(
        'Dashboard',
        'Mi Trabajo',
        'Mi Equipo',
        'Planificación',
        'Operación',
        'Analítica',
        'Calidad',
        'Centro de Contacto',
        'Comunicaciones',
        'Reportes',
        'Administración',
    );
});

it('un usuario sin permisos ve solo los grupos globales', function () {
    $user = User::factory()->create();

    $items = MenuHelper::getSidebarItems($user);

    $labels = collect($items)->pluck('label')->all();

    expect($labels)->toContain('Dashboard', 'Mi Trabajo', 'Documentación', 'Archivos');
    expect($labels)->not->toContain('Mi Equipo', 'Planificación', 'Operación', 'Analítica', 'Calidad', 'Centro de Contacto', 'Comunicaciones', 'Reportes', 'Administración');
});

it('filtra con array de permisos en modo OR', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('news.create');

    $items = MenuHelper::getSidebarItems($user);

    $labels = collect($items)->pluck('label')->all();

    expect($labels)->toContain('Comunicaciones');
});

it('oculta items sin el permiso requerido dentro de un grupo visible', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('schedules.view_team');

    $items = MenuHelper::getSidebarItems($user);

    $teamGroup = collect($items)->firstWhere('label', 'Mi Equipo');
    expect($teamGroup)->not->toBeNull();

    $subLabels = collect($teamGroup['submenu'])->pluck('label')->all();
    expect($subLabels)->toContain('Dashboard del Equipo', 'Integrantes y Asistencia', 'Excepciones');
    expect($subLabels)->not->toContain('Aprobar Permisos');
});

it('marca como activo el elemento de la ruta actual', function () {
    $request = Request::create('/schedules/my-day', 'GET');
    $route = new RoutingRoute(['GET'], '/schedules/my-day', ['as' => 'schedules.my-day']);
    $request->setRouteResolver(fn () => $route);
    Illuminate\Support\Facades\Request::swap($request);

    $method = new ReflectionMethod(MenuHelper::class, 'markActive');
    $method->setAccessible(true);
    $items = $method->invoke(null, menuHelperBuildItems());

    $miTrabajo = collect($items)->firstWhere('label', 'Mi Trabajo');
    $activeSub = collect($miTrabajo['submenu'])->firstWhere('is_active', true);

    expect($activeSub['label'])->toBe('Mi Jornada');
    expect($miTrabajo['is_active'])->toBeTrue();
});

it('renderiza la sidebar sin errores y muestra los subgrupos anidados para admin', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Planificación');
    $response->assertSee('Catálogos y Sistema');
    $response->assertSee('Personas y Organización');
});

it('el grupo de comunicaciones ya no contiene la entrada Inicio', function () {
    $items = menuHelperBuildItems();

    $comunicaciones = collect($items)->firstWhere('label', 'Comunicaciones');

    expect($comunicaciones)->not->toBeNull();
    expect(collect($comunicaciones['submenu'])->pluck('label'))->not->toContain('Inicio');
});

it('el administrador ve las nuevas entradas del menú', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $flatLabels = [];
    $collectLabels = function (iterable $items) use (&$collectLabels, &$flatLabels): void {
        foreach ($items as $item) {
            $flatLabels[] = $item['label'];
            if (isset($item['submenu'])) {
                $collectLabels($item['submenu']);
            }
        }
    };
    $collectLabels($items);

    expect($flatLabels)->toContain('Solicitudes y Aprobaciones');
    expect($flatLabels)->toContain('Administrar Artículos');
    expect($flatLabels)->toContain('Asignaciones Organizacionales');
    expect($flatLabels)->toContain('Inteligencia de Calidad');
    expect($flatLabels)->toContain('Comunicaciones');
});

it('la base de conocimiento es un grupo propio de primer nivel sin entrada CRUD redundante', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $group = collect($items)->firstWhere('label', 'Base de Conocimiento');

    expect($group)->not->toBeNull();
    expect($group['submenu'])->not->toBeNull();

    $subLabels = collect($group['submenu'])->pluck('label')->all();
    expect($subLabels)->toBe(['Buscar Artículos', 'Administrar Artículos']);

    // Ya no vive dentro de Soporte
    $soporte = collect($items)->firstWhere('label', 'Soporte');
    $soporteSubLabels = collect($soporte['submenu'])->pluck('label')->all();
    expect($soporteSubLabels)->not->toContain('Base de Conocimiento');
    expect($soporteSubLabels)->not->toContain('Administrar Base de Conocimiento');
});

it('un usuario con solo viewAny ve únicamente la entrada de consulta de la base de conocimiento', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('knowledge.viewAny');

    $items = MenuHelper::getSidebarItems($user);

    $group = collect($items)->firstWhere('label', 'Base de Conocimiento');

    expect($group)->not->toBeNull();
    $subLabels = collect($group['submenu'])->pluck('label')->all();
    expect($subLabels)->toBe(['Buscar Artículos']);
});

it('un usuario sin permisos de conocimiento no ve el grupo de base de conocimiento', function () {
    $user = User::factory()->create();

    $items = MenuHelper::getSidebarItems($user);

    $labels = collect($items)->pluck('label')->all();

    expect($labels)->not->toContain('Base de Conocimiento');
});

it('un supervisor ve Mi Equipo con Solicitudes y Aprobaciones pero no Asignaciones de Equipos', function () {
    $supervisor = User::factory()->create();
    $supervisor->assignRole(Role::findByName('supervisor', 'web'));

    $items = MenuHelper::getSidebarItems($supervisor);

    $teamGroup = collect($items)->firstWhere('label', 'Mi Equipo');
    expect($teamGroup)->not->toBeNull();

    $teamSubLabels = collect($teamGroup['submenu'])->pluck('label')->all();
    expect($teamSubLabels)->toContain('Solicitudes y Aprobaciones');
    expect($teamSubLabels)->not->toContain('Aprobaciones Pendientes');

    $adminGroup = collect($items)->firstWhere('label', 'Administración');
    expect($adminGroup)->toBeNull();
});

it('expone el bloque Calidad con panel, evaluaciones y administracion de QA', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $quality = collect($items)->firstWhere('label', 'Calidad');

    expect($quality)->not->toBeNull();

    $labels = collect($quality['submenu'])->pluck('label')->all();

    expect($labels)->toContain('Panel de Calidad', 'Evaluaciones', 'Administración de QA');

    $adminQa = collect($quality['submenu'])->firstWhere('label', 'Administración de QA');

    expect(collect($adminQa['submenu'])->pluck('label')->all())
        ->toContain('Formularios', 'Criterios', 'Hallazgos críticos', 'Configuración por cola');
});

it('no duplica rutas de calidad fuera del bloque Calidad', function () {
    $items = menuHelperBuildItems();

    $qualityRoutes = [
        'quality.dashboard',
        'quality.evaluations.index',
        'quality.calibrations.index',
        'quality.forms.index',
        'quality.criteria.index',
        'quality.red-flags.index',
        'quality.queues.criteria',
    ];

    $flatRoutes = menuHelperFlattenRoutes($items);

    foreach ($qualityRoutes as $route) {
        expect(collect($flatRoutes)->filter(fn ($candidate) => $candidate === $route)->count())
            ->toBe(1, "La ruta {$route} debe aparecer una sola vez.");
    }
});

it('expone Coaching y Feedback dentro de Calidad', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $quality = collect($items)->firstWhere('label', 'Calidad');
    $labels = collect($quality['submenu'])->pluck('label')->all();

    expect($labels)->toContain('Coaching y Feedback');
});

it('no muestra coaching a un agente sin permiso global', function () {
    $operator = User::factory()->create();
    $operator->assignRole(Role::findByName('operator', 'web'));

    $items = MenuHelper::getSidebarItems($operator);
    $labels = collect($items)->pluck('label')->all();

    expect($labels)->not->toContain('Calidad');
});

it('expone Calibración dentro de Calidad para usuarios autorizados', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $quality = collect($items)->firstWhere('label', 'Calidad');
    $labels = collect($quality['submenu'])->pluck('label')->all();

    expect($labels)->toContain('Calibración');
});

it('el evaluador QA ve la bandeja de calibración', function () {
    $evaluator = User::factory()->create();
    $evaluator->assignRole(Role::findByName('quality-evaluator', 'web'));

    $items = MenuHelper::getSidebarItems($evaluator);
    $quality = collect($items)->firstWhere('label', 'Calidad');

    expect($quality)->not->toBeNull()
        ->and(collect($quality['submenu'])->pluck('label')->all())->toContain('Calibración');
});

it('todos los permisos referenciados en MenuHelper existen en la base de datos', function () {
    $permissions = [];
    $collectPermissions = function (array $items) use (&$collectPermissions, &$permissions): void {
        foreach ($items as $item) {
            if (isset($item['permission'])) {
                foreach ((array) $item['permission'] as $perm) {
                    $permissions[] = $perm;
                }
            }
            if (isset($item['submenu'])) {
                $collectPermissions($item['submenu']);
            }
        }
    };

    $collectPermissions(menuHelperBuildItems());

    foreach (array_unique($permissions) as $permission) {
        expect(Permission::where('name', $permission)->exists())
            ->toBeTrue("El permiso [{$permission}] referenciado en MenuHelper no existe.");
    }
});

it('el coordinador ve Planificación Semanal y Actividades Intradía en el menú', function () {
    $coordinator = User::factory()->create();
    $coordinator->assignRole(Role::findByName('coordinator', 'web'));

    $items = MenuHelper::getSidebarItems($coordinator);
    $planning = collect($items)->firstWhere('label', 'Planificación');

    expect($planning)->not->toBeNull();
    expect(collect($planning['submenu'])->pluck('label')->all())
        ->toContain('Planificación Semanal', 'Actividades Intradía');
});

it('las rutas de OrganizationModule están protegidas por middleware auth', function () {
    $this->get(route('organization.directorates.index'))->assertRedirect(route('login'));
    $this->get(route('organization.departments.index'))->assertRedirect(route('login'));
    $this->get(route('organization.positions.index'))->assertRedirect(route('login'));
});

it('expone el grupo Inventario con Bienes, Auditorías y Configuración para el administrador', function () {
    $items = MenuHelper::getSidebarItems($this->admin);

    $group = collect($items)->firstWhere('label', 'Inventario');

    expect($group)->not->toBeNull();
    expect(collect($group['submenu'])->pluck('label')->all())
        ->toBe(['Bienes', 'Auditorías', 'Configuración']);
    expect(collect($group['submenu'])->pluck('label'))->not->toContain('Asignaciones', 'Transferencias', 'Mantenimiento', 'Bajas');

    $config = collect($group['submenu'])->firstWhere('label', 'Configuración');

    expect($config)->not->toBeNull();
    expect(collect($config['submenu'])->pluck('label')->all())
        ->toBe(['Categorías', 'Marcas', 'Ubicaciones']);
});

it('un usuario con solo inventory.viewAny ve Bienes y Configuración', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.viewAny');

    $items = MenuHelper::getSidebarItems($user);

    $group = collect($items)->firstWhere('label', 'Inventario');

    expect($group)->not->toBeNull();
    expect(collect($group['submenu'])->pluck('label')->all())
        ->toBe(['Bienes', 'Configuración']);

    $config = collect($group['submenu'])->firstWhere('label', 'Configuración');

    expect($config)->not->toBeNull();
    expect(collect($config['submenu'])->pluck('label')->all())
        ->toBe(['Categorías', 'Marcas', 'Ubicaciones']);
});

it('un usuario con solo inventory.audit.viewAny ve únicamente Auditorías en Inventario', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.audit.viewAny');

    $items = MenuHelper::getSidebarItems($user);

    $group = collect($items)->firstWhere('label', 'Inventario');

    expect($group)->not->toBeNull();
    expect(collect($group['submenu'])->pluck('label')->all())
        ->toBe(['Auditorías']);
});

it('un usuario solo con inventory.assign no ve el grupo Inventario', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('inventory.assign');

    $items = MenuHelper::getSidebarItems($user);

    expect(collect($items)->firstWhere('label', 'Inventario'))->toBeNull();
});

it('un usuario sin permisos de inventario no ve el grupo Inventario', function () {
    $user = User::factory()->create();

    $items = MenuHelper::getSidebarItems($user);

    $labels = collect($items)->pluck('label')->all();

    expect($labels)->not->toContain('Inventario');
});
