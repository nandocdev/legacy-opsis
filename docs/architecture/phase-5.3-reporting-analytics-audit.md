# F5.3.0 — Auditoría Diagnóstica de Reporting & Analytics

**Fecha:** 2026-11-30
**Rama:** `feature/org-f8-reporting-analytics` (árbol limpio al iniciar)
**Naturaleza:** exclusivamente diagnóstica. Cero cambios funcionales, migraciones, backfills o correcciones de datos.
**Base documental:** F5.0 (`phase-5-cross-module-audit.md`, R1–R8), F5.2 (`phase-5-authorization-audit.md`, C1–C7), F5.1 (EmployeeObserver/119), roadmap §10–11, ADR-002–005, F4 (consumer-migration-audit, module-integration), contratos `AccessControl/Employees/Organization/Connect`.

---

## 1. Alcance

R1 (Reporting: autorización, filtros, exportaciones), R2 (atribución histórica Quality), R7 (Data Mart: dimensiones, hechos, snapshots, refresco, idempotencia), snapshot SCD2 con unidad nula, idempotencia demostrada, inventario de consumidores, baseline PostgreSQL.

## 2. Referencias documentales

§base + `AnalyticsModule` (`Jobs/RefreshDataMartJob.php`, `Actions/CalculateDailyKpisAction.php`, `Models/{DailyKpi,EmployeeSnapshot}`), `ReportingModule` (`Policies/ReportPolicy.php`, `Actions/FetchReportDataAction.php`, `Generate{Pdf,Xls}ReportAction.php`, 16 `Export*Action`, `Repositories/EloquentReportDataRepository.php`, `Livewire/ReportGenerator.php`, `DTOs/ReportFilterDTO.php`), Quality (`Models/Evaluation.php`, `Policies/EvaluationPolicy.php`, `Services/QualityAccessService.php`, `Actions/Dashboard/BuildQualityDashboardAction.php`, `Actions/Intelligence/*`, `DTOs/Intelligence/AnalyticalContextDTO.php`), `PersonnelModule/Observers/EmployeeObserver.php`, contratos (`OrganizationalScopeQueryInterface`, `EmployeeOrganizationalAssignmentQueryInterface` + `scopeActiveAt`, `EmployeeSupervisorQueryInterface`, `EmployeeDirectoryQueryInterface`, `CallQueueLookupInterface` — todos existentes y vigentes).

## 3. Baseline (PostgreSQL `opsis_legacy_testing`, sin cambios)

| Suite | Resultado |
|---|---|
| F4 Reporting+Quality+Analytics | 8 passed, 32 assertions |
| AnalyticsModule | 8 passed, 32 assertions |
| ReportingModule | 68 passed, 152 assertions |
| QualityModule | 207 passed + 4 preexistentes (sampling/selection, verificados en árbol limpio) |
| Migración pendiente en BD dev | `2026_11_29_000010` (dim_organizational_unit + extensión Data Mart): **Pending** en `opsis_legacy` |

## 4. R1 — Reporting

**Estado actual verificado (sin cambios desde F5.2):**
- `FetchReportDataAction:19-25`: con auth exige `canViewSubReport` + `scopeFilters` (403 + scoping). Sin auth (cola/CLI) no hay identidad que evaluar — por diseño.
- Repositorio: `resolveScopedFilters` en 5 métodos + `applyOrganizationalScope` histórico (`EXISTS ... eoa ... [valid_from, valid_until)`) en todos los métodos de hechos. Vía HTTP (Livewire `buildFilters→scopeFilters`) + trait F5.2 `AuthorizesReportExport` en las 16 `Export*Action` + `Gate export` en `ExportEmployeesAction`: cobertura completa en contexto autenticado.
- Dualidad semántica confirmada y vigente: filtro `teamId` = equipo operativo **actual** (`whereHas employee.team_id`, ej. `:479`, `:701`, `:736`), filtro unidad/empleado = histórico vía `EXISTS`/listas. No es defecto funcional (defensa en profundidad verificada), pero debe documentarse para el usuario (F5.3.1: aclarar etiquetas de filtro, sin cambiar semántica).
- Legacy diferido a F5.4 sin defecto activo nuevo: `viewAll` por rol, `teamScopeId`, `GeneratePdf/Xls` dependientes del llamante, `EmployeeExportDTO` sin `format` (500 potencial si falta el parámetro — deuda F5.4).
- **Hallazgo nuevo R1/R7 (confirmado por código): `OperationsModule/Livewire/DataExplorer.php`** — explorador SQL crudo sobre `fact_*` (tabla/columnas/filtros a elección, `exportCsv` sin control): sin `authorize`, sin scope, sin intersección. Cualquier autenticado vuelca `fact_calls` (nivel empleado) y exporta CSV. Misma clase que C1; consumers afectados: `fact_calls/schedule/quality/absence/agent_interval/forecast/staffing`. Propuesta F5.3.1: misma técnica C1 (negar por defecto o acotar a filas visibles).
- Observación (baja): `TrendsDashboard.php:26` lee `DailyKpi granularity=global` sin scope (agregados globales, sin PII). Documentar como regla aceptada o acotar; no es filtración individual.

## 5. R2 — Atribución histórica de Quality

**Defecto confirmado (código vigente):**
- `BuildAnalyticalBaseQueryAction:32-40`: aplica `visibleTo` (scope ✅) y rango `dteval` ✅, pero **no filtra por unidad** (`AnalyticalContextDTO` ni siquiera tiene `unitId`) y `teamId` se resuelve contra `employees.team_id` **actual** (`:39`, también `AnalyzeCoachingEffectivenessAction:49`, `DetectRecurringFindingsAction` usa `team_id`).
- `AnalyzeQualityTrendsAction:147-157`: agregados `GROUP BY employees.team_id` actual; comparativas período/base mezclan adscripciones distintas si hubo transferencias.
- `BuildQualityDashboardAction:42-54`: `getEmployeeIdsByUnit(unit, false)` = adscripción **actual** aplicada a rango `dteval` histórico; `alerts()` y `plannedEvaluations()` sin filtro de unidad (F5.0, vigente).
- Consecuencia: evaluaciones de transferidos se atribuyen a la unidad/equipo actual en dashboard, inteligencia y tendencias. La evaluación individual (`Evaluation.dteval`) conserva su fecha, pero ninguna consulta la cruza con `employee_organizational_assignments.activeAt(dteval)`.
- `EvaluationPolicy`/`scopeVisibleTo`/`FindEligibleCallRecordsAction`: autorización por scope vigente — correcta como control de acceso, no como atribución.
- Propuesta F5.3.1: `unitId` en `AnalyticalContextDTO` + `QualityIntelligence.teamFilter→unitFilter` (UI ya expone unidades vía `filterOptions`? No — `filterOptions` solo equipos; ampliar), base query con `EXISTS` histórico a `dteval`, agregados por unidad histórica (o por equipo histórico vía `team_members` as-of). Sin segundo mecanismo: reutilizar `activeAt`.

## 6. R7 — Data Mart

**Mecanismos verificados (correctos, no tocar):**
- Sin `TRUNCATE` en el módulo (grep vacío). Concurrencia: `WithoutOverlapping('refresh_datamart')` + `pg_advisory_xact_lock` + transacción única + `tries/backoff` (`RefreshDataMartJob:53-77`).
- Idempotencia estructural: `upsert` por claves naturales (`source_call_id`, etc.) + `fallbackInsert` (delete-por-source + insert; `insertOrIgnore` sin source) + `DailyKpi::updateOrCreate` por tupla (fecha, granularidad, dims) + F4 test de doble ejecución (baseline §3).
- Atribución de hechos: `resolveHistoricalContext` (`:551-580`) usa `activeAt(fecha)` para unidad y `team_members` as-of para equipo, con fallback a `team_id` actual (legacy documentado, solo cuando no hay membresía).
- `CalculateDailyKpisAction`: empleados objetivo = unión (activos + con actividad) e incluye **inactivos con actividad** ✅; atribución por `activeAt`/`team_members` as-of ✅; agregados por equipo (`organizational_unit_id=null` por construcción — el grano equipo no es atribuible a unidad, correcto) y por unidad ✅ y global ✅, todo `updateOrCreate` ✅.

**Defectos/riesgos confirmados:**
- **Deriva de esquema en BD dev/prod (bloqueante operativo, no código):** `2026_11_29_000010` **Pending** en `opsis_legacy` → sin `dim_organizational_unit`, sin columnas org en facts/snapshot, sin índice único nuevo en `daily_kpis`. El job F4 asume el esquema nuevo (`dim_organizational_unit`, `organizational_unit_id` en facts): en dev fallaría o degradaría a `fallbackInsert`. La suite testing (migrate:fresh) sí lo tiene. Propuesta: ejecutar `migrate` en dev/prod con aprobación (no en F5.3.0), o documentar ventana de despliegue.
- `dim_department`/`dim_team`/`EmployeeSnapshot.team_id/department_id` retenidos por compatibilidad histórica (F4, sin consumidores nuevos salvo observer) — no eliminar (F5.4+ con auditoría).
- Consumidores del Data Mart fuera de Analytics: `KpiDashboard` (con scope ✅), `ComparisonDashboard` (acotado en F5.2 ✅), `TrendsDashboard` (sin scope, §4), `DataExplorer` (sin scope, §4), blades de solo lectura.

## 7. Snapshot SCD2 con unidad nula

**Mecanismo confirmado (código + F5.1):**
- `EmployeeObserver::created` se ejecuta dentro de `Employee::create()`, **antes** de `AssignEmployeeToOrganizationalUnitAction` (F5.1 movió la resolución pero el observer sigue disparándose pre-adscripción). `createSnapshot()` lee `currentOrganizationalAssignment` → null → snapshot inicial con `team_id/department_id` legacy y **sin unidad** (columna ausente en dev; presente en testing).
- `updated()` solo reacciona a dirty de `[department_id, position_id, team_id, supervisor_id, employment_status_id]`; los cambios en `employee_organizational_assignments` **no** ensucian `employees` → el snapshot inicial nulo **persiste** hasta que cambie otro campo org del empleado.
- Clasificación: **persistente y analítico** (no transitorio): afecta a todas las altas (incluso F5.1 con unidad obligatoria) y a los 108 backfilled (snapshot creado en su alta original o inexistente). No genera duplicados (`is_current` único por flujo), no rompe reconstrucción del job (usa asignaciones, no snapshots), pero **distorsiona cualquier consumo futuro de snapshots por unidad** y deja `dim_employee.organizational_unit_id` (job, correcto) divergente del snapshot.
- No cuantificable en dev (columna inexistente por migración pendiente); cuantificación pendiente tras migrate (F5.3.1, solo lectura).
- Propuesta F5.3.1 (sin backfill masivo previo): listener de `EmployeeOrganizationalUnitAssigned/Transferred` que cierre el snapshot vigente y abra uno nuevo con la unidad (reutilizando `createSnapshot`, preservando SCD2, `afterCommit` como F4.2); más test de alta→snapshot-con-unidad y transferencia→dos snapshots. Backfill de snapshots nulos históricos solo con regla aprobada.

## 8. Idempotencia

Demostrada por diseño + tests: doble ejecución `RefreshDataMartJob` (F4.1, baseline), `updateOrCreate`/`upsert` en hechos y KPIs, locks + transacción. Concurrencia real (dos workers simultáneos) no ejecutada — mecanismo presente (`WithoutOverlapping` + advisory lock); proponer prueba de segundo refresco tras cambios de fuente en F5.3.3 (segura, no destructiva). Sin duplicados introducidos ni pérdida de datos en la evidencia disponible.

## 9. Inventario de consumidores (lecturas analíticas fuera de AnalyticsModule)

| Consumidor | Fuente | Scope | Estado |
|---|---|---|---|
| Operations `KpiDashboard` | DailyKpi/dims vía scopeService | ✅ | OK |
| Operations `ComparisonDashboard` | DailyKpi team/dim | ✅ (F5.2 C1) | OK |
| Operations `TrendsDashboard` | DailyKpi global | ❌ | Observación §4 |
| Operations `DataExplorer` (+exportCsv) | fact_* crudo | ❌ | **Defecto R1/R7** |
| Operations blades | DailyKpi agregados | n/a (presentación) | OK |
| Personnel `EmployeeObserver` | escribe snapshots | n/a | Defecto §7 |
| Reporting `EloquentReportDataRepository` performance/* | métricas + team actual | ⚠️ dual | Documentar |

## 10. Defectos confirmados (para F5.3.1/F5.3.2)

1. **D1 (R2, alta):** atribución Quality por adscripción/equipo actual en dashboard, inteligencia y tendencias.
2. **D2 (R1/R7, alta):** `DataExplorer` sin autorización ni scope, con exportación CSV.
3. **D3 (R7/SCD2, media):** snapshot inicial con unidad nula persistente (observer pre-adscripción).
4. **D4 (R7 operativo, media):** migración `2026_11_29_000010` pendiente en dev (bloquea job/snapshots/índices fuera de testing).
5. **D5 (R2/R1, baja):** `teamId` actual como filtro en repositorio performance/* + `team_distribution`/`plannedEvaluations`/`alerts` sin unidad (documentar o alinear junto a D1).

## 11. Defectos descartados

- `TRUNCATE/CASCADE` destructivo: ausente (grep vacío).
- Pérdida de historia en reconstrucción: `upsert`/`updateOrCreate` + F4 idempotencia; sin evidencia contraria.
- `viewAll`/`teamScopeId`/exports Reporting: cubiertos en F5.2 (trait + scopeFilters); sin defecto nuevo.
- `allowsAll` por rol en Quality/WFM/Operations: corregido en F5.2 (C3); `CallRecordPolicy` por scope.
- Mezcla users/employees: contratos `findById` con `userId` explícito; sin hallazgo nuevo.

## 12. Riesgos

- D2 expone PII operativa (llamadas por empleado) a cualquier autenticado hasta su corrección.
- D4: ejecutar el job en dev/prod sin migrar falla o degrada a `fallbackInsert` (lento, sin unicidad nueva).
- D1 distorsiona comparativas de transferidos (decisiones con datos mal atribuidos).
- D3 invalida futuros consumos de snapshots por unidad si no se corrige el ciclo antes de usarlos.

## 13. Impacto

D1: lectura (dashboard/inteligencia/tendencias). D2: lectura+exportación. D3: escritura de snapshots (lecturas futuras). D4: despliegue. Sin pérdida de datos histórica (fuentes `assignments`/`team_members`/hechos intactos).

## 14. Correcciones propuestas (F5.3.1/F5.3.2, solo defectos §10)

1. D1: `unitId` en `AnalyticalContextDTO` + filtro unidad en UI + `EXISTS activeAt(dteval)` en base query y agregados; tests transferido/dteval.
2. D2: acotar `DataExplorer` (tablas/columnas por scope o denegar sin permiso; `exportCsv` bajo mismo guard); tests de alcance y manipulación.
3. D3: listener de asignación→snapshot SCD2 (`afterCommit`); tests alta/transferencia; sin backfill masivo.
4. D4: `php artisan migrate` en dev (+prod en ventana) con aprobación; verificar `migrate:status` y re-ejecutar F4.
5. D5: junto a D1 (misma base query y repositorio); documentar dualidad equipo-actual/unidad-histórica en etiquetas.

## 15. Datos afectados

Ninguno en F5.3.0 (solo lectura). F5.3.1/2 prevén: cero escrituras masivas; snapshots nuevos solo hacia adelante (listener); migrate aditiva pendiente (D4).

## 16. Dependencias

`activeAt` (4 modelos), contratos de queries, `pg_advisory_xact_lock` + `WithoutOverlapping`, `RolesAndPermissionsSeeder` (si D2 requiere permiso nuevo — preferir `operations.*`/`analytics.view` existentes), `migrate:status` dev/prod para D4.

## 17. Recomendación de ejecución

F5.3.1: D1 + D2 + tests (fallan antes, pasan después). F5.3.2: D3 (listener + tests) + D4 (migrate aprobado + verificación) + D5 (etiquetas). F5.3.3: regresión §3 + `dim`/fact recounts + segundo-refresco; Pint. Sin backfills masivos; sin retirar dimensiones; sin reabrir F5.2 salvo defecto nuevo demostrado.

---

## Criterio de cierre F5.3.0

- ✅ R1/R2/R7 auditados contra código vigente (no memoria).
- ✅ SCD2 investigado: mecanismo persistente, clasificado analítico.
- ✅ Idempotencia demostrada por diseño + tests (concurrencia real no ejecutada, mecanismo presente).
- ✅ Consumidores inventariados (9 filas).
- ✅ Baseline registrado (4 suites + migración pendiente).
- ⏳ Correcciones y pruebas → F5.3.1/F5.3.2 tras aprobación.
