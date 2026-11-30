# Fase 5.0 — Auditoría Transversal de Deuda y Consumidores Legacy

**Fecha:** 2026-11-30
**Rama:** `feature/org-f8-reporting-analytics` (sin cambios de rama; árbol limpio)
**Commit base:** `635bdd3` — cierre de Fase 4
**Naturaleza:** Solo auditoría y documentación. Cero cambios funcionales, cero migraciones, cero correcciones de datos.

---

## 1. Estado del repositorio y baseline

- Rama actual: `feature/org-f8-reporting-analytics`; `git status` limpio; últimos commits corresponden al cierre de Fase 4 (reporting/quality/analytics).
- Documentos revisados: `organizational-integration-roadmap.md` (§1–10), `phase-4-module-integration.md`, `phase-4-consumer-migration-audit.md`, `phase-3-operations-connect-audit.md`, `phase-5-final-consolidation.md`, ADR-002, ADR-003, ADR-004, ADR-005.
- Fases 1–4 se consideran cerradas. Esta auditoría no las reabre; solo registra deuda residual ya documentada + hallazgos nuevos verificados en código.
- **Baseline de pruebas (PostgreSQL `opsis_legacy_testing`):** `F4ReportingOrganizationalIntegrationTest + F4QualityOrganizationalIntegrationTest + F4AnalyticsOrganizationalIntegrationTest` → **8 passed, 32 assertions, 5.10s**. Sin fallos preexistentes en ese subconjunto. Suite completa pendiente para F5.5.
- **Nota de nomenclatura:** el roadmap vigente define "Fase 5" como `support-integration` y "Fase 6" como `legacy-cleanup`. La presente instrucción redefine Fase 5 como consolidación transversal. Se registra la colisión sin renombrar lo existente; ver §9.

---

## 2. Inventario de referencias legacy (conteos verificados con grep sobre `app/Modules`)

| Patrón | Total refs | Archivos clave |
|---|---|---|
| `team_id` | 299 | Reporting (`EloquentReportDataRepository`, `ReportPolicy`, `ReportGenerator`), Analytics (`RefreshDataMartJob`, `CalculateDailyKpisAction`, `DailyKpi`, `EmployeeSnapshot`), Operations (`ControlTower/*`, `ComparisonDashboard`, `DailyReport`, `OperationalDashboardService`), Quality (`BuildQualityDashboardAction`, `QualityAccessService`), Personnel (`Employee`, `Team`, DTOs), WFM (`ProcessShiftSwapAction`, `ImportTeamWeeklyScheduleAction`) |
| `department_id` | 80 | Organization (`PositionForm`, `Create/UpdatePositionAction`, `ListPositions`, `PositionDTO`), Personnel (DTOs, Requests, Observer), Analytics (`dim_department_id`, `EmployeeSnapshot`) |
| `parent_id` | 92 | Legítimos (árboles propios): `organizational_units`, `Filesystem Folder`, `Communications Comment`. Legacy: `employees.parent_id` en `VerifyTeamMembershipCommand`, `EditEmployee` (puente L219-227), DTOs `Create/UpdateEmployeeDTO` |
| `supervisor_id` | 62 | `teams.supervisor_id` (FK a `users.id`): Quality (`QualityAccessService`), Operations (`DailyReport`, `ComparisonDashboard`), Personnel (`Team`, `ManageTeamAssignments`, `EditTeam/CreateTeam`), WFM (`ProcessShiftSwapAction`, `ImportTeamWeeklyScheduleAction`). Legítimos: `employee_supervisors.supervisor_employee_id`, `TemporalAssignment.supervisor_id`, `dim_team.supervisor_id` |
| `organizational_unit_id` (nuevo, referencia) | 173 | Analytics Data Mart, Reporting `applyOrganizationalScope`, Organization positions/responsibilities |
| Imports cross-module Eloquent | — | `Employee` importado en 159 archivos, `Team` en 56; Reporting importa 4 modelos WFM + extiende `WfmModule\Reports\BaseReport`; Quality importa `CallRecord/CallQueue/Channel` (Connect) + `Employee/Team` (Personnel); Operations importa `Team/Employee` (Personnel) |

---

## 3. Clasificación de consumidores

### 3.1 LEGACY-ACTIVE (dependencia funcional de fuente legacy — migrar o justificar)

1. `ReportingModule/Repositories/EloquentReportDataRepository.php` — 13 métodos filtran/agrupan por `employees.team_id` / `e.team_id` **actual** (L58,86,152,244,271-272,317,384,433,479,688,701,736,743,782,789,863,886,896,926,973,1008,1050-1051). Mitigado parcialmente por `applyOrganizationalScope()` (EXISTS histórico L1136) + `resolveScopedFilters()` (auto-scope L1097-1104). Residual: filtro `teamId` = equipo actual, no histórico.
2. `ReportingModule/Policies/ReportPolicy.php:51,110` — `viewTeam()` y `teamScopeId()` usan `$user->employee?->team_id`. Causa raíz de los `abort(403)` históricos. `scopeFilters()` (L139-186) ya agrega unidades + subordinados, pero `teamScopeId` sigue siendo la vía legacy.
3. `ReportingModule/Livewire/ReportGenerator.php:162-198` — `applyTeamScope()` y `loadEmployeeOptions()` consultan `Employee::where('team_id', ...)`.
4. `QualityModule/Services/QualityAccessService.php:47-55,66-72,124-136` — `teamIdsFor()`, ramas `team_id` en `employeesVisibleTo()` y `canAccessEmployee()`. Convive con scopes organizacionales (L75-85,114-122).
5. `QualityModule/Actions/Dashboard/BuildQualityDashboardAction.php:55,87-91,135,162,173,285` — filtros y `team_distribution` por `employees.team_id` actual; `alerts()` (L279-286) **no aplica** `unitEmployeeIds`; `plannedEvaluations()` (L230-269) sin alcance; `filterOptions()` (L204-225) lista equipos por `supervisor_id`, sin unidades organizacionales.
6. `QualityModule/Livewire/QualityIntelligence.php:24,50,54,64` — solo `teamFilter`; sin filtro de unidad; propaga `filterOptions` legacy.
7. `OperationsModule` — `ControlTower/TeamPerformanceWidget.php:41`, `NotificationCenterWidget.php:62`, `AdherenceHeatmapWidget.php:45-61` (`Employee::where('team_id', ...)`); `ComparisonDashboard.php:138,154` (`dim_team_id`); `DailyReport.php:247,280,283,329-331` (`Team::where('supervisor_id', $userId)`); `TeamPerformanceSummary.php:119,124`. Deuda F3 ya documentada, sin cambios en F4.
8. `AnalyticsModule/Jobs/RefreshDataMartJob.php:126,577` + `Actions/CalculateDailyKpisAction.php:66` — fallback a `$employee->team_id` actual cuando no hay contexto histórico resuelto. `dim_team_id` se preserva como dimensión operativa (dual con `organizational_unit_id`).
9. `PersonnelModule/Policies/EmployeePolicy.php:109,129,185-189,304-306,351` — `delete()/forceDelete()` aceptan `isInSameTeam()` como alternativa al scope; `isInSameTeam()` compara `team_id`; `create()` usa `team_id` por defecto.
10. `PersonnelModule/Livewire/EditEmployee.php:219-227` — puente `Team.supervisor_id (users.id) → employees.parent_id`.

### 3.2 LEGACY-COMPATIBILITY (mantener; no migrar en F5)

- `employees.team_id`, `employees.department_id`, `employees.parent_id`, `employees.organizational_unit_id` (0 no-nulos según ADR-002 §7, columna física preservada).
- `Team.supervisor_id` como administración de lead operativo (`CreateTeam/EditTeam/TeamForm/UpdateTeamAction`, `ManageTeamAssignments`).
- `Position.department_id` + validación `Department::findOrFail` en `Create/UpdatePositionAction` (deuda F1 documentada; migración `positions.organizational_unit_id` ya con backfill 13/13).
- DTOs Personnel con `department_id/parent_id/team` (compatibilidad de API/export).
- `dim_team`, `dim_department`, `EmployeeSnapshot.team_id/department_id/supervisor_id` (histórico analítico).
- `OperationalDashboardService.php:109` (`LEFT JOIN teams`) — lectura operativa agregada.

### 3.3 OPERATIONAL (uso válido de membresía operativa)

- `team_members` / `currentTeamMember` / `TeamMember`: `ControlTowerDashboard:144`, `IntradayAvailability`, `TeamPerformanceSummary`, `DailyReport`, `BuildDailyReportAction`, `ManageTeamMembers`, `TeamMemberTransfer`, `TransferEmployeeToTeamAction`, `VerifyTeamMembershipCommand` (verifica coherencia sin mutar historial).
- `WeeklyTeamAssignment`, `ApprovedIntradayPeriod`, `TemporalAssignment` (planificación WFM por equipo).
- `parent_id` en `organizational_units`, `Folder`, `Comment` (árboles propios, no legacy).
- `ConnectModule` mapping Cisco ↔ `connect_organizational_unit_mappings` (sin sobrescritura institucional).

### 3.4 HISTORICAL

- Migración `2026_11_27_000012` (backfill departamento→unidad, `parent_id`→supervisión).
- `AnalyticsModule` dimensiones `dim_department/dim_team` pobladas por `RefreshDataMartJob` (foto histórica).

### 3.5 TEST-ONLY

- Fixtures con `team_id/parent_id/supervisor_id`: `ManagerApprovalsTest`, `LeaveManagementTest`, `MyTeamTest`, `RequestManagerTest`, `AssignEmployeesToTeamActionTest`, `UpdateEmployeeNullifyTest` (excepción documentada en `phase-5-final-consolidation.md` §2).

### 3.6 DOCUMENTATION

- ADR-002 §5-7, ADR-003 §8, roadmap §2 (tabla de no-confundir), comentarios `TODO: Refactor` inexistentes verificados (ningún TODO FluxUI pendiente en módulos auditados).

### 3.7 CANDIDATE-REMOVAL (sujeto a validación F5.4; NO eliminar en F5)

- Ninguno. No hay evidencia suficiente para retirar columnas/tablas legacy. `employees.organizational_unit_id` (0 no-nulos, 0 referencias en `app/`) es el único candidato futuro, pendiente de análisis de impacto + rollback (iniciativa separada según instrucción §2.4).

---

## 4. Auditoría de deuda residual F4

| Ítem roadmap §10 | Veredicto |
|---|---|
| `BuildQualityDashboardAction::filterOptions` | **Deuda confirmada.** Equipos por `supervisor_id`, sin unidades. Además: `alerts()` ignora filtro de unidad, `plannedEvaluations()` sin alcance, atribución por `getEmployeeIdsByUnit(..., false)` = adscripción **actual**, no a `dteval` → **defecto de atribución histórica** en dashboard e inteligencia. Contadores base/in-progress/pending/overdue sí aplican `visibleTo` + unidad (correcto). |
| `QualityIntelligence` | **Deuda confirmada (mejora).** Sin filtro organizacional; depende de `filterOptions` legacy. Acciones `Intelligence/*` reciben `AnalyticalContextDTO` con `team_id` — verificar alcance interno en F5.3. |
| Imports WFM en `EloquentReportDataRepository` | **Acoplamiento confirmado, no defecto funcional.** 4 modelos WFM importados directamente; sin contrato público. Igual para `GeneratePdfReportAction → WfmModule\Reports\BaseReport`. Riesgo: evolución de WFM rompe Reporting. |
| Autorización/filtros en exports | **Parcialmente mitigado.** `GeneratePdf/XlsReportAction` solo exigen `reports.export` (permiso global); el alcance depende del llamante. `ReportGenerator` aplica `applyTeamScope` + `scopeFilters` en rutas Livewire, pero `teamScopeId()` legacy puede forzar `teamId` actual por encima del filtro de unidad (L176: `$filters->teamId ?? ($teamScope > 0 ? $teamScope : null)`). **Ruta de exportación directa con `teamId` arbitrario + usuario sin scope = bypass potencial** (verificar en F5.3 con test). |
| Diferencia filtros UI vs aplicados | **Confirmada en Reporting.** UI expone `teamId/employeeId`; el repositorio aplica `teamId` contra equipo actual + `accessibleUnitIds/allowedEmployeeIds` históricos. Semánticas distintas por filtro; documentar, no necesariamente unificar. |

---

## 5. Auditoría de autorización transversal

- **Deny by default:** `OrganizationalScopeResolverService` (ausencia de scopes = `[]/false`), `ReportPolicy::scopeFilters` (`abort 403` sin acceso), `FindEligibleCallRecordsAction::visibleEmployeeIds` (usuario desconocido → `[]`; `null` solo con acceso global) — correcto.
- **Bypasses globales por diseño:** `Gate::before admin → true` (`AppServiceProvider`); permisos `*.view.all / *.edit.all`. Explícitos y auditables — mantener.
- **Bypasses por rol hardcodeado (riesgo medio):**
  - `ReportPolicy::viewAll()` — `hasRole([admin,wfm,director,chief,coordinator])` (L40).
  - `QualityAccessService::GLOBAL_ROLES` — 6 roles otorgan `hasGlobalScope()` (L22-29), usado por `EvaluationPolicy`, `scopeVisibleTo`, `filterOptions`, `FindEligibleCallRecordsAction`. Inconsistente con deny-by-default de scopes: un `coordinator` sin scopes ve todo Quality.
  - `EvaluationPolicy` delega correctamente en `QualityAccessService` (permiso + alcance), pero hereda el bypass anterior.
- **Basados en `team_id`/`supervisor_id`:** `ReportPolicy::viewTeam/teamScopeId`, `QualityAccessService` ramas team, `EmployeePolicy::isInSameTeam` fallback en delete/forceDelete, `Operations DailyReport/ComparisonDashboard` (`Team::where supervisor_id`). Ninguno es el único control en su ruta principal salvo `DailyReport:283` (requiere test en F5.2).
- **Vistas sin `$this->authorize()`:** dashboards Operations documentados en roadmap Ola 2; `ManageCatalog` **ya corregido** (`$this->authorize` en create/update/delete, L23-58). Verificar resto en F5.2 caso por caso (no se asume defecto).
- **Confusión `users.id vs employees.id`:** `HelpdeskTicketPolicy:33`, `TicketDetail`, `PendingApprovals/RequestManager` y `Core profile.blade` (lee `employee.department`) — corresponden a Fase 5 del roadmap original (support-integration), fuera del alcance de esta consolidación salvo que un test F5.2 demuestre bypass.

---

## 6. Auditoría de integridad de datos (PostgreSQL `opsis_legacy`, solo lectura)

| Tabla | Dato verificado |
|---|---|
| `employees` | 109 total; **1 sin adscripción vigente: id 119 (Bradly Murazik, activo)** — única inconsistencia de integridad encontrada |
| `employee_organizational_assignments` | 108 vigentes; **0 solapamientos** con `valid_until IS NULL` |
| `employee_supervisors` | 105 vigentes; **0 auto-supervisión**; 3 raíces sin supervisor (doc. ADR-003: ids 1, 66, 86) |
| `user_organizational_scopes` | 8 totales, 8 activos (8 usuarios distintos, 1 scope c/u); vigencia `[valid_from, valid_until)` con `CHECK` |
| `organizational_unit_responsibilities` | 10 vigentes; **0 solapamientos** por unidad |
| `team_members` | 220 activos sobre 109 empleados (~2.0/empleado; dualidad operativa documentada) |
| `employees.team_id` | 3 en NULL (coherente con membresías operativas múltiples) |
| `organizational_units` | 13 activas |

**Acción requerida (documentar, no corregir aún):** investigar empleado 119 (¿alta sin adscripción? ¿baja pendiente?) en F5.1 con evidencia de RRHH antes de cualquier asignación.

---

## 7. Matriz de riesgos

| # | Riesgo | Probabilidad | Impacto | Etapa |
|---|---|---|---|---|
| R1 | Export directo con `teamId` fuera de alcance (Reporting `scopeFilters` L176 + `GeneratePdf/Xls` solo permiso global) | Media | Alto | F5.3 |
| R2 | Atribución histórica por adscripción actual en Quality (`dteval` vs `getEmployeeIdsByUnit` actual) | Alta | Medio | F5.3 |
| R3 | Bypass por rol hardcodeado en Quality (`GLOBAL_ROLES`) | Media | Alto | F5.2 |
| R4 | `ReportPolicy::teamScopeId` legacy provoca 403 o sobre-limita vs scopes | Media | Medio | F5.2/F5.4 |
| R5 | Empleado 119 activo sin adscripción (visibilidad inconsistente) | Confirmado | Medio | F5.1 |
| R6 | Acoplamiento Reporting→WFM (4 modelos + `BaseReport`); evolución WFM rompe reportes | Baja (corto plazo) | Medio | F5.4 |
| R7 | `plannedEvaluations()` y `alerts()` sin alcance distorsionan compliance | Media | Medio | F5.3 |
| R8 | Retirar columnas legacy sin análisis (presión de limpieza) | Baja | Alto | Ninguna (iniciativa separada) |

---

## 8. Priorización de acciones (sin cambios de código en F5.0)

1. **F5.1:** investigar empleado 119; verificar transferencias/bajas respetan `[valid_from, valid_until)`; reconciliar `team_members` duales evidentes solo con evidencia.
2. **F5.2:** 13 escenarios de autorización; foco en R3, R4, `DailyReport:283`, exports indirectos; no reescribir policies sanas.
3. **F5.3:** R1 (test exportación con `teamId` ajeno), R2 (atribución a fecha de evento), R7; verificar idempotencia Data Mart ya migrada.
4. **F5.4:** solo defectos probados por F5.2/F5.3 (orden: R1/R2 → R7 → contratos Reporting↔WFM → deuda secundaria). Sin nuevos contratos sin caso de uso.
5. **F5.5:** suites F1–F4 + nuevas F5 vs baseline §1; `pint`; migraciones/aditivas ninguna prevista.

---

## 9. Recomendaciones y colisión de nomenclatura

- El roadmap vigente (§10) reserva "Fase 5" para `support-integration` y "Fase 6" para `legacy-cleanup`. La presente Fase 5 (consolidación transversal F5.0–F5.5) es una iniciativa distinta ordenada el 2026-11-30. **Recomendación:** renombrar en el roadmap la iniciativa actual a "Fase 5T (transversal)" o re-numerar `support-integration`/`legacy-cleanup` a F6/F7 tras aprobación — no se modifica sin autorización.
- No retirar `employees.team_id/department_id/parent_id/organizational_unit_id`, `teams/supervisor_id`, `departments/directorates` en F5 (evidencia insuficiente; §3.7).
- Registrar este archivo en el roadmap como inicio/resultados de F5.0, sin marcar Fase 5 como completada.

---

## Criterio de cierre F5.0 — respuesta

- **Pueden permanecer:** §3.2 (compatibilidad), §3.3 (operacional), §3.4 (histórico), §3.5 (tests), §3.6 (docs).
- **Deben migrarse/validarse:** §3.1 ítems 1–10 (orden R1–R4, R7 primero).
- **Riesgos de autorización:** R3, R4 + `DailyReport:283` por probar.
- **Inconsistencias de datos:** empleado 119 (única).
- **Deuda a corregir antes de retirar legacy:** R6 + §3.1 ítems 1,4,5,8; el retiro físico queda fuera de F5.
