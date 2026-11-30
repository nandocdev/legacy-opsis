# Auditoría de Retiro de Estructuras Legacy — Fase 5

Fecha: 2026-11-29  
Rama: `feature/org-personnel-unification`

---

## 1. Resumen ejecutivo
Se auditó el esquema PostgreSQL (`pg_constraint`, `information_schema.table_constraints`) y todo `app/` para determinar qué estructuras legacy son seguras de retirar físicamente y cuáles mantienen dependencias operativas o claves foráneas activas. Se retiró físicamente `employees.organizational_unit_id` (0 filas no nulas, 0 consumidores), se migraron consumidores pendientes en `WfmModule`, `OperationsModule`, `AnalyticsModule` y `QualityModule`, y se documentaron como excepciones justificadas las estructuras con FKs operativas vigentes.

---

## 2. Estado inicial y Foreign Keys en PostgreSQL

| Tabla / Columna | Referencias / FKs activas | Filas / Uso | Clasificación | Decisión Fase 5 |
|---|---|---|---|---|
| `employees.organizational_unit_id` | FK a `organizational_units` | `0` no nulos, `0` refs en `app/` | F. Residual | **Retirada físicamente** (`2026_11_29_000013`) |
| `employees.parent_id` | `PersonnelModule` CRUD forms, `VerifyTeamMembershipCommand`, `ImportTeamWeeklyScheduleAction` | `105` no nulos | B / E | **Preservada temporalmente** (consumidores cruzados migrados; retiro tras migrar CRUD legacy de `PersonnelModule`) |
| `employees.team_id` | FK a `teams`, `QualityModule`, `ReportingModule` (`EloquentReportDataRepository`), `OperationsModule` | `106` no nulos | D / E | **Preservada temporalmente** |
| `teams` | FKs desde `weekly_team_assignments`, `approved_intraday_periods`, `temporal_assignments`, `team_members`, `analytics_employee_snapshot` | `15` filas | D. Operativa legítima | **Preservada** (agrupación operativa WFM / analítica) |
| `team_members` | FK a `teams`, `BuildDailyReportAction`, `DailyReport` | `220` filas | D / E. Histórica operativa | **Preservada** (historial operativo por fecha) |
| `directorates`, `departments` | FKs desde `positions.department_id`, `employees.department_id`, `analytics_employee_snapshot.department_id` | `1` / `6` filas | E. Histórica / Catálogo | **Preservada temporalmente** (datos consolidados en `organizational_units`) |

---

## 3. Cambios implementados por módulo
- **PersonnelModule:** migración `2026_11_29_000013_drop_organizational_unit_id_from_employees_table.php` retira físicamente `employees.organizational_unit_id`.
- **WfmModule:** `ProcessShiftSwapAction` migrado de `employees.parent_id` a `EmployeeSupervisorQueryInterface` + `EmployeeDirectoryQueryInterface`.
- **OperationsModule:** `ComparisonDashboard::getSupervisorComparison()` migrado de `Employee::where('parent_id', ...)` a `EmployeeSupervisorQueryInterface::getSubordinateIds()`; `DailyReport::resolveTeamEmployees()` integrado con `OrganizationalScopeQueryInterface` y `EmployeeOrganizationalAssignmentQueryInterface`.
- **AnalyticsModule:** `RefreshDataMartJob` eliminado acoplamiento Eloquent a `OrganizationModule\Models\Department` y `parent_id`, consumiendo `OrganizationalStructureQueryInterface`, `currentOrganizationalAssignment` y `currentSupervisor`.
- **QualityModule:** `BuildQualityDashboardAction` soporta filtro `organizational_unit_id` vía `EmployeeOrganizationalAssignmentQueryInterface`.
