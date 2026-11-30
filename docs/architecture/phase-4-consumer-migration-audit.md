# Auditoría de Migración de Consumidores — Fase 4

Fecha: 2026-11-29  
Rama: `feature/org-f4-module-integration` (desde `feature/org-personnel-unification`)  
Baseline de pruebas (`WfmModule`, `OperationsModule`, `ReportingModule`, `ConnectModule`, `ScheduleModule`): `252 passed (759 assertions), 17 failed` (fallos preexistentes).

---

## 1. Inventario de Consumidores Legacy

| Módulo | Archivo | Tipo | Referencia legacy | Clasificación | Riesgo | Contrato destino | Estado |
|---|---|---|---|---|---|---|---|
| PersonnelModule | `Policies/EmployeePolicy.php` | Policy | `scopeForUser()` usa `hasRole` + `getAllSubordinateIds()` sin `OrganizationalScopeQueryInterface` | Autorización (C) | Alto | `OrganizationalScopeQueryInterface` + `EmployeeSupervisorQueryInterface` | En migración |
| WfmModule | `Livewire/MyTeam.php` | Livewire | `Team::`, `getManagedTeamIds()`, `team_id` | Personal / Autorización (B/C) | Alto | `EmployeeDirectoryQueryInterface`, `EmployeeSupervisorQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| WfmModule | `Livewire/PlanningWorkspace.php` | Livewire | `Team::`, `employees.team_id` | Operativa / Autorización (D/C) | Alto | `OrganizationalScopeQueryInterface`, `EmployeeDirectoryQueryInterface` | Pendiente |
| WfmModule | `Livewire/WeeklyPlanningTeams.php` | Livewire | `Team::with('supervisor')` | Operativa / Autorización (D/C) | Medio | `OrganizationalScopeQueryInterface` | Pendiente |
| WfmModule | `Livewire/TeamDashboard.php` | Livewire | `Team::`, `getManagedTeamIds()` | Operativa / Autorización (D/C) | Medio | `EmployeeDirectoryQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| WfmModule | `Livewire/RequestManager.php` | Livewire | `Team::`, `employees.team_id` | Personal / Autorización (B/C) | Alto | `EmployeeSupervisorQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| WfmModule | `Livewire/ManageScheduleExceptions.php` | Livewire | `Team::`, `getManagedTeamIds()` | Personal / Autorización (B/C) | Medio | `OrganizationalScopeQueryInterface` | Pendiente |
| WfmModule | `Livewire/ManageIntradayActivities.php` | Livewire | `Team::`, `team_id` | Operativa (D) | Medio | Preservar operativa + scope | Pendiente |
| WfmModule | `Models/WeeklyTeamAssignment.php` | Model | `team_id` | Operativa legítima (D) | Bajo | Preservar agrupación operativa | Documentado |
| OperationsModule | `Actions/BuildDailyReportAction.php` | Action | `join('teams', ...)` sobre `team_members` | Personal / Histórica (B/D) | Alto | `EmployeeOrganizationalAssignmentQueryInterface`, `OrganizationalStructureQueryInterface` | Pendiente |
| OperationsModule | `Livewire/TeamPerformanceSummary.php` | Livewire | `Team::`, `getManagedTeamIds()` | Organizacional / Autorización (A/C) | Alto | `OrganizationalScopeQueryInterface`, `EmployeeDirectoryQueryInterface` | Pendiente |
| OperationsModule | `Livewire/ControlTower/ControlTowerDashboard.php` | Livewire | `Team::`, `hasCoordinatorRights()` | Autorización / Operativa (C/D) | Medio | `OrganizationalScopeQueryInterface` | Pendiente |
| OperationsModule | `Livewire/DailyReport.php` | Livewire | `Team::`, `teams.supervisor_id` | Personal / Autorización (B/C) | Medio | `OrganizationalScopeQueryInterface`, `EmployeeSupervisorQueryInterface` | Pendiente |
| OperationsModule | `Livewire/RealtimeMonitoring.php` | Livewire | `Team::`, `Position::`, `getManagedTeamIds()` | Personal / Autorización (B/C) | Medio | `PositionCatalogQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| ReportingModule | `Policies/ReportPolicy.php` | Policy | `employees.team_id !== null` | Autorización (C) | Alto | `OrganizationalScopeQueryInterface` | Pendiente |
| ReportingModule | `Livewire/ReportGenerator.php` | Livewire | `Team::active()` | Organizacional / Autorización (A/C) | Alto | `OrganizationalStructureQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| ReportingModule | `Repositories/EloquentReportDataRepository.php` | Repository | `join('teams', ...)` sobre `employees.team_id` | Personal / Organizacional (A/B) | Alto | `EmployeeDirectoryQueryInterface`, `OrganizationalStructureQueryInterface`, `OrganizationalScopeQueryInterface` | Pendiente |
| ConnectModule | `Actions/SyncTeamsWithCiscoAction.php` (Personnel) / `Jobs/CiscoSync.php` | Action / Job | `teams.cisco_team_id` sin tabla de mapping en Connect | Integración externa (D) | Alto | `connect_organizational_unit_mappings` + `OrganizationalUnitLookupInterface` | Pendiente |
| AnalyticsModule | `Models/EmployeeSnapshot.php`, `Jobs/RefreshDataMartJob.php` | Model / Job | `Department`, `Position` | Analítica histórica | Medio | Documentado para retiro en Fase 5 | Fuera de alcance inmediato |
| QualityModule | `Actions/Dashboard/BuildQualityDashboardAction.php`, `Services/QualityAccessService.php` | Action / Service | `Team::`, `team_id` | Calidad | Medio | Documentado para Fase 5 | Fuera de alcance inmediato |

---

## 2. Tablas y Columnas Legacy — Estrategia de Transición

- **No eliminar físicamente en Fase 4** mientras `WfmModule` (`weekly_team_assignments`) y `OperationsModule`/`ReportingModule` mantengan compatibilidad operativa con `teams` y `team_members`.
- **Eliminar dependencias funcionales** de `employees.parent_id`, `employees.department_id`, `employees.organizational_unit_id`, `teams.supervisor_id` y `teams` (como estructura organizacional) en todos los consumidores migrados.
- **Preservar** `teams` y `team_members` únicamente donde representen agrupaciones operativas temporales/funcionales legítimas (`weekly_team_assignments`), desacopladas de la estructura organizacional institucional.
