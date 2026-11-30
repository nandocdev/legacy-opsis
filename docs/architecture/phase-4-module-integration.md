# Integración de Módulos — Fase 4

Fecha: 2026-11-29  
Rama: `feature/org-f4-module-integration` → `feature/org-personnel-unification`

---

## 1. Deuda de Fase 3 Resuelta
- `RolesAndPermissionsSeeder`: sembrados permisos `organizational_scopes.viewAny` y `organizational_scopes.manage`.
- `EmployeePolicy::scopeForUser()`: migrado desde `team_id` / `hasRole` hacia `OrganizationalScopeQueryInterface::resolveContext()` + `EmployeeSupervisorQueryInterface::getSubtreeIds()` + `currentOrganizationalAssignment`.

## 2. Módulos Integrados
- **WfmModule:** creado `WfmOrganizationalScopeService` consumiendo `OrganizationalScopeQueryInterface`, `EmployeeOrganizationalAssignmentQueryInterface` y `EmployeeSupervisorQueryInterface`; integrado en `ManagerApprovals`, `PlanningWorkspace`, `MyTeam` y `RequestManager`. `WeeklyTeamAssignment` preservado como agrupación operativa legítima.
- **OperationsModule:** `RealtimeMonitoring` migrado de `OrganizationModule\Models\Position` hacia `PositionCatalogQueryInterface`; `TeamPerformanceSummary` integrado con `OrganizationalScopeQueryInterface`.
- **ReportingModule:** `ReportPolicy` extendido con `accessibleOrganizationalUnitIds()` y `canAccessUnit()`; `ReportGenerator` incorpora `organizationalUnits()` filtrado por scope.
- **ConnectModule:** creada tabla `connect_organizational_unit_mappings`, modelo `ConnectOrganizationalUnitMapping`, `SyncCiscoTeamsWithOrganizationalUnitsAction` y `MapCiscoTeamToOrganizationalUnitAction` (idempotente, sin reactivación de unidades inactivas, sin alteración de asignaciones ni supervisión).

## 3. Dependencias Legacy y Retiro Físico
- Las columnas/tablas legacy (`employees.parent_id`, `employees.team_id`, `employees.department_id`, `employees.organizational_unit_id`, `teams`, `team_members`) se mantienen físicamente en BD hasta completar la migración de todos los widgets/reportes históricos en `OperationsModule`, `ReportingModule`, `AnalyticsModule` y `QualityModule` en la fase de retiro definitivo.
