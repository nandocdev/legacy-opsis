# Fase 4 — Wave 0: Auditoría de consumidores legacy (solo lectura)

**Fecha:** 2026-11-30 · **Rama:** `feature/org-f8-reporting-analytics` · **Base:** `062fd30` (presente, árbol limpio)
**Modo:** auditoría y planificación. Cero cambios de código, esquema, datos, roles o permisos.
**Método:** inventario exhaustivo por grep de señales legacy (`team_id`, `Team::`, `TeamMember/team_members`, `currentTeamMember`, `teams.supervisor_id`, `parent_id`, `getManagedTeamIds/getAllSubordinateIds`, `teamScopeId`, `viewAll`, `allowsAll`, imports Eloquent cross-module, `DB::table/select` crudos) + lectura de interfaces y policies. F5.0–F5.3.2 no se reabren; lo ya corregido (D1/D2/D3/D4, C1/C3/C5) se excluye del inventario salvo como contexto.

---

## A. Resumen ejecutivo

- **Archivos con señales legacy:** ~70 (WFM ~26, Operations ~23, Reporting 6, Quality ~20). F5.x ya migró el scoping de ~25 componentes (Wfm/OperationsScopeService, QualityAccessService dual, ReportPolicy dual, DataExplorer).
- **Distribución semántica (estimación por archivo):** organizacional ~12 · operativa ~30 · temporal ~15 · mixta ~20 · legacy-sin-equivalencia ~15. (Un archivo puede portar varias; el inventario §B las separa por uso.)
- **Dependencias organizacionales reales pendientes:** notificaciones WFM (`manager`/`team.supervisor`), `TemporalAssignment` jerárquico, SQL crudo de import WFM, `DailyReport` scope paralelo, widgets Control Tower sin scope, `OperationalDashboardService` SQL sin scope, repositorios Reporting por `team_id` actual, UI sin filtro unidad (Report/Intelligence), scopes Quality por equipo (`Calibration/Coaching`), `ReportPolicy.viewAll/viewTeam/teamScopeId` (ya asignado a F5.4), `EmployeePolicy::isInSameTeam` residual.
- **Dependencias operativas legítimas (NO migrar):** turnos/slots por equipo (WeeklyTeamAssignment, ApprovedIntradayPeriod, TemporalAssignment.team_id), métricas por `dim_team_id`/cola Cisco, membership `team_members` como filtro de turno, conteos y displays `team.name`.
- **Riesgos críticos:** R1 conversión team→unidad, R2 pérdida de acceso, R3 ampliación accidental, R7 dashboards sin scope con PII (Control Tower widgets, OperationalDashboardService).

---

## B. Inventario completo

Campos: ID · Archivo · Clase/método · Tipo · Dependencia legacy · Semántica · Contrato aplicable · Brecha · Riesgo · Onda.

### B.1 WfmModule (Wave 1)

| ID | Archivo | Clase/método | Tipo | Dependencia legacy | Sem | Contrato | Brecha | Riesgo | Onda |
|---|---|---|---|---|---|---|---|---|---|
| W-01 | `Livewire/ManageIntradayActivities.php:274,298-359` | coordinatorTeamId/options/render | Livewire | `employee->team_id`, `Team::whereHas(members)`, `ApprovedIntradayPeriod.team_id` | Mixta | WfmScopeService (ya usado) + Directory | Ninguna (scoping OK; atribución slot = operativa) | Medio | W1-verificar |
| W-02 | `Actions/ImportTeamWeeklyScheduleAction.php:73-75,132-156` | execute | Action | `TeamMember::value(team_id) ?? employee.team_id`; **SQL crudo** `teams(supervisor_id)`→`employees(user_id)` + join positions/supervisors/`employees.team_id` | Legacy-sEq | SupervisorQuery + Directory + Responsibility | Reescribir resolución de coordinadores con contratos | Alto | W1 |
| W-03 | `Actions/ProcessShiftSwapAction.php:154-163` | execute | Action | `getCurrentSupervisor` + `findById` con fallback `?? team?->supervisor_id` | Mixta | SupervisorQuery (ya primario) | Eliminar fallback tras validar cobertura | Medio | W1 |
| W-04 | `Actions/AssignIntradayActivityAction.php:116-120` | execute | Action | `TeamMember::exists(team_id) \|\| employee->getTeamId()` | Operativa | Ninguno (pertenencia slot) | No migrar | Bajo | — |
| W-05 | `Models/TemporalAssignment.php:19-20,42,47,64,80` | fillable/relations/helpers | Model | `team_id→Team`, `supervisor_id→User`, `subordinateIdsFor/supervisorIdsFor` | Temporal | SupervisorQuery (historia) + Structure | Mapear jerarquía fechada a contratos con fecha | Medio | W1 |
| W-06 | `Models/WeeklyTeamAssignment.php:13` + `Actions/AssignTeamWeeklyScheduleAction.php` + `Import...:167` | modelo/acciones | Model/Action | `team_id` colectivo de turno, `$team->users()` | Operativa | Ninguno | No migrar | Bajo | — |
| W-07 | `Models/ApprovedIntradayPeriod.php:24,43` + Create/Update actions | modelo/acciones | Model/Action | `team_id→Team` bloque autorizado | Operativa | Ninguno (scope ya por servicio) | No migrar | Bajo | — |
| W-08 | `Livewire/PlanningWorkspace.php:111-165,367-399` | teamIds/render | Livewire | `Team::active`, join `teams ON employees.team_id`, `currentTeamMember(team_id)` + scope service | Mixta | WfmScopeService (ya) | Revisar join `employees.team_id` → membership/scope ids | Medio | W1 |
| W-09 | `Livewire/WeeklyPlanningTeams.php:55-58,116-127` + `TeamWeeklyPlanning.php:88-268` | equipos/turnos | Livewire | `Team::with(supervisor)`, `$team->members()`, `$team->users()` + scope gates | Operativa+scope | WfmScopeService (ya) | Ninguna | Bajo | — |
| W-10 | `Livewire/SwapManagement.php:191-371`, `WfmSwapApprovals.php:275-322` | filtros/aprobaciones | Livewire | `currentTeamMember(team_id)` + `Team::active` + scope service | Operativa+scope | WfmScopeService (ya) | Ninguna | Bajo | — |
| W-11 | `Livewire/RequestManager.php:257-505`, `Services/MyDayService.php:141,429`, `Repositories/EloquentDashboardScheduleQueries.php:123` | bandejas/display | Varios | `employee->team?->name` etiqueta | Operativa-display | Directory (opcional) | Ninguna | Bajo | — |
| W-12 | `Listeners/SendLeaveRequestNotification.php:67-68`, `SendShiftSwapNotification.php:69,229-234`, `NotifyShiftSwapApproved/Revoked`, `SwapManagement:370`, `SwapRequestHistory:150` | notificaciones | Listener/Livewire | `$employee->manager ?? $employee->team?->supervisor`, `notifyCoordinator(...->manager)` | Organizacional | SupervisorQuery + Directory | Sustituir cadena manager/team.supervisor | Alto | W1 |
| W-13 | `Livewire/ManageScheduleExceptions.php:191-192`, `LeaveManagement.php:279-280`, `LeaveRequestHistory.php:58-59` | PDF formal | Livewire | `manager?->full_name`, `team?->name` | Organizacional | SupervisorQuery + Directory/UnitLookup | Atribución formal del documento | Medio | W1 |
| W-14 | `Policies/SchedulePolicy.php:43` (+ 10 policies con `User` typehint) | policy | Policy | `$user->employee?->hasCoordinatorRights()` | Mixta | Scope/permiso existente | Evaluar vs `schedules.*` + scope | Medio | W1 |
| W-15 | `Livewire/MyTeam.php`, `RequestManager.php`, `ManagerApprovals.php`, `LeaveManagement.php`, `TeamDashboard.php`, `ManageScheduleExceptions.php`, `AssignTeamWeeklyScheduleAction.php` | varios | Varios | — (usan `WfmOrganizationalScopeService` + contratos) | Organizacional | — (ya migrado) | Ninguna | — | — |
| W-16 | `Livewire/WeeklyPlanning.php:169`, `EmployeeWeeklyPlanning.php:187` | KPI/navegación | Livewire | `Team::active()->count()`, redirect con `employee->team_id` | Operativa | Ninguno | No migrar | Bajo | — |

`getManagedTeamIds/getAllSubordinateIds/employees.parent_id`: **0 hits** en WFM. Blade solo etiquetas/PDF.

### B.2 OperationsModule (Wave 2)

| ID | Archivo | Clase/método | Tipo | Dependencia legacy | Sem | Contrato | Brecha | Riesgo | Onda |
|---|---|---|---|---|---|---|---|---|---|
| O-01 | `Livewire/DailyReport.php:247-331` | render/scope local | Livewire | `Team::pluck`, `Team::where(supervisor_id=user)`, `Employee::whereIn(team_id)`, `TeamMember::whereIn`, `pluck(supervisor_id)` — **scope paralelo propio** además del scope service | Legacy-sEq | OperationsScopeService (ya parcial) | Unificar: eliminar scope paralelo | **Crítico** | W2 |
| O-02 | `Livewire/ControlTower/TeamPerformanceWidget.php:35-41`, `NotificationCenterWidget.php:61-62`, `AdherenceHeatmapWidget.php:36-67` | widgets | Livewire | `Team::where(is_active)` todos, `Employee::whereIn(team_id)`, groupBy `employees.team_id` crudo — **sin scope** | Legacy-sEq | OperationsScopeService | Aplicar scope o denegar | **Crítico** | W2 |
| O-03 | `Services/OperationalDashboardService.php:41-337` | 6× `DB::select` | Service | SQL crudo `call_records/agent_call_performance/agent_state_transitions/weekly_schedule_assignments`, `LEFT JOIN teams ON e.team_id`, **cero scope** | Legacy-sEq | ScopeService + Directory | Añadir filtro empleados visibles o marcar global-autorizado | **Crítico** | W2 |
| O-04 | `Livewire/PerformanceScorecard.php:186-187` | render | Livewire | `Team::all()` si power-user (sin filtro unidad) | Legacy-sEq | ScopeService | Acotar `Team::all()` al scope | Alto | W2 |
| O-05 | `Livewire/TeamPerformanceSummary.php:74-249` | mount/render | Livewire | `currentTeamMember→team_id ?? team_id`, `Team::whereIn(managedIds)` + scope service | Mixta | ScopeService (ya parcial) | Eliminar fallback `team_id` | Medio | W2 |
| O-06 | `Livewire/ControlTower/ControlTowerDashboard.php:107-144` | mount/render | Livewire | dropdown `Team::where(is_active)` todos + scope service para filas | Mixta | ScopeService | Acotar dropdown al scope | Medio | W2 |
| O-07 | `Livewire/ComparisonDashboard.php:150,202-229` | supervisorOptions/agentMetrics | Livewire | `orWhereHas(team.supervisor_id=id)`, `whereHas(employee.team_id)`, `employee?.team_id` + scope C1 | Mixta | Responsibility + SupervisorQuery | Supervisor por responsabilidad, no por team | Medio | W2 |
| O-08 | `Actions/BuildDailyReportAction.php:155,494-503` | resolveTeamNames/display | Action | `TeamMember` join histórico `joined_at/left_at`, `employee->team` display | Temporal | AssignmentQuery (activeAt) | Cambiar puente team→unidad histórica donde sea organizacional | Medio | W2 |
| O-09 | `Repositories/EloquentAgentPerformanceRepository.php:123-128` | getTeamCallRecords | Repository | join `team_members` por `team_id` | Operativa | Ninguno | No migrar (Cisco por equipo) | Bajo | — |
| O-10 | `Livewire/KpiDashboard.php:56-67`, `AdvancedProductivityDashboard.php:45-71`, `IntradayAvailability.php:47-83`, `Dashboard.php:72-147` | renders | Livewire | `dim_team_id`/`currentTeamMember(team_id)` + scope service | Operativa+scope | ScopeService (ya) | Ninguna | Bajo | — |
| O-11 | `Alerts/Evaluators/BaseAlertEvaluator.php:85`, `Listeners/SendAdherenceAlertNotification.php:47` | alertas | Otros | `$employee?->manager ?? $employee?->team?->supervisor` | Legacy-sEq | SupervisorQuery + Directory | Sustituir cadena | Alto | W2 |
| O-12 | Sin scope (global read o team legacy): `TrendsDashboard` (DailyKpi global), `QueuePerformanceReport`, `ForecastManager`, `ShrinkageDashboard`, `SkillsHeatmap`, `CapacityDashboard/Analysis`, `StaffingAnalysis/Dashboard`, `IntervalDashboard`, `CallQuery`, `AgentPerformanceDashboard` (solo Gate), `AgentTimeline`, `ScenarioComparison`, `ReportingFrameworkIndex`, widgets restantes | varios | Livewire | Sin `scopeService/authorize` (algunos con `can()` power-user) | Mixta | ScopeService / permiso ruta | Clasificar uno a uno: global-autorizado vs scope | Alto | W2 |
| O-13 | Cross-module Eloquent `PersonnelModule\Employee/Team/TeamMember/Skill`, `AnalyticsModule\*`, `ConnectModule\*` | varios | Varios | Entidad compartida + telemetría/cola | Operativa | Directory (Employee display) | Solo display; Team operativo se queda | Bajo | — |

`OrganizationModule\Models`: **0 imports** en Operations (contratos ya). `employees.parent_id/getManagedTeamIds/getAllSubordinateIds`: 0 hits. Sin mapeo Cisco↔team/unidad.

### B.3 ReportingModule (Wave 3)

| ID | Archivo | Clase/método | Tipo | Dependencia legacy | Sem | Contrato | Brecha | Riesgo | Onda |
|---|---|---|---|---|---|---|---|---|---|
| R-01 | `Repositories/EloquentReportDataRepository.php` (absentismo, tardanzas, leaves, vacaciones, asistencia, excepciones, intraday, agent/team performance, ranking) | ~15 métodos | Repository | `where employees.team_id = teamId` / `whereHas employee.team_id` / `join teams ON employees.team_id` + `DB::raw`, joins cross-module | Temporal | AssignmentQuery as-of / HistoricalUnitAttribution | Filtro team actual sobre hechos históricos; UI no expone unidad | Alto | W3 |
| R-02 | `Policies/ReportPolicy.php:38-56,103-114` | viewAll/viewTeam/teamScopeId | Policy | roles + `employee->team_id` como scope | Organizacional | ScopeQuery (ya parcial) | Retiro ya asignado a **F5.4** | Alto | F5.4 |
| R-03 | `Livewire/ReportGenerator.php:155-230,323-337,460-507` + `Forms/ReportGeneratorForm.php` + blade | teamScope/options/buildFilters | Livewire/Form | `Employee::where(team_id)`, `Team::active`, `buildFilters` **sin `organizationalUnitId`** | Mixta | ScopeQuery + Directory | Exponer filtro unidad en UI (DTO ya lo soporta) | Medio | W3 |
| R-04 | `Actions/Export*Action` (14) + `AuthorizesReportExport` + `FetchReportDataAction` + `GeneratePdf/Xls` | exports | Action | Autorización OK; dato filtrado por team actual (hereda R-01) | Temporal | — | Se corrige con R-01 | Medio | W3 |

### B.4 QualityModule (Wave 3)

| ID | Archivo | Clase/método | Tipo | Dependencia legacy | Sem | Contrato | Brecha | Riesgo | Onda |
|---|---|---|---|---|---|---|---|---|---|
| Q-01 | `Services/QualityAccessService.php:43-96,126-134` | teamIdsFor/employeesVisibleTo/canAccessEmployee | Service | `Team::where(supervisor_id)`, `orWhereIn(team_id)`, `ownTeamId===team_id + hasAnyRole` + rama unidad histórica | Mixta | ScopeQuery + SupervisorQuery | Migrar ramas team → scope/subárbol (conservar owner/evaluador) | Alto | W3 |
| Q-02 | `Repositories/EloquentEvaluationRepository.php:70-72`, `CoachingRepository.php:56-196`, `CalibrationRepository.php:80-98` | filtros/scopes | Repository | `whereHas employee.team_id`, `teamIdsFor`, roles supervisor/coordinator | Temporal/Org | ScopeQuery + Assignment as-of | Filtro/scope por unidad; calibración sin unidad | Medio | W3 |
| Q-03 | `Livewire/QualityIntelligence.php:24-50` | filtros | Livewire | solo `teamFilter`; **sin `unitFilter`** (DTO/acciones ya soportan `unitId`) | Legacy-sEq | — (ya disponible) | Añadir filtro unidad en UI | Medio | W3 |
| Q-04 | `Livewire/EvaluationIndex.php:153,172`, `CoachingIndex.php:74,95` | filtros/dropdowns | Livewire | `team_id` + `Team::orderBy` todos | Temporal | ScopeService-equivalente + Directory | Acotar dropdowns al scope | Medio | W3 |
| Q-05 | `Actions/.../AnalyzeCoachingEffectivenessAction.php:49`, `DetectRecurringFindingsAction.php:187-192`, `BuildQualityDashboardAction` team branches, `AnalyzeQualityTrendsAction.compareByTeam` | agregados team | Action | equipo **actual** (documentado como operativo en F5.3.1) | Operativa | Ninguno | No migrar; etiquetar UI | Bajo | — |
| Q-06 | `Livewire/QualityDashboard.php:47-48` | filtros | Livewire | expone team + unidad | Mixta | — (referencia) | Ninguna | — | — |

`TeamMember/parent_id/teamScopeId`: 0 hits en Quality. `scopeVisibleTo` vive en modelo/repos, no en Policy.

---

## C. Matriz de contratos

| Contrato | Métodos clave | Cobertura para el inventario | Brecha |
|---|---|---|---|
| `OrganizationalScopeQueryInterface` | getUserScopes, getAccessibleUnitIds, hasAccessToUnit, hasGlobalAccess, resolveContext (+globalPermission, +asOfDate) | Completa para scoping (O-01/O-02/O-04/O-12, W-15, R-02 parcial, Q-01 parcial) | Ninguna funcional; falta adopción (O-12, Q-02) |
| `OrganizationalStructureQueryInterface` | getTree, getUnit, getDescendantIds, getAncestorIds | Parcial | Sin lookup masivo por ids, sin ruta etiquetada, sin unidades-por-empleado (cubierto por otros contratos) |
| `EmployeeDirectoryQueryInterface` | search/findById/getActiveByOrganizationalUnit/searchScoped/findScoped | Parcial | **Sin membresía histórica as-of** (W-08, R-01, O-08 la necesitan); `getActiveByOrganizationalUnit` = solo vigentes |
| `EmployeeOrganizationalAssignmentQueryInterface` | getCurrentAssignment, getAssignmentHistory, getEmployeeIdsByUnit, countBy, hasActive | Parcial | **Sin variante as-of-date / rango** (Operations la implementó con modelo directo; Quality con query propia). Extensión mínima justificada |
| `EmployeeSupervisorQueryInterface` | getCurrentSupervisor, getSubordinateIds, getSubtreeIds, getSupervisorHistory | Completa | Ninguna (W-03/W-12/O-11/Q-01 la usarían) |
| `OrganizationalUnitLookupInterface` | findById/Code, existsActive | Completa | Ninguna |
| `OrganizationalUnitResponsibilityQueryInterface` | getCurrentResponsible(s), History, getUnitsByResponsibleEmployee, getUnitsWithoutResponsible | Completa | Ninguna (O-07, W-02) |
| `PositionCatalogQueryInterface` | getAll, findById/Code | No aplicable | Ninguna |

**Propuesta de extensión mínima (no implementar en Wave 0):** `getEmployeeIdsByUnit(int $unitId, bool $onlyActive, ?string $asOfDate = null)` o `getEmployeeIdsByUnitAt()` + reutilización de `HistoricalUnitAttributionQuery` como implementación compartida si otro módulo la necesita. Sin nuevos contratos.

---

## D. Pendientes de autorización

- **Permisos `organizational_scopes.viewAny/manage`:** existen en catálogo (`seeders:36-37`, dentro de `$allPermissions` → solo roles `admin` y `wfm`). `UserOrganizationalScopePolicy` los exige con OR-fallback a `users.view/roles.view` (ver) y `users.edit/roles.edit` (gestionar) — coherente con mínimo privilegio delegado a administración de usuarios. **Propuesta (sin ejecutar):** conceder `viewAny` a `director`/`chief` (lectura de cobertura, sin gestión); `manage` permanece en `admin` (+ `wfm` sistémico a revisar). Requiere decisión de autorización.
- **`EmployeePolicy::scopeForUser()` (:139-177):** ya migrado a contratos (`resolveContext('employees.view.all')`, denegación por defecto, `allowsAll`, subárbol + `currentOrganizationalAssignment`). **Residual:** `isInSameTeam()` (:179+, `team_id` vs `team_id`) aún usado por `view/update` — clasificar como fallback operativo pendiente, no como scope.
- **Consumidores de `scopeForUser`:** `ListEmployees`, `ExportEmployeesAction` (Personnel) + **`CommunicationsModule\Models\Notification/Mention`** (dependencia cross-módulo fuera de las 4 ondas — registrar como dependiente de Wave 1/contrato Directory).
- **Rutas Operations sin `can:`** (O-12): solo `operations.explorer` tiene middleware de permiso; el resto confía en scope interno o nada. Decisión de autorización pendiente por pantalla (alcance Wave 2).

---

## E. Riesgos (probabilidad × impacto → severidad, con evidencia)

| # | Riesgo | Prob | Imp | Sev | Evidencia | Mitigación |
|---|---|---|---|---|---|---|
| R1 | Convertir Team operativo en OrganizationalUnit | M | A | **Alta** | W-06/W-07, O-09/O-10, Q-05 (turnos/métricas por equipo) | Regla: team nunca es unidad; métricas team se conservan; revisión semántica por consumidor (§B) |
| R2 | Pérdida de acceso por cambio de scope | M | A | **Alta** | O-01/O-02/O-04 (scopes paralelos/ausentes), Q-01 ramas team | Tests de alcance por rol antes/después; `allowsAll` intacto; despliegue por onda con regresión |
| R3 | Ampliación accidental de acceso | M | A | **Alta** | O-02/O-03/O-12 (lecturas globales), Q-04 dropdowns | Negar por defecto; intersectar IDs cliente vs scope (patrón C1); auditoría de diff por onda |
| R4 | Atribución histórica incorrecta | M | A | **Alta** | R-01 (team actual sobre hechos), W-13 (PDF formal), Q-02 | `activeAt`/rango `[)`; reconciliación base↔tendencias↔dashboard (patrón F5.3.1) |
| R5 | N+1 al sustituir Eloquent por contratos | A | M | Media | W-11/W-13 (etiquetas por fila), O-10 (lookups blade) | Bulk (pluck/map), `getEmployeeIdsByUnit` por lote, caché de unidades; `with()` donde siga Eloquent |
| R6 | Consultas masivas repetidas a contratos | M | M | Media | O-03 (6 SQL), dashboards por widget | Un solo `resolveContext` por request; pasar ids, no re-resolver por widget |
| R7 | Romper exportaciones | M | A | **Alta** | R-04 (14 actions), O-03, DataExplorer (ya cubierto) | Tests vista↔CSV consistentes (patrón F5.3.1-F/E) por exportación migrada |
| R8 | Cambiar comportamiento de dashboards | A | M | Media | O-10/O-12, Q-06 | Congelar agregados operativos; comparar snapshots de resultados pre/post en tests |
| R9 | Duplicar lógica de autorización | M | M | Media | O-01 (scope paralelo), Q-01 vs Policy vs repos | Un solo servicio de scope por módulo; policy delega en servicio |
| R10 | Acoplamiento entre módulos | M | M | Media | Imports Eloquent cross-module (~60 archivos Quality, ~20 WFM) | Contratos + DTOs; prohibir nuevos imports de modelos ajenos |
| R11 | Cambiar semántica de métricas operativas | M | A | **Alta** | O-09/O-10 (`dim_team_id`), Q-05 | Etiquetar dimensión (equipo vs unidad); no redefinir `dim_team_id` |
| R12 | Migrar sin DTO adecuado | B | M | Baja | R-03/Q-03 (UI sin unidad aunque DTO la soporta) | Exponer `unitId` en forms antes de cambiar consultas |

---

## F. Plan por ondas

### Wave 1 — WfmModule
**Objetivo:** eliminar atribución organizacional legacy sin tocar turnos/equipos operativos.
**Candidatos:** W-02 (SQL coordinadores) → W-12 (notificaciones manager/supervisor) → W-05 (jerarquía TemporalAssignment) → W-13 (PDF formal) → W-03 (quitar fallback) → W-14 (policy) → W-08 (join team) → W-01 (verificación).
**Contratos:** SupervisorQuery, Directory, Responsibility, Structure, Assignment(as-of si se extiende).
**Brechas:** resolución de coordinador por unidad; jerarquía fechada con contratos.
**Pruebas:** existentes (RequestManager/MyTeam/ManagerApprovals fallan preexistentes — fijar baseline) + nuevas de notificación/alcance + regresión WFM.
**Aceptación:** cero `Team::`/`DB::table(teams)` fuera de contexto operativo; notificaciones resueltas por contrato; 0 fallos nuevos.
**Riesgos:** R2/R3/R4. **Orden:** lecturas (W-11/W-16 intactas) → notificaciones → jerarquía → policies.

### Wave 2 — OperationsModule
**Objetivo:** unificar scopes y separar métricas operativas de organizacionales.
**Candidatos:** O-01 (scope paralelo) → O-02 (widgets sin scope) → O-03 (SQL sin scope) → O-04/O-06/O-07 (acotar teams/supervisores) → O-11 (alertas) → O-12 (clasificar c/u) → O-05/O-08 (fallbacks).
**Contratos:** OperationsScopeService (único), ScopeQuery, Assignment as-of, Responsibility.
**Brechas:** decisión global-autorizado vs scope por pantalla (O-12); mapeo cola↔unidad inexistente (no crear).
**Pruebas:** F52 + F53 DataExplorer + nuevas por widget (vista vacía sin scope, 403 export) + regresión Operations.
**Aceptación:** ningún Livewire con PII sin scope; exports con 403/alcance; métricas team intactas.
**Riesgos:** R2/R3/R7/R11. **Orden:** PII primero (O-02/O-03/O-04) → paralelismos (O-01) → clasificación O-12 → pulido.

### Wave 3 — ReportingModule + QualityModule
**Objetivo:** filtros unidad en UI + atribución histórica donde sea organizacional; conservar team operativo.
**Candidatos:** R-03/Q-03 (UI unidad) → R-01 (repo as-of) → Q-01/Q-02/Q-04 (scopes) → R-04 (exports heredan) → Q-06 referencia.
**Contratos:** Assignment as-of (extensión §C), Directory, ScopeQuery; R-02 (`viewAll/teamScopeId`) lo hace **F5.4**, Wave 3 lo consume.
**Brechas:** extensión as-of; `unitId` en forms/blades.
**Pruebas:** F53 + nuevas transferido/export consistencia + regresión Reporting/Quality.
**Aceptación:** filtro unidad visible donde el repo lo soporta; hechos históricos por unidad vigente; team operativo etiquetado.
**Riesgos:** R4/R7/R12. **Orden:** UI dual → repositorio → scopes → exports. **Dependencia:** F5.4 (permisos Reporting).

---

## G. Baseline (PostgreSQL `opsis_legacy_testing`, sin cambios)

| Suite | Resultado |
|---|---|
| WfmModule | 88 passed + **17 failed preexistentes** (RequestManager 5, TeamDashboard 3, MyTeam 2, ManagerApprovals 2, LeaveManagement 2, +3 singulares) |
| OperationsModule | 67 passed + 1 flake (`RealtimeMonitoring`, pasa aislado) |
| ReportingModule | 68 passed, 152 assertions |
| QualityModule | 212 passed + 4 preexistentes (sampling/selection) |
| Migraciones dev | 149 Ran, 0 Pending · contratos §C verificados en código |

---

## H. Decisiones pendientes

**Técnicas:** extender `EmployeeOrganizationalAssignmentQueryInterface` con as-of (propuesto §C) · reutilizar `HistoricalUnitAttributionQuery` cross-módulo o duplicar patrón · `isInSameTeam` se conserva como fallback operativo o se retira.
**Funcionales:** qué pantallas O-12 son global-autorizadas · `TemporalAssignment.supervisor_id` (User) vs responsable de unidad · PDF W-13 con unidad histórica o vigente · `Team::all()` en PerformanceScorecard: ¿global legítimo?
**Autorización:** conceder `organizational_scopes.viewAny` a director/chief · middleware `can:` por pantalla Operations (O-12) · `wfm` con `$allPermissions` (revisar alcance).
**Alcance:** Communications Notification/Mention dentro de Wave 1 · `fact_forecast/staffing` fuera (deuda F5.3.2) · F5.4 dueño de `viewAll/teamScopeId` — Wave 3 lo consume, no lo reimplementa.
