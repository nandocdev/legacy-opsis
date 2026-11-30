# Arquitectura Final Post-Retiro — Fase 5

Fecha: 2026-11-29  
Rama: `feature/org-personnel-unification`

---

## 1. Propiedad oficial por contexto

| Dominio | Módulo responsable | Fuente de verdad | Contratos públicos |
|---|---|---|---|
| Estructura institucional y operativa | `OrganizationModule` | `organizational_units`, `positions` | `OrganizationalStructureQueryInterface`, `OrganizationalUnitLookupInterface`, `PositionCatalogQueryInterface` |
| Pertenencia organizacional y supervisión | `PersonnelModule` | `employee_organizational_assignments`, `employee_supervisors` | `EmployeeDirectoryQueryInterface`, `EmployeeOrganizationalAssignmentQueryInterface`, `EmployeeSupervisorQueryInterface` |
| Ámbitos de acceso y RBAC | `CoreModule` | `user_organizational_scopes`, Spatie `roles`/`permissions` | `OrganizationalScopeQueryInterface` |
| Planificación operativa | `WfmModule` | `weekly_team_assignments`, `approved_intraday_periods`, `temporal_assignments` | `WfmOrganizationalScopeService` |
| Integración Cisco/Finesse | `ConnectModule` | `connect_organizational_unit_mappings` | `SyncCiscoTeamsWithOrganizationalUnitsAction` |

## 2. Estructuras retiradas vs. preservadas
- **Retirada físicamente:** `employees.organizational_unit_id` (redundante con `employee_organizational_assignments`).
- **Preservadas con justificación:**
  - `teams`, `team_members`, `weekly_team_assignments`: agrupaciones operativas activas de planificación (`WfmModule`), reportes históricos diarios (`BuildDailyReportAction`) y snapshots analíticos.
  - `employees.parent_id`, `employees.team_id`, `employees.department_id`, `directorates`, `departments`: mantenidas hasta migrar los formularios CRUD heredados de `PersonnelModule` (`CreateEmployee`, `EditEmployee`, `TransferEmployeeToTeamAction`, `VerifyTeamMembershipCommand`) y las FKs de `positions.department_id` / `analytics_employee_snapshot`.
