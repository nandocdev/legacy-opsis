# F1-S02 — Autenticación y autorización (evidencia)

**Fecha:** 2026-12-28
**Fase:** 1 — Contención de seguridad
**Sprint:** 1.2 — Autenticación y autorización
**Base:** `develop` @ `e673583`
**Estado:** completado (cierre de S-06, S-07, S-08, S-09, S-10, S-11; auditoría y endurecimiento de escrituras Livewire)

---

## 1. Cambios implementados

### 1.1 `admin.system` fuera del rol operativo `wfm` (S-06)
- `CoreModule/Providers/ModuleServiceProvider`: `Gate::define('admin.system')` ahora exige rol `admin` o permiso explícito `admin.system`; se eliminó `hasAnyRole(['admin','wfm'])`.
- `RolesAndPermissionsSeeder`: `wfm` recibe todos los permisos **excepto** `admin.system`; `admin` conserva el acceso total.
- Migración `app/Modules/CoreModule/Database/Migrations/2026_12_28_000001_revoke_admin_system_permission_from_wfm_role.php`: revoca `admin.system` de `wfm` en instalaciones existentes y limpia caché de permisos (`down` no-op intencional para no reabrir la brecha).

### 1.2 Revisión de `Gate::before` para administradores (S-07)
- Eliminado el bypass global `Gate::before(fn ($user) => $user->hasRole('admin') ? true : null)` en `AppServiceProvider`.
- Los administradores ahora pasan por permisos/policies explícitas (el seeder les asigna todos los permisos) y respetan jerarquía, `admin.system` y cualquier policy de módulo.
- Se mantiene el bypass explícito solo donde el dominio lo declara en su policy (`CallRecordPolicy::before`, `EmployeePolicy`, `ReportPolicy`, etc.), no como comodín global.

### 1.3 Cambio obligatorio de contraseña (S-08)
- `EnsurePasswordChange` ya no deja pasar cualquier petición Livewire:
  - Solo permite actualizaciones Livewire dirigidas al componente `pages::settings.security`.
  - Cualquier otro componente Livewire devuelve `403` JSON con mensaje.
  - Mantiene allowlist de rutas (`security.edit`, logout, password.*, two-factor.login*).
- Nuevo helper `App\Shared\Support\LivewireRequestInspector` que inspecciona el payload `components[].snapshot.memo.name` (sin confiar en `Referer`).

### 1.4 Middleware 2FA (S-09)
- `EnsureTwoFactor` endurecido:
  - Se activa mediante `config('fortify.enforce_two_factor')` (`FORCE_TWO_FACTOR`, por defecto `false` para migración gradual de usuarios existentes).
  - Aplicado en el grupo `web` de `bootstrap/app.php` (además del alias `ensure.2fa`).
  - Livewire permitido solo para componentes de configuración de seguridad/2FA; el resto devuelve `403`.
  - Respuestas JSON bloqueadas con `403` (ya no se dejan pasar).
- La activación efectiva en producción queda como decisión operativa documentada (ADR-F0-05).

### 1.5 `ManageSchedules`: acceso, guardado y eliminación (S-10)
- `mount` autoriza `viewAny`; `create` autoriza `create`; `edit` autoriza `update`; `save` autoriza `create`/`update` según formulario; `delete` autoriza `delete`.
- Ruta `schedules.shifts` protegida además con `->can('viewAny', Schedule::class)`.

### 1.6 Edición de usuarios y validación jerárquica (S-11)
- `UserPolicy`:
  - Jerarquía calculada con `max('hierarchy_level')` (mayor nivel = mayor autoridad) en lugar de `min`.
  - Nuevos `assignableRoles(User)` y `canAssignRoles(User, array)`.
- `RolePolicy::update` alineado a `max('hierarchy_level')`.
- `UpdateUserAction` y `CreateUserAction` reciben el actor y rechazan (`AuthorizationException`) la asignación de roles de jerarquía superior; validan existencia de roles.
- `EditUser::save()` reautoriza `update` en cada escritura; `CreateUser::save()` conserva autorización `create`; ambos reciben `actor` y pasan al Action.
- Los formularios de edición/creación filtran `available_roles` a los roles asignables por el actor.

### 1.7 Auditoría de rutas y componentes Livewire (escrituras)
Se ejecutó un escaneo estático de métodos Livewire de escritura y se corrigieron los gaps confirmados:

| Componente | Cambio |
|---|---|
| `Wfm\ManageSchedules` | Autorización en `mount/create/edit/save/delete` + ruta `can:viewAny` |
| `Wfm\ManageScheduledActivities` | Autorización `viewAny/create/update/delete` (policy existente) + `mount` |
| `Wfm\OperationalSettings` | `Gate::authorize('update', OperationalSetting::class)` en `addGoal` y `removeGoal` (además de `save`) |
| `Wfm\TeamWeeklyPlanning` | `authorize('update', WeeklySchedule::class)` en `saveAssignment`, `copyDayExecute`, `bulkAssign` |
| `Wfm\EmployeeWeeklyPlanning` | `authorize('update', WeeklySchedule::class)` en `save` |
| `Documentation\ManageWikiArticles` | `Gate::authorize('articles.manage')` en `mount/create/edit/save/delete` |
| `Quality\CriteriaForm` | `Gate::authorize` `create/update` según `CriteriaPolicy` en `mount` y `submit` |
| `Operations\ForecastManager` | `Gate::authorize('analytics.view')` en `generate`, `publishVersion`, `draftVersion` |
| `Operations\CapacityDashboard` | `Gate::authorize('analytics.view')` en `generate`, `publishPlan`, `draftPlan` |
| `Operations\RecentIncidentsWidget` | `authorize('update', AttendanceIncident::class)` antes de justificar |
| `Personnel\ListEmployees` | `authorize('import', Employee::class)` en `syncWithCisco` |
| `Notification\ManageWebexLink` | Verificación de sesión autenticada antes de `generate`/`unlink` |
| `Communications\CreateNews`, `CreatePoll`, `EditNews`, `EditShoutout` | Reautorización `create/update` en el método de escritura (además de `mount`) |
| `Audit\ListAuditLogs` | `authorize('viewAny')` en `mount`, `view` en detalle y `export` en exportación |

**Revisados y considerados ya protegidos:** `ManageCatalog` (trait con `authorize` en create/edit/delete), `Helpdesk` (Gate en acciones), `Inventory` y `Quality` (policies en `mount`/métodos), `Directory`, `DataExplorer` (resolver de acceso/scope), `NotificationBell/History` (consultas siempre por `Auth::user()`), `Home` (validación de autenticación en mutaciones), `DownloadCenter` (solo archivos públicos), solicitudes WFM de autoservicio (ownership por `Auth::id()`), `ManagerApprovals`/`SwapManagement` (scope + autorización en decisiones), `ManageIntradayActivities` (permisos por operación).

**Pendiente documentado:** `ManageScheduleExceptions` conserva autorización por alcance/organización y no policy en algunas escrituras; sus tests existentes permiten `operator` registrar excepciones manuales. Se requiere decisión funcional antes de añadir policy (no se cambió para no romper el flujo vigente). Otros candidatos del escaneo (`updated*` de filtros, actualizaciones de fecha de widgets, `setTab`) son lecturas/estado de UI sin persistencia de negocio.

## 2. Pruebas

Archivos nuevos:
- `tests/Feature/Security/RbacHardeningTest.php`
- `tests/Feature/Auth/SecurityMiddlewareTest.php`
- `tests/Feature/Security/LivewireWriteAuthorizationTest.php`

Cobertura:
- `wfm` sin `admin.system`; `admin` con `admin.system`.
- Admin sin permisos explícitos ya no bypassa policies.
- Jerarquía con máximo rol y bloqueo de escalada en `UpdateUserAction` / `CreateUserAction`.
- Middleware de cambio de contraseña bloquea Livewire ajeno y permite `pages::settings.security`.
- Middleware 2FA inactivo por defecto, aplicado al activarse (`config`), bloquea Livewire/JSON y permite usuarios con 2FA (`withTwoFactor`).
- `ManageSchedules` denegado sin permiso (componente y ruta).
- Componentes de escritura deniegan sin permiso: `ManageScheduledActivities`, `ManageWikiArticles`, `CriteriaForm`, `OperationalSettings::addGoal`, `ForecastManager::publishVersion`, `CapacityDashboard::publishPlan`, `ListEmployees::syncWithCisco`.

Resultados:
- `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security/RbacHardeningTest.php tests/Feature/Auth/SecurityMiddlewareTest.php tests/Feature/Security/LivewireWriteAuthorizationTest.php tests/Feature/Core/UsersCrudTest.php --compact` → **19 passed (40 assertions)**.
- Regresión Auth/Core/Settings/Policies/Docs/Security/Communications: **162 passed, 2 skipped (328 assertions)**.
- Regresión WFM (ManageSchedules, P2, ManageScheduleExceptions, F52, WeeklyPlanning, PlanningWorkspace, Intraday): **30 passed, 1 fallo preexistente** en `WeeklyPlanningListTest` por texto de vista no relacionado con este sprint (`Total registradas` ausente en la vista actual) — documentado, no se tocó la vista.
- `vendor/bin/pint --dirty --format agent` y `git diff --check` se ejecutan antes del commit.

## 3. Riesgos / decisiones pendientes

- **ADR-F0-05:** definir si `FORCE_TWO_FACTOR` se activa en producción y el plan de enrolamiento (hoy `false` por defecto para no bloquear cuentas existentes).
- **ADR-F0-04:** wfm conserva permisos administrativos distintos de `admin.system` (p. ej. usuarios/roles). Se recomienda separar en un sprint posterior si el rol no debe administrar identidades.
- **Escrituras de `ManageScheduleExceptions`:** pendiente decisión funcional (operator vs supervisor) antes de aplicar policy.
- La suite completa no se re-ejecutó; se mantiene baseline F0-S02 (371 fallos preexistentes).
