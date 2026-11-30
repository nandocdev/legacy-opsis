# F5.2.0 — Auditoría de Autorización Transversal

**Fecha:** 2026-11-30
**Rama:** `feature/org-f8-reporting-analytics` (sin cambios de rama; árbol limpio al iniciar)
**Naturaleza:** exclusivamente diagnóstica. Cero cambios funcionales, cero migraciones, cero correcciones de datos.
**Documentos base:** `phase-5-cross-module-audit.md` (F5.0), roadmap §10–11, ADR-002/003/004/005, docs F1–F4, informe F5.1 + commits `2988e25/c38ff26/818bd08`.

---

## 1. Alcance auditado

- Mecanismo global: `OrganizationalScopeQueryInterface` (`app/Shared/Contracts/AccessControl/`), `OrganizationalScopeResolverService` (`CoreModule/Services/`), `OrganizationalAccessContextDTO::allowsAll()/allowsUnit()`, `Gate::before admin` (`app/Providers/AppServiceProvider.php:40-42`).
- Hallazgos F5.0: **R3** (bypass por rol hardcodeado en Quality), **R4** (`ReportPolicy::teamScopeId` legacy), **`DailyReport:283`** (`Team::where('supervisor_id', ...)`), y los **13 escenarios** de autorización (§F5.2 de la instrucción madre: 1 admin global … 13 permiso global explícito).
- Puntos de entrada revisados: Policies (Employee, Report, Evaluation, CallRecord, Helpdesk), Livewire (DailyReport, TeamPerformanceSummary, ComparisonDashboard, KpiDashboard, DataExplorer, ControlTowerDashboard, PerformanceScorecard, ReportGenerator, QualityDashboard, QualityIntelligence, ManageTeamAssignments, MyTeam, RequestManager, ListEmployees), Actions de exportación (Reporting 16×, Personnel `ExportEmployeesAction`, `GeneratePdf/XlsReportAction`), repositorios (`EloquentReportDataRepository`, `EloquentAgentPerformanceRepository`), Jobs/Commands (sin hallazgos nuevos; `VerifyTeamMembershipCommand` es solo lectura correctiva de `team_id/parent_id` legacy).

---

## 2. Hallazgos originales (conservan ID y denominación F5.0)

| ID | Descripción F5.0 | Estado F5.2.0 |
|---|---|---|
| R3 | Bypass por rol hardcodeado en Quality (`QualityAccessService::GLOBAL_ROLES`) | **Confirmado y ampliado** (§4 C3) |
| R4 | `ReportPolicy::teamScopeId` legacy provoca 403 o sobre-limita vs scopes | **Confirmado** (§4 C4); `scopeFilters` mitiga en rutas Livewire, no en invocación directa |
| DailyReport:283 | `Team::where('supervisor_id', $userId)` como señal de visibilidad | **No reproducido como defecto** con la evidencia actual (§5); requiere prueba dirigida en F5.2.1 |
| Esc. 1–13 | 13 escenarios de autorización | Matriz en §3; escenarios 8/9/10 resueltos a nivel resolver; resto con cobertura parcial (§3) |

---

## 3. Matriz de los 13 escenarios

Convenciones: ✅ verificado correcto · ⚠️ cobertura parcial / depende del consumidor · ❌ defecto confirmado. Evidencia entre paréntesis.

| # | Escenario | Resultado | Evidencia |
|---|---|---|---|
| 1 | Administrador con acceso global | ✅ | `Gate::before admin→true` + `ResolverService::hasGlobalAccess` (`hasRole('admin')`, L93). Explícito y único rol global en el resolver |
| 2 | Usuario con scope directo a una unidad | ✅ | `hasAccessToUnit` + `accessibleUnitsQuery` con `existsActive`; `ReportPolicy::canAccessUnit`; tests F3/F4 |
| 3 | Usuario con scope que incluye descendientes | ✅ | `getDescendantIds` vía `OrganizationalStructureQueryInterface`; `include_descendants` respetado en `GetAccessibleOrganizationalUnitsQuery` |
| 4 | Usuario con varios scopes | ✅ | Unión con `array_unique` en `Operations/WfmOrganizationalScopeService`, `ReportPolicy::scopeFilters`, `QualityAccessService` |
| 5 | Responsable de unidad con scope derivado | ⚠️ | Listener preserva manuales y deriva sin descendientes (F5.1 test F5.1-7 ✅). **Pero** `WfmOrganizationalScopeService::resolveVisibleUnits` agrega `getDescendantIds` del responsable (C2) — contradice ADR-005 |
| 6 | Supervisor con acceso a subordinados | ✅/⚠️ | `getSubtreeIds` integrado en Operations/WFM/Quality/Reporting ✅. **Pero** `EmployeePolicy::viewPerformance` y `CallRecordPolicy::update` usan jerarquía por `team_id/supervisor_id` sin scopes (C4) |
| 7 | Usuario sin scopes | ✅ | Deny by default: `resolveContext`→`[]`, `scopeFilters`→403, `FindEligibleCallRecordsAction`→`[]`, `scopeForUser`→`1=0` |
| 8 | Scope vencido | ✅ | `scopeActiveAt`: `valid_until > hoy`, `revoked_at IS NULL` (`UserOrganizationalScope.php:50-60`) |
| 9 | Scope revocado | ✅ | Ídem; `SyncOrganizationalResponsibilityScopeListener` solo toca `reason=auto:…` + `revoked_at IS NULL` |
| 10 | Unidad inactiva | ✅ | `existsActive` en `hasAccessToUnit` y `GetAccessibleOrganizationalUnitsQuery:42`; `Assign*` rechazan unidad inactiva (F5.1-8) |
| 11 | Empleado transferido | ✅ | Atribución histórica `[valid_from, valid_until)` en `applyOrganizationalScope` (Reporting) y `activeAt(asOfDate)` (Operations); F4/F5.1 tests |
| 12 | Usuario con permisos insuficientes | ⚠️ | `canViewCategory/SubReport`, `viewAny`, `mount authorize` cubren UI. **Pero** Actions de exportación no autorizan por sí mismas (C5) y `ComparisonDashboard` no autoriza nada (C1) |
| 13 | Usuario con permiso global explícito | ✅/⚠️ | `hasGlobalAccess($userId, $perm)` + `Gate reports.export` + `employees.*.all` ✅. **Pero** `scopeForUser` equipara `employees.edit.all` con lectura global (C7) y `QualityAccessService` equipara 6 roles con global sin permiso (C3) |

---

## 4. Hallazgos confirmados

### C1 — `ComparisonDashboard` sin autorización ni scope (Alta)
- `OperationsModule/Livewire/ComparisonDashboard.php:28-72`: `mount` sin `$this->authorize()`; `render` expone **todos** los equipos (`Team::active()`, :65), colas y supervisores como opciones; `toggleId/selectAll` aceptan IDs arbitrarios; `getTeamComparison` (`:138,154`, `dim_team_id`/`team_id` sin filtro de scope), `getQueueComparison`, `getSupervisorComparison` no consultan ningún scope. Cualquier usuario autenticado (ruta solo `web+auth`) lee KPIs de cualquier equipo.
- Controles vecinos que sí existen y aquí faltan: `KpiDashboard:45-48` y `TeamPerformanceSummary:62-64` usan `OperationsOrganizationalScopeService`. No hay duplicación de lógica si se reutiliza ese servicio.
- **Corrección propuesta (F5.2.1):** filtrar `options` y `selectedIds` contra `resolveVisibleUnitIds`/`resolveVisibleEmployeeIds` (o denegar vista sin permiso `operations.comparison.view` si se crea). Test: usuario con scope a unidad A no ve ni por manipulación directa KPIs de unidad B.

### C2 — WFM otorga descendientes al responsable; Operations/Reporting no (Media)
- `WfmModule/Services/WfmOrganizationalScopeService.php` (`resolveVisibleUnits`): para responsables agrega `getDescendantIds($unitId, true)`. `OperationsOrganizationalScopeService::resolveVisibleUnits` (`:56-61`) y `ReportPolicy::scopeFilters` (`:150-154`) agregan solo la unidad directa. ADR-005: la responsabilidad **nunca** otorga acceso jerárquico.
- Consumidores: `MyTeam:239` (`$visibleUnits` + intersección solo en rama `else`; rama `if ($isPowerUser …)` sin intersección con `visibleEmployeeIds`), `RequestManager:231`, `TeamDashboard:148`, `RealtimeMonitoring:538` (este último pasa permiso `operations.view`, correcto).
- **Corrección propuesta:** alinear WFM con Operations (sin descendientes) **solo si** un test F5.2.1 demuestra exposición efectiva de miembros de unidades descendientes a un responsable sin scope; de lo contrario documentar la divergencia como deuda y unificar en F5.4. No cambiar a ciegas: `MyTeam`/`RequestManager` dependen del comportamiento actual para coordinadores.

### C3 — Acceso global por nombre de rol en Quality y teléfono (Alta)
- `QualityModule/Services/QualityAccessService.php:22-40` (`GLOBAL_ROLES` = admin, wfm, director, quality-admin, quality-coordinator, auditor): `hasGlobalScope()` retorna true sin exigir permiso. Consumido por `EvaluationPolicy` (view/delete/calibrate/evaluate/review), `Evaluation::scopeVisibleTo`, `BuildQualityDashboardAction::filterOptions`, `FindEligibleCallRecordsAction`. Un `coordinator` sin scopes ve todo Quality. Viola "no asumir global por nombre de rol" y el deny-by-default de scopes.
- `EvaluationPolicy::viewCalibration` (`:125`): `hasGlobalScope($user) || $user->hasRole('auditor')` — rol adicional fuera del array, misma familia.
- `ConnectModule/Policies/CallRecordPolicy::update` (`:46-51`): `hasAnyRole(['wfm','director','coordinator'])` como alternativa al ownership — lectura/escritura de llamadas ajenas por rol.
- Contrapunto verificado: `MyTeam`/`RequestManager`/`RealtimeMonitoring` usan `hasAnyRole([...])` solo para **solicitar evaluación global con permiso** (`'schedules.view_all'`, `'operations.view'`); el permiso decide (`ResolverService:97-99`). Ese patrón es correcto y debe ser el modelo de la corrección.
- **Corrección propuesta:** `QualityAccessService::hasGlobalScope` = `resolveContext()->allowsAll()` (permiso/rol admin del resolver) + permiso explícito `quality.access.all` (crear si no existe) en lugar del array; `EvaluationPolicy:125` y `CallRecordPolicy::update` migran a permiso. Tests: global autorizado (permiso) vs denegado (rol sin permiso). No eliminar roles; solo su efecto global.

### C4 — Autorización por `team_id` sin scopes en rutas de lectura/escritura (Media-Alta)
- `EmployeePolicy::viewPerformance` (`PersonnelModule/Policies/EmployeePolicy.php:335-354`): solo roles (`admin,wfm,director,chief,coordinator,supervisor`) + `getManagedTeamIds()`/`isSupervisorOf`/`team_id`. Sin `OrganizationalScopeQueryInterface`. Consumidor: `PerformanceScorecard::mount:43` (`authorize('viewPerformance', Employee::class)`) y `loadPerformance:108` por empleado. Mitigación parcial: modo lista filtra por `resolveVisibleEmployeeIds` (`:130-138`); modo empleado individual depende solo de la policy.
- `EmployeePolicy::delete/forceDelete` (`:109,129`): `isInSameTeam()` como alternativa al scope con permiso `.others` (deuda R4 ya documentada en F5.0; se confirma vigente).
- `ReportPolicy::viewTeam/teamScopeId` (`ReportingModule/Policies/ReportPolicy.php:49-55,103-113`): `team_id` como llave de visibilidad y como `teamScopeId` inyectado en filtros (`ReportGenerator:176`). Mitigado en UI por `scopeFilters`, pero el concepto legacy sigue siendo la llave primaria de la policy.
- **Corrección propuesta:** `viewPerformance` exige además `hasAccessToUnit` de la adscripción vigente (o permiso `employees.view.all`); `delete/forceDelete` y `teamScopeId`: mantener compatibilidad en F5.2.1 solo donde un test demuestre sobre- o sub-autorización; el retiro del concepto `teamScopeId` es F5.4.

### C5 — Actions de exportación/reportes no autorizan por sí mismas (Media)
- `ReportingModule/Actions/Export*Action` (16×, ej. `ExportTeamPerformanceAction:21-24`): leen `EloquentReportDataRepository` directamente, sin `scopeFilters` interno ni `Gate`. Vía HTTP están cubiertas (`ReportGenerator::export` → `Gate reports.export` + `assertReportIsValid` + `applyTeamScope` + `buildFilters→scopeFilters`). Vía invocación directa (otra Action/Job/Command/tinker) con DTO manipulado: sin control. `FetchReportDataAction:19-25` y el repositorio (`resolveScopedFilters` en 5 métodos + `applyOrganizationalScope` histórico) **sí** se autoprotegen cuando `auth()->check()`; sin auth (cola/CLI) no hay identidad que evaluar — por diseño, no defecto.
- `PersonnelModule/Actions/ExportEmployeesAction:16-44`: mismo patrón (`scopeForUser` solo `if (auth()->check())`); vía HTTP cubierta por `EmployeeExportController:19` (`authorize('export')`).
- `GeneratePdf/XlsReportAction`: solo `Gate reports.export` (permiso, sin scope) — correcto como capa, pues el scope viaja en los datos ya filtrados; frágil si se reutilizan con datos sin filtrar.
- **Corrección propuesta:** `Gate::authorize('reports.export', …)` / `('export', Employee::class)` dentro de `FetchReportDataAction` (ya valida categoría) y `ExportEmployeesAction` — defensa en profundidad de una línea, sin cambiar firmas ni DTOs. Tests: invocación directa con usuario sin permiso → 403; con permiso y scope → solo filas del ámbito.

### C6 — `TeamPerformanceSummary::updatedTeamId` no revalida el equipo (Baja)
- `mount` (`TeamPerformanceSummary.php:50-76`) valida `teamId` contra `managedIds`; `updatedTeamId` recarga sin revalidar. El daño está acotado: `loadTeamPerformance:141-147` intersecta empleados con `resolveVisibleEmployeeIds(..., selectedDate)` (histórico ✅). Riesgo residual: agregados de equipo manipulado solo con miembros visibles — sin filtración, pero `teams()` expone `Team::active()` completo cuando `allowsAll()` (correcto) y limitado en otro caso ✅.
- **Corrección propuesta:** extraer la validación de `mount` a método y llamarla en `updatedTeamId` (2–3 líneas). Test Livewire: cambio a equipo fuera de alcance → `teamId` nulo/vacío.

### C7 — `scopeForUser` equipara `employees.edit.all` con lectura global (Baja)
- `EmployeePolicy.php:148`: `allowsAll() || hasPermissionTo('employees.edit.all')` devuelve query sin filtrar. Un permiso de escritura no debería implicar lectura global.
- **Corrección propuesta:** distinguir `view` vs `edit` (usar `'employees.view.all'` como llave de lectura). Requiere verificar consumidores de `scopeForUser` (`ListEmployees:112`, `ExportEmployeesAction:43`) y seeders de permisos antes de tocar. Si hay dependencia real, documentar y mover a F5.4.

---

## 5. Hallazgos no reproducibles / descartados

| ID | Veredicto | Motivo |
|---|---|---|
| DailyReport:283 | No reproducido como defecto | `teamId` (`equipo` en URL) fuera de `allowedTeamIds` → colección vacía (`:286-294`); empleados intersectados con `resolveVisibleEmployeeIds` histórico (`:296-321`); `toggleDetails/focusEmployee` operan sobre snapshots ya acotados (`:216`); `teams()` expone `Team::orderBy` completo **solo** a `isPowerUser` (`CallRecord viewAny`, `:247`). La señal `supervisor_id` se **une** (no sustituye) al scope y su efecto neto requiere prueba con datos (F5.2.1, escenario 6/11) |
| `effectivePermissions` (`hierarchy_level>=99`) | Descartado como bypass | Helper de presentación; sin consumidores de gating encontrados (solo la policy; verificar en F5.2.1 con búsqueda de `effectivePermissions(` — 0 usos fuera de la policy) |
| Bypass global por `Gate::before admin` | Descartado (diseño) | Explícito, único rol, documentado en ADR-004; `hasGlobalAccess` exige además permiso cuando se pasa `$globalPermission` |
| Exports eluden policies | Parcialmente descartado | Rutas HTTP verificadas con `Gate`/policy/scope; queda solo invocación directa (C5) |
| Fallo transitorio en baseline | No reproducible | 1 fallo en 1 de 4 corridas del mismo filtro (74 passed en las otras 3); sin log capturado; se re-evaluará en F5.2.2/F5.5 |

---

## 6. Baseline de pruebas (PostgreSQL `opsis_legacy_testing`, sin cambios de código)

| Suite (filtro) | Resultado |
|---|---|
| `F4Reporting + F4Quality + F4Analytics OrganizationalIntegration` (F5.0) | 8 passed, 32 assertions |
| `F3Operations + EvaluationPolicyScope + QualityPermissions + DailyReportPage + BuildDailyReport + ReportGenerator + RealtimeMonitoring` | **74 passed, 238 assertions** (3 corridas estables; 1 corrida previa con 1 fallo transitorio no reproducido) |
| `F51OrganizationalIntegrity` (F5.1) | 9 passed, 38 assertions (referencia; sin cambios en F5.2.0) |
| Preexistentes conocidos (fuera del filtro anterior) | `TransferEmployeeToTeamActionTest:141`, 2× `EditEmployeeTeamTest`, `P1-2` ya resuelto en F5.1 |

Pint: sin cambios de código en F5.2.0 (no aplica; se ejecutará tras F5.2.1).

---

## 7. Correcciones propuestas (solo F5.2.1, ordenadas por riesgo)

| # | Hallazgo | Cambio mínimo | Tests nuevos |
|---|---|---|---|
| 1 | C1 ComparisonDashboard | Filtrar opciones/selección por `OperationsOrganizationalScopeService`; denegar sin permiso | Scope A vs B, IDs manipulados, usuario sin permiso |
| 2 | C3 roles globales Quality | `hasGlobalScope`→contexto+permiso; migrar `auditor` y `CallRecordPolicy::update` a permiso | Global con permiso ✅ / rol sin permiso ❌, por policy y por Livewire |
| 3 | C5 defensa en Actions | `Gate::authorize` en `FetchReportDataAction` y `ExportEmployeesAction` | Invocación directa sin permiso → 403; con permiso+scope → ámbito |
| 4 | C4 `viewPerformance` | Exigir `hasAccessToUnit` o permiso global | Empleado fuera de unidad, supervisor de otro equipo, global |
| 5 | C6 revalidar equipo | Extraer validación de `mount`, usar en `updatedTeamId` | Livewire cambio a equipo ajeno |
| 6 | C2 descendientes WFM | Solo tras test de exposición; si no hay filtración, documentar y mover a F5.4 | Responsable ve miembros de descendientes sí/no |
| 7 | C7 `edit.all`⇒lectura | Solo tras verificar seeders/consumidores; si hay dependencia, F5.4 | Scope de lectura con solo `edit.all` |
| 8 | R4/`teamScopeId` | Sin cambio en F5.2.1 salvo test que demuestre mala autorización; retiro en F5.4 | — |

Fuera de alcance F5.2.1: C2-sin-evidencia, C7-con-dependencia, retiro `teamScopeId`, F5.3/F5.4, UX.

---

## 8. Riesgos residuales

- C1 es el único defecto con exposición directa por HTTP a cualquier usuario autenticado (agregados por equipo/cola/supervisor). Mitigante: son métricas agregadas, no PII directa; los nombres de equipo son visibles de todos modos en otros listados.
- C3 amplía el conjunto de usuarios con visión global de Quality más allá de lo documentado en ADR-004 (6 roles + auditor + 3 roles en llamadas).
- La divergencia WFM/Operations/Reporting sobre descendientes de responsables (C2) debe unificarse antes de cualquier retiro legacy; hoy cada módulo responde algo distinto a "¿qué ve un responsable?".
- Invocación directa de Actions sin identidad (cola/CLI) seguirá sin scope por diseño; las correcciones C5 cubren solo contexto autenticado.

---

## 9. Dependencias

- Permisos `quality.access.all` (si se crea) y `operations.comparison.view` (si se decide denegar por permiso): requieren `RolesAndPermissionsSeeder` + matriz `06_Permisos.md` (verificar existencia antes de usar).
- `schedules.view_all`, `schedules.approve_requests`, `operations.view`, `reports.*`, `call_records.*`, `employees.*`: existen y respaldan los patrones correctos citados.

---

## 10. Recomendación de ejecución (F5.2.1)

1. Escribir primero los tests que reproducen C1, C3, C5, C4, C6 (deben fallar).
2. Aplicar correcciones mínimas 1–5 del §7.
3. Para C2 y C7, escribir el test de exposición/dependencia antes de decidir código.
4. Regresión: suites §6 + `PersonnelModule` + `WfmModule` afectados + Pint.
5. Si algún test demuestra que C2/C7 no son defectos, moverlos a deuda F5.4 con evidencia.

---

## Criterio de cierre F5.2.0

- ✅ R3/R4 revisados con evidencia archivo:línea (C3/C4).
- ✅ `DailyReport:283` revisado (no reproducido; prueba pendiente tipificada).
- ✅ 13 escenarios revisados contra el resolver y cada consumidor (§3).
- ✅ Bypasses confirmados solo donde hay evidencia (C1, C3, C4, C5; C2/C6/C7 condicionados).
- ⏳ Correcciones y pruebas de seguridad → F5.2.1 tras aprobación.

---

## F5.2.1 — Ejecución (2026-11-30)

Orden ejecutado: C1 → C3 → C5 → C4 → C6/C7 → C2 → DailyReport 6/11. Commits en rama `feature/org-f8-reporting-analytics`.

| Hallazgo | Resultado | Evidencia |
|---|---|---|
| C1 ComparisonDashboard | **Corregido y probado** | `ComparisonDashboard.php`: opciones por dimensión acotadas a `OperationsOrganizationalScopeService` (equipos operativos visibles; supervisores visibles; colas solo global); `selectedIds` intersectados con opciones; `dimension` inválida → vacío. Tests `F52ComparisonDashboardTest` (3) + adaptación de `ComparisonDashboardTest` (admin global preservado). |
| C3 roles globales | **Corregido y probado** | Nuevo permiso `quality.access.all` (seeder: master + director, quality-admin, quality-coordinator, auditor; admin/wfm vía `$allPermissions`). `QualityAccessService::hasGlobalScope` = permiso o `allowsAll()` (sin `GLOBAL_ROLES`). `EvaluationPolicy:125` sin rama `auditor`. `CallRecordPolicy::update` verifica adscripción vigente vía contratos (sin Eloquent cross-module). WFM (`MyTeam` ×2, `ManageScheduleExceptions` ×4, `TeamDashboard` ×3): `hasRole` → `can('schedules.view_all')`. Tests `F52QualityGlobalAccessTest` (4) + `F52WfmRoleBypassTest` (3). Cambio de comportamiento documentado: chief/coordinator sin permiso global usan scopes (remedio: otorgar permiso o scopes). |
| C5 exportaciones directas | **Corregido y probado** | Trait `Actions/Concerns/AuthorizesReportExport::scopedFilters` (`Gate reports.export` + `ReportPolicy::scopeFilters`) aplicado en las 16 `Export*Action`; `ExportEmployeesAction` exige `Gate export`. Sin cambio en rutas HTTP (idempotente: Reporting 68 passed). Tests `F52DirectExportAuthorizationTest` (4). Deuda: `GeneratePdf/XlsReportAction` dependen del llamante (datos ya filtrados); `EmployeeExportDTO` advierte si falta `format` (500 potencial, F5.4). |
| C4 EmployeePolicy | **Corregido y probado** | `viewPerformance`: permiso + scope de adscripción vigente (sin ramas por rol/equipo). `delete/forceDelete`: eliminado fallback `isInSameTeam` (sin consumidores con `.others` salvo admin/wfm, que usan `.all`). Tests `F52EmployeeReportPolicyTest` C4-1/2/3. |
| C4 ReportPolicy | **Sin cambio de código, con evidencia** | `viewAll` por rol revertido tras romper 39 pruebas establecidas: el acceso global por rol en reportes es contrato vigente (roles consumidores con permisos `reports.*`), sin filtración activa (repositorio intersecta scope) ni 403 (scopeFilters F4). Retiro → F5.4 con migración de scopes. Test C4-4 fija: global documentado + unidad manipulada → 403. |
| C6-a `updatedTeamId` | **Descartado con evidencia** | Test `F52ScopeEnforcementTest` C6-a: equipo manipulado no filtra empleados ajenos (intersección por `visibleEmployeeIds`). Sin cambio. |
| C7 `edit.all`⇒lectura | **Corregido y probado** | `scopeForUser` ya no equipara `edit.all` con lectura global. Test C6/C7 C7. Regresión Personnel sin cambios (3+1 preexistentes). |
| C2 descendientes WFM | **Divergencia documentada, sin cambio** | Test `F52ResponsibilityDescendantsTest` fija el estado: WFM incluye descendientes del responsable, Operations no (ADR-005). Sin evidencia de acceso indebido (visibilidad WFM ≠ scope); unificar en F5.4. |
| DailyReport 6/11 | **Verificados, sin cambio** | Tests `F52DailyReportScenariosTest`: supervisor con scope ve subordinados, equipo ajeno → vacío, foco ajeno sin detalle; transferido visible en fecha anterior y ausente en fecha posterior. Observación: con `teamId` dado, los miembros se intersectan por equipo+fecha, no por scope individual (regla de visibilidad por equipo aceptada; documentada). |

Regresión F5.2.1 (PostgreSQL testing): Reporting 68 ✓ · Personnel 55+4 preexistentes ✓ · Operations 59+flake ✓ · Quality 207+4 preexistentes ✓ · WFM 88+17 preexistentes ✓ · Connect 36 ✓ · F4+F51 17 ✓ · Pint passed.
Preexistentes sin cambios: `TransferEmployeeToTeamActionTest:141`, 2× `EditEmployeeTeamTest`, `UpdateEmployeeNullifyTest`, 17 WFM, 4 Quality sampling, flake Realtime (pasa aislado).
