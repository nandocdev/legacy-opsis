# Auditoría Previa Fase 3 — OperationsModule y ConnectModule

**Rama:** `feature/org-f7-operations-connect` (desde `feature/org-f6-wfm-integration`)  
**Alcance:** `app/Modules/OperationsModule/` y `app/Modules/ConnectModule/` (más invocaciones desde `CiscoSync` a `PersonnelModule\Actions\SyncEmployeeDataWithCiscoAction`).  
**Estado:** Auditoría de solo lectura previa a cambios de Fase 3.

---

## 0. Baseline PostgreSQL (F3.0)

- **Configuración de pruebas (`phpunit.xml`):** `DB_CONNECTION=pgsql`, `DB_DATABASE=opsis_legacy_testing`.
- **SQLite:** 0 suites usando SQLite (`tests/Feature/Employees/EmploymentIndexesTest.php:15` solo contiene un guard defensivo).
- **Ejecución baseline (`tests/Feature/Modules/Operations`, `OperationsModule`, `ConnectModule`, `CiscoSyncCommandTest`):**
  - Resultado: **`95 passed, 2 failed (332 assertions)`** en `13.71s`.
  - Fallos preexistentes documentados:
    1. `tests/Feature/Modules/OperationsModule/RealtimeMonitoringOrganizationalTest.php:106` (`assertSee('Diego RealtimeB')`).
    2. `tests/Feature/Modules/ConnectModule/SyncFinesseAgentStatesActionTest.php:94` (`QueueFake`: `CiscoSync` no despachado).

---

## 1. Resumen de Búsqueda Exhaustiva

- **`employees.department_id` / `department_id`:** 0 coincidencias en `OperationsModule` y `ConnectModule`.
- **`employees.parent_id` / `parent_id`:** 0 coincidencias en `OperationsModule` y `ConnectModule`.
- **`employees.organizational_unit_id`:** 0 coincidencias (la adscripción vive en `employee_organizational_assignments`).
- **Hallazgos activos:** concentrados en `employees.team_id`, `teams.supervisor_id`, `getManagedTeamIds()`, `getAllSubordinateIds()`, `dim_team_id`, `team_members` y desconexión de `connect_organizational_unit_mappings`.

---

## 2. Inventario y Clasificación — `OperationsModule`

| Archivo / Línea | Símbolo / Referencia | Clasificación | Diagnóstico |
| :--- | :--- | :--- | :--- |
| `Livewire/RealtimeMonitoring.php` | `WfmOrganizationalScopeService`, contratos `Organization` / `Personnel` / `Core` | **Autorización / Adscripción (OK)** | Ya migrado a contratos oficiales (`organizational_unit_id`). |
| `Livewire/Dashboard.php:126` | `Employee::whereIn('team_id', $teamIds)` + `resolveEmployeeIds()` sin scope | **Dependencia legacy + Autorización** | Lee `employees.team_id` y expone todos los empleados activos sin `OrganizationalScopeQueryInterface`. |
| `Livewire/ControlTower/ControlTowerDashboard.php:128` | `Employee::where('team_id', $this->teamId)` + sin scope | **Dependencia legacy + Autorización** | Filtra por `employees.team_id` y carece de scope organizacional para roles no globales. |
| `Livewire/ControlTower/TeamPerformanceWidget.php:41` | `Employee::whereIn('team_id', $teamIds)` | **Dependencia legacy** | Agrupa por `teams` usando `employees.team_id` en lugar de `team_members` / `organizational_units`. |
| `Livewire/ControlTower/AdherenceHeatmapWidget.php:45-70` | `employees.team_id` (`whereIn`, `groupBy`, `orderBy`) | **Dependencia legacy** | Agrupa mapa de calor por `employees.team_id` sin scope organizacional. |
| `Livewire/ControlTower/NotificationCenterWidget.php:62` | `Employee::where('team_id', $team->id)` | **Dependencia legacy** | Recorre todos los `Team` activos usando `employees.team_id`. |
| `Livewire/TeamPerformanceSummary.php:65,72-73,116,133,238-240` | `getManagedTeamIds()`, `employees.team_id`, `$team->organizational_unit_id` | **Autorización + Dependencia legacy** | Ignora `$context->accessibleUnitIds`, usa `employees.team_id` y lee columna inexistente `teams.organizational_unit_id`. |
| `Livewire/PerformanceScorecard.php:130,176` | `getManagedTeamIds()`, `employees.team_id` | **Autorización + Dependencia legacy** | Deriva alcance desde `Team` y `employees.team_id` en lugar de `OrganizationalScopeQueryInterface` / `EmployeeSupervisorQueryInterface`. |
| `Livewire/IntradayAvailability.php:39,70` | `employees.team_id` | **Autorización + Dependencia legacy** | Sin scope organizacional; filtra y agrupa por `employees.team_id`. |
| `Livewire/ComparisonDashboard.php:68,138,144-165,254-264` | `teams.supervisor_id = employees.id`, `dim_team_id`, `employees.team_id` | **Autorización + Dato histórico + Dependencia legacy** | Confunde `teams.supervisor_id` (`users.id`) con `employees.id`; usa `employees.team_id` actual y `daily_kpis.dim_team_id` sin scope organizacional. |
| `Livewire/KpiDashboard.php:51,57,62` y `kpi-dashboard.blade.php:155` | `dim_team_id`, `employees.team_id` | **Dato histórico + Dependencia legacy + Autorización** | Consulta `daily_kpis.dim_team_id` y `employees.team_id` sin `OrganizationalScopeQueryInterface`. |
| `Livewire/AdvancedProductivityDashboard.php:32` | `where('team_id', $this->teamId)` | **Dependencia legacy + Autorización** | Filtra por `employees.team_id` sin scope organizacional. |
| `Livewire/DailyReport.php:281,295-316` | `getManagedTeamIds()`, `employees.team_id`, `teams.supervisor_id` | **Autorización + Equipo operativo + Dependencia legacy** | Híbrido: mezcla `OrganizationalScopeQueryInterface` con `getManagedTeamIds()`, `employees.team_id` y `teams.supervisor_id`. |
| `Actions/BuildDailyReportAction.php:485-503` | `team_members` (`joined_at`/`left_at`) + fallback `employees.team_id` | **Equipo operativo / Dato histórico (OK parcial)** | Usa correctamente `team_members` histórico para nombre de equipo operativo; mantiene fallback `employees.team_id`. |
| `Livewire/DataExplorer.php:117,136,163` | `dim_team_id` / `team_id` en `fact_*` | **Dato histórico + Autorización** | Expone tablas `fact_*` con `team_id` sin autorización/scope. |
| `Services/OperationalDashboardService.php:109` | `LEFT JOIN teams t ON e.team_id = t.id` | **Dependencia legacy** | Usa `employees.team_id` para mostrar etiqueta de equipo. |
| `Repositories/EloquentAgentPerformanceRepository.php:126` | `whereIn('employees.team_id', $teamIds)` (y typo tabla `agent_call_performances`) | **Dependencia legacy** | Filtra por `employees.team_id` y falla en SQL por typo plural. |

---

## 3. Inventario y Clasificación — `ConnectModule`

| Archivo / Línea | Símbolo / Referencia | Clasificación | Diagnóstico |
| :--- | :--- | :--- | :--- |
| `Database/Migrations/2026_11_29_000001_create_connect_organizational_unit_mappings_table.php` | `connect_organizational_unit_mappings` (`external_team_id`, `organizational_unit_id`) | **Adscripción / Mapping Cisco (OK)** | Esquema listo para mapear `external_team_id` de Cisco con `organizational_units`. |
| `Models/ConnectOrganizationalUnitMapping.php:15,17` | `organizational_unit_id`, `external_team_id` | **Adscripción / Mapping Cisco (OK)** | Modelo del catálogo de mapping. |
| `Actions/SyncCiscoTeamsWithOrganizationalUnitsAction.php:58-106` | `organizational_unit_id`, `external_team_id` | **Mapping Cisco (Sin invocador)** | Idempotente y seguro (no reactiva unidades inactivas ni borra mappings), pero **0 callers** en `app/` o `routes/`. |
| `Actions/MapCiscoTeamToOrganizationalUnitAction.php:32` | `organizational_unit_id` | **Mapping Cisco (Sin invocador)** | Permite asociar/desasociar `external_team_id` a `organizational_unit_id`, sin interfaz/caller conectado. |
| `Jobs/CiscoSync.php:69,84` y `Console/Commands/CiscoSyncCommand.php:35,46` | Invocan `PersonnelModule\Actions\SyncEmployeeDataWithCiscoAction` | **Dependencia legacy** | Siguen ejecutando sync legacy que escribe directo en `employees.team_id` (`SyncEmployeeDataWithCiscoAction:105-108`) sin actualizar `team_members` ni `connect_organizational_unit_mappings`. |
| `Actions/GetGeneralDashboardDataAction.php:70` | `$employee->getAllSubordinateIds()` | **Supervisión directa (OK semántico, deuda contrato)** | Usa método de modelo Eloquent en lugar de `EmployeeSupervisorQueryInterface` / `OrganizationalScopeQueryInterface`. |

---

## 4. Plan de Migración (Fase 3)

### Paso 2 — `OperationsModule`
1. **Servicio compartido de alcance operativo (`OperationsOrganizationalScopeService`):**
   - Reutilizar `OrganizationalScopeQueryInterface`, `EmployeeOrganizationalAssignmentQueryInterface`, `EmployeeSupervisorQueryInterface` y `OrganizationalUnitLookupInterface` para resolver:
     - `allowsAll()` (acceso global explícito),
     - `visibleEmployeeIds($userId, $employeeId, $globalPermission)` (con soporte temporal `asOfDate` usando `EmployeeOrganizationalAssignment::activeAt($date)`),
     - `visibleUnits($userId, $employeeId, $globalPermission)`,
     - `visibleOperationalTeamIds(...)` vía `team_members` activos (`is_active = true`).
2. **Migrar Dashboards y Consultas Prioritarias:**
   - `Dashboard` y `ControlTower/*` (`ControlTowerDashboard`, `TeamPerformanceWidget`, `AdherenceHeatmapWidget`, `NotificationCenterWidget`): autorización y scoping organizacional + resolución de equipos operativos vía `team_members`.
   - `TeamPerformanceSummary`, `PerformanceScorecard`, `IntradayAvailability`, `ComparisonDashboard`, `KpiDashboard`, `AdvancedProductivityDashboard`, `DailyReport`: eliminar `getManagedTeamIds()`, `teams.supervisor_id = employees.id`, `teams.organizational_unit_id` inexistente y `employees.team_id` como filtro organizacional; aplicar `OperationsOrganizationalScopeService` con preservación histórica por fecha (`$date` / rango) sobre `employee_organizational_assignments` y `team_members`.
   - `OperationalDashboardService` y `EloquentAgentPerformanceRepository`: corregir join a `team_members` / `employee_organizational_assignments` y corregir typo `agent_call_performance` en `EloquentAgentPerformanceRepository`.

### Paso 3 — `ConnectModule`
1. **Integrar `SyncCiscoTeamsWithOrganizationalUnitsAction` en el flujo real (`CiscoSync` / `CiscoSyncCommand`):**
   - Invocar `SyncCiscoTeamsWithOrganizationalUnitsAction::execute()` durante el sync de Cisco para mantener `connect_organizational_unit_mappings` de forma idempotente (sin reactivar unidades inactivas, sin borrar mappings ante ausencia temporal, y sin modificar `employee_organizational_assignments` ni `employee_supervisors`).
2. **Desacoplar `SyncEmployeeDataWithCiscoAction`:**
   - Separar la resolución de equipo operativo (`team_members` vía `TransferEmployeeToTeamAction` o actualización de `team_members`) de la adscripción organizacional (`employee_organizational_assignments` queda intacta bajo `PersonnelModule`).
3. **Migrar `GetGeneralDashboardDataAction`:**
   - Reemplazar `$employee->getAllSubordinateIds()` por `EmployeeSupervisorQueryInterface::getSubtreeIds()` + `OrganizationalScopeQueryInterface`.
