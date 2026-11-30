# Consolidación Final del Modelo Organizacional — Fase 5.1–5.3

Fecha: 2026-11-29  
Rama: `feature/org-personnel-unification`

---

## 1. Estado final de las fuentes de verdad

| Concepto | Módulo | Fuente oficial |
|---|---|---|
| Estructura y jerarquía organizacional | `OrganizationModule` | `organizational_units` |
| Catálogo de cargos | `OrganizationModule` | `positions` (`organizational_unit_id` poblado 13/13) |
| Pertenencia organizacional | `PersonnelModule` | `employee_organizational_assignments` |
| Supervisión | `PersonnelModule` | `employee_supervisors` |
| Ámbitos de acceso | `CoreModule` | `user_organizational_scopes` |
| Planificación operativa | `WfmModule` | `weekly_team_assignments`, `approved_intraday_periods`, `temporal_assignments` |
| Integración Cisco | `ConnectModule` | `connect_organizational_unit_mappings` |

## 2. Desacoplamiento de `PersonnelModule` (Etapa 5.1)
- `CreateEmployeeAction`, `EditEmployee`, `ProcessEmployeeImportChunkAction`, `EmployeeDTO`, `EmployeeObserver` y `ImportTeamWeeklyScheduleAction` migrados a `employee_supervisors` / `employee_organizational_assignments`.
- `TransferEmployeeToTeamAction`, `UpdateTeamAction`, `ManageTeamAssignments`, `SyncEmployeeDataWithCiscoAction` y `VerifyTeamMembershipCommand` desacoplados de `employees.parent_id`.
- **Excepción documentada:** la columna física `employees.parent_id` se conserva temporalmente como nullable/deprecada únicamente porque tests heredados (`ManagerApprovalsTest`, `LeaveManagementTest`, `MyTeamTest`, `RequestManagerTest`, `AssignEmployeesToTeamActionTest`, `UpdateEmployeeNullifyTest`) aún la utilizan en fixtures y aserciones.

## 3. Consolidación de `departments`, `directorates` y `positions` (Etapa 5.2)
- Migración `2026_11_29_000003_add_organizational_unit_id_to_positions_table.php`: agrega `positions.organizational_unit_id` (FK a `organizational_units`), vuelve `positions.department_id` nullable y realiza backfill de los 13 cargos existentes (`13/13`).
- `PositionCatalogDTO` expone `organizationalUnitId`.
- **Excepción documentada:** `departments`, `directorates`, `employees.department_id` y `analytics_employee_snapshot.department_id` se preservan por compatibilidad histórica/analítica (`RefreshDataMartJob`, `EloquentReportDataRepository`).

## 4. `teams` y `team_members` (Etapa 5.4)
- Se preservan como entidades operativas legítimas de planificación (`weekly_team_assignments`, `approved_intraday_periods`, `temporal_assignments`) e historial operativo diario (`BuildDailyReportAction`), completamente separadas de la jerarquía organizacional y de los scopes de acceso.

## 5. Estabilización de pruebas (Etapa 5.5)
- Eliminado `uses(RefreshDatabase::class)` de `OrganizationalUnitHierarchyTest` y `OrganizationalUnitPresentationTest` para respetar el ciclo transaccional de `tests/TestCase.php` (que ejecuta `RolesAndPermissionsSeeder`), resolviendo los 4 fallos `RoleDoesNotExist` en `QualityModule` al ejecutar suites combinadas.
