# ADR-004: AccessControl — Ámbitos de Acceso Organizacional (Fase 3)

Fecha: 2026-11-29  
Estado: **Implementado y Verificado en PostgreSQL**  
Rama: `feature/org-f3-access-control` → `feature/org-personnel-unification`

---

## 1. Auditoría Inicial y Decisiones de Ubicación

- **Contexto RBAC existente:** `CoreModule` (`app/Modules/CoreModule`) ya centraliza `User`, `Role`, `Permission` (Spatie Permission, guard `web`), `UserPolicy`, `RolePolicy` y auditoría (`Auditable`). No se creó un módulo paralelo redundante.
- **Resolución de identidad (`User` ↔ `Employee`):** en BD existen `122` usuarios (`14` sin `Employee` asociado) y `108` empleados (`1` sin `User`). No se asume `users.id = employees.id`. Los scopes se asocian directamente a `users.id`, permitiendo operar a usuarios sin `Employee`.
- **Acceso global explícito:** `AppServiceProvider::boot()` define `Gate::before(fn ($user, $ability) => $user->hasRole('admin') ? true : null)`. Adicionalmente, existen permisos globales explícitos (`employees.view.all`, `employees.edit.all`, `employees.delete.all`).

---

## 2. Modelo `user_organizational_scopes`

- **Migración:** `app/Modules/CoreModule/Database/Migrations/2026_11_29_000001_create_user_organizational_scopes_table.php`.
- **Modelo:** `App\Modules\CoreModule\Models\UserOrganizationalScope` (con `Auditable`).
- **Campos:** `id`, `user_id`, `organizational_unit_id`, `include_descendants`, `valid_from`, `valid_until`, `granted_by`, `revoked_by`, `revoked_at`, `reason`, `created_at`, `updated_at`.
- **Restricciones PostgreSQL:** FKs a `users` y `organizational_units`, índices por usuario/unidad, y `CHECK (valid_until IS NULL OR valid_until >= valid_from)`.
- **Semántica:** soporta scopes directos (`include_descendants = false`), jerárquicos (`include_descendants = true`), múltiples scopes por usuario (unión sin duplicados) y vigencia temporal (`activeAt()`).

---

## 3. Contrato Público y Resolución Centralizada

- **Contrato:** `App\Shared\Contracts\AccessControl\OrganizationalScopeQueryInterface`
- **DTOs inmutables:** `UserOrganizationalScopeDTO`, `OrganizationalAccessContextDTO` (`allowsAll()`, `allowsUnit(int $unitId)`).
- **Implementación:** `App\Modules\CoreModule\Services\OrganizationalScopeResolverService`
  - Consume `OrganizationalStructureQueryInterface::getDescendantIds()` y `OrganizationalUnitLookupInterface::existsActive()` de `OrganizationModule` (sin duplicar CTEs ni importar modelos Eloquent de otros módulos).
  - Usuarios inactivos o soft-deleted reciben denegación total.
  - Ausencia de scopes o scopes expirados/futuros/revocados = denegación por defecto (`[]` / `false`), salvo acceso global explícito (`admin` o permiso global explícito).

---

## 4. Casos de Uso y Administración

- **Actions:** `GrantOrganizationalScopeAction`, `UpdateOrganizationalScopeAction`, `RevokeOrganizationalScopeAction` (transaccionales con validación de unidad activa y fechas).
- **Queries:** `GetUserOrganizationalScopesQuery`, `GetAccessibleOrganizationalUnitsQuery`, `CheckOrganizationalAccessQuery`.
- **Interfaz administrativa:** `ManageOrganizationalScopes` (`core.admin.manage-organizational-scopes`, ruta `admin/organizational-scopes` protegida por `['web', 'auth', 'verified']` y `UserOrganizationalScopePolicy`).
- **Auditoría:** Todas las concesiones, modificaciones y revocaciones quedan registradas en `audit_logs` mediante el trait `Auditable`.

---

## 5. Consumidores Piloto Migrados y Consumidores Pendientes

### Migrados en Fase 3
1. `EmployeeDirectoryQueryInterface::searchScoped()` y `findScoped()` (`EmployeeDirectoryQueryService`).
2. `EmployeePolicy` (`view`, `update` soportan scopes organizacionales para `employees.view.others` y `employees.edit.others`).
3. `ManageOrganizationalAssignments` (filtrado de empleados/unidades por scope y validación explícita de unidad de destino en `transfer()`).

### Pendientes para Fases 4 y 5
- `WfmModule`, `OperationsModule`, `ReportingModule` y `QualityModule` (>50 archivos que aún consumen `Team`, `team_members` o `employees.team_id`).
- `EmployeePolicy::scopeForUser()` y `EmployeeController` (migrar completamente de `team_id` a `OrganizationalScopeQueryInterface` cuando `WfmModule`/`OperationsModule` completen su transición).
- Sembrar permisos granulares `organizational_scopes.viewAny` y `organizational_scopes.manage` en `RolesAndPermissionsSeeder`.
