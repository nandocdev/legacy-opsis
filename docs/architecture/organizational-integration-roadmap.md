# Roadmap Rector: Integración y Estabilización Organizacional — HorariosWFM

**Fecha de creación:** 2026-11-29  
**Rama base de auditoría:** `feature/org-personnel-unification`  
**Alcance:** 18 módulos en `app/Modules/*`  
**Naturaleza:** Documento rector ejecutable derivado de la auditoría de solo lectura sobre el código fuente actual.

---

## 1. Estado Inicial y Referencia de la Auditoría

HorariosWFM ya cuenta con la infraestructura base de la nueva estructura organizacional (`organizational_units`, `organizational_unit_responsibilities`, `employee_organizational_assignments`, `employee_supervisors`, `user_organizational_scopes` y contratos en `app/Shared/Contracts/*`). Sin embargo, la mayoría de los módulos consumidores siguen operando simultáneamente con modelos legacy (`employees.team_id`, `employees.department_id`, `employees.parent_id`, `teams.supervisor_id`, `departments`, `directorates`).

### Resumen Cuantitativo (18 Módulos Auditados)
- **Módulos con hallazgos bloqueantes:** 11 (`CoreModule`, `OrganizationModule`, `PersonnelModule`, `WfmModule`, `OperationsModule`, `ConnectModule`, `ReportingModule`, `AnalyticsModule`, `QualityModule`, `WorkflowsModule`, `HelpdeskModule`)
- **Módulos con deuda/independientes sin bloqueantes:** 2 (`AuditModule`, `CommunicationsModule`)
- **Módulos independientes limpios:** 5 (`DocumentationModule`, `KnowledgeModule`, `FilesystemModule`, `DirectoryModule`, `GeoModule`)

---

## 2. Arquitectura Objetivo y Fuentes de Verdad

| Concepto | Fuente Oficial | Módulo Propietario | No Confundir Con |
| :--- | :--- | :--- | :--- |
| Estructura jerárquica y cargos | `organizational_units`, `positions` | `OrganizationModule` | `departments`, `directorates`, `teams` |
| Responsable de unidad | `organizational_unit_responsibilities` | `OrganizationModule` | `teams.supervisor_id`, `employee_supervisors` |
| Adscripción organizacional | `employee_organizational_assignments` | `PersonnelModule` | `employees.department_id`, `employees.team_id` |
| Supervisión directa | `employee_supervisors` | `PersonnelModule` | `employees.parent_id`, `organizational_unit_responsibilities` |
| Membresía operativa | `teams`, `team_members` | `PersonnelModule` | Adscripción organizacional |
| Alcance y autorización | RBAC + `user_organizational_scopes` (`OrganizationalScopeResolverService`) | `CoreModule` | Pertenencia a una unidad o equipo |
| Identidad Cisco | `connect_organizational_unit_mappings` | `ConnectModule` | Estructura organizacional institucional |
| Ubicación física | `directory_units` | `DirectoryModule` | `organizational_units` |

**Reglas invariantes:**
1. Nunca asumir `users.id === employees.id`. Toda relación de actor en flujos/tickets/auditoría/autorización debe usar explícitamente el dominio correcto (`users.id` vs `employees.id`).
2. Ningún módulo externo debe consultar modelos Eloquent de otro módulo cuando exista un contrato en `app/Shared/Contracts/*`.
3. Toda escritura crítica debe ejecutarse en `DB::transaction()` y validar autorización en la frontera de ejecución (Policy/Gate).

---

## 3. Inventario de Hallazgos por Módulo

### Ola 1 — Núcleo
- **`CoreModule`:**
  - `SyncOrganizationalResponsibilityScopeListener::revokeOrScheduleEndForDerivedUnitScopes()` (`app/Modules/CoreModule/Listeners/SyncOrganizationalResponsibilityScopeListener.php:128-131`) actualiza `valid_until` directo sin validar `valid_until >= valid_from` (riesgo de `CHECK` constraint).
  - `config/core.php` no existe (`auto_grant_responsibility_scope` queda en `false` por defecto).
  - `EmployeePolicy` reside en `PersonnelModule` en vez de `CoreModule`.
  - `User::employee()` (`User.php:108-111`) y `settings/⚡profile.blade.php:27-53` mantienen acoplamiento directo y lectura de `employee.department`.
  - `OrganizationalScopeResolverService::getAccessibleUnitIds()` (`:45`) filtra `onlyActive: true` incluso en consultas históricas `asOfDate`.
- **`OrganizationModule`:**
  - `Position` CRUD (`PositionForm`, `PositionDTO`, `CreatePositionAction`, `UpdatePositionAction`, Livewire `Create/Edit/List/ShowPosition`) exige `department_id` y nunca escribe `positions.organizational_unit_id`.
  - Rutas legacy `/organization/directorates/*` y `/organization/departments/*` (`Routes/web.php:26-34`) siguen activas y mutan tablas legacy sin sincronizar `organizational_units`.
  - `ManageCatalog` (`app/Shared/Support/ManageCatalog.php:21-57`) usado por `ListPositions`, `ListDepartments`, `ListDirectorates` no ejecuta `authorize()` en `mount()` ni en `delete()` (`authorizeIfNeeded()` es no-op).
  - `organizational_units.head_employee_id` tiene FK a `users(id)` (`2026_08_22_000001:21`).
- **`PersonnelModule`:**
  - `CreateEmployee`, `EditEmployee`, `EmployeeForm`, `StoreEmployeeRequest`, `UpdateEmployeeRequest`, `EmployeeController`, `UpdateEmployeeAction`, `ProcessEmployeeImportChunkAction` dependen de `department_id` y `parent_id` en lugar de `employee_organizational_assignments` y `employee_supervisors`.
  - `EloquentEmployeeRepository::getSubordinateIds()` (`:71-84`) consulta `employees.parent_id`.
  - `EmployeePolicy`: `salaryView()` (`:251`) y `salaryEdit()` (`:263`) omiten scope organizacional; `delete()`/`forceDelete()` (`:99-134`) omiten `hasOrganizationalScopeAccess()`; `view()`/`update()`/`viewPerformance()` siguen usando `team_id` y `getManagedTeamIds()`.
  - `ListEmployees` y `ExportEmployeesAction` no aplican `EmployeePolicy::scopeForUser()` y filtran por `department_id`.
  - `SyncEmployeeDataWithCiscoAction::105-108` muta `$employee->team_id` sin actualizar `team_members`.
  - `EmployeeOrganizationalAssignment` y `EmployeeSupervisor` solo tienen `scopeCurrent()` (`whereNull('valid_until')`), sin `scopeActiveAt($asOfDate)`.
  - `ManageTeamAssignments` carece de `$this->authorize()` interno y `updateSupervisor()` muta sin Action ni transacción.

### Ola 2 — Operación y Telefonía
- **`WfmModule`:**
  - `ManageScheduleExceptions:124-126` inicializa `$this->teamFilter` con `employees.team_id` y luego lo pasa como `organizational_unit_id`.
  - Planning semanal (`WeeklyTeamAssignment`, `AssignTeamWeeklyScheduleAction`, `ImportTeamWeeklyScheduleAction`, `WeeklyPlanningTeams`, `TeamWeeklyPlanning`, `EmployeeWeeklyPlanning`) e Intradía (`ApprovedIntradayPeriod`, `AssignIntradayActivityAction:97`, `ManageIntradayActivities`) siguen anclados a `teams.id`.
  - `LeaveManagement`, `ManagerApprovals`, `SwapManagement`, `WfmSwapApprovals`, `LeaveRequestService`, `ShiftSwapService` usan `team_id` / `getManagedTeamIds()` / `getAllSubordinateIds()`.
  - `WfmOrganizationalScopeService::resolveVisibleEmployeeIds()` (`:132-154`) ignora `$context->allowsAll()`.
  - `RequestManager` pasa `$employee->id` / `$manager->id` a `WorkflowRequest` (que usa `users.id`).
  - `TemporalAssignment` y `ShiftSwapService` usan `Employee::` sin importar la clase; `TeamDashboard` asigna `$this->teams` sin declarar propiedad.
- **`OperationsModule`:**
  - Solo `RealtimeMonitoring` está migrado a contratos organizacionales.
  - `Dashboard`, `ControlTower/*`, `TeamPerformanceSummary`, `PerformanceScorecard`, `IntradayAvailability`, `ComparisonDashboard`, `KpiDashboard`, `AdvancedProductivityDashboard`, `DailyReport` y `BuildDailyReportAction` siguen acoplados a `Team` / `employees.team_id` / `daily_kpis.dim_team_id`.
  - Dashboards (`Dashboard`, `ControlTowerDashboard`, `DataExplorer`, etc.) carecen de `$this->authorize()`.
  - `EloquentAgentPerformanceRepository::getTeamCallRecords()` (`:125,128`) tiene typo `'agent_call_performances.employee_id'`.
- **`ConnectModule`:**
  - `SyncCiscoTeamsWithOrganizationalUnitsAction` y `MapCiscoTeamToOrganizationalUnitAction` tienen 0 invocadores; `CiscoSync` / `CiscoSyncCommand` siguen llamando `SyncEmployeeDataWithCiscoAction`.
  - `GetGeneralDashboardDataAction:70` usa `getAllSubordinateIds()`; `ListCallRecords` carga usuarios sin scope organizacional.

### Ola 3 — Reportes, Analítica, Calidad y Auditoría
- **`ReportingModule`:**
  - `ReportPolicy::teamScopeId()` (`:93-104`) devuelve `employee->team_id ?? 0` ignorando `UserOrganizationalScope` (causa `abort(403)` en `ReportGenerator::applyTeamScope()`). `ReportGenerator::organizationalUnits()` no se renderiza en la vista.
  - `FetchReportDataAction` y las 16 acciones `Export*Action` no validan scope organizacional en la frontera de ejecución.
  - `EloquentReportDataRepository` (13 métodos) hace JOIN a `employees.team_id` actual sin atribución histórica ni `organizational_units`.
- **`AnalyticsModule`:**
  - `RefreshDataMartJob:135` llama `Department::with('directorate')` sin importar `Department` (error fatal), ejecuta `TRUNCATE ... CASCADE`, mezcla `organizational_unit_id` con `departments`, y lee `manager->full_name` sin eager-load.
  - `fact_*`, `DailyKpi` y `EmployeeSnapshot` pierden historia organizacional (`EmployeeSnapshot` guarda campos legacy y nadie lo lee).
  - `CalculateStaffingRequirementsAction` y `GenerateCapacityPlanAction` cargan todas las asignaciones sin aislar por cola/unidad.
- **`QualityModule`:**
  - `quality_queues` consolidado correctamente en `call_queues`.
  - `EvaluationPolicy`, `QualityAccessService` y `Evaluation::scopeVisibleTo` no consultan `OrganizationalScopeQueryInterface`.
  - `FindEligibleCallRecordsAction::visibleEmployeeIds()` (`:191-196`) devuelve `null` (acceso global) si el usuario no tiene `Employee` ni `teams.supervisor_id`.
  - `BuildQualityDashboardAction` solo aplica `$unitEmployeeIds` a `$base` (omite `$inProgress`, `$available`, `$alerts`, etc.) y `QualityDashboard` no expone el filtro.
- **`AuditModule`:**
  - `Employee`, `Role`, `Permission` y `syncRoles()`/`syncPermissions()` no generan `audit_logs`.
  - `AuditLog`, `ListAuditLogs` y `ExportAuditLogsAction` no filtran por `organizational_unit_id`, `employee_id` ni `user_id`/`actor_name`.
  - `AuditLogPolicy` carece de scope organizacional; `ModuleServiceProvider:38` registra `ShiftSwapRevoked` / `AuditShiftSwapRevokedListener` sin importarlos.

### Ola 4 — Flujos, Soporte, Contenido e Independientes
- **`WorkflowsModule`:** `PendingApprovals` (`:28-68`) pasa `$employee->id` en lugar de `Auth::id()` (`users.id`); `WorkflowRequestPolicy` solo valida permisos globales; `WorkflowDelegation` no se consulta en runtime; vista `pending-approvals.blade.php:24` lee `$request->requester?->full_name` sobre `User`.
- **`CommunicationsModule`:** `Home` carga `employee.team`; `ContentModerationPolicy` tiene `TODO` organizacional; `Home::submitShoutout()` y `ContentModerationController::submitForReview()` omiten autorización.
- **`HelpdeskModule`:** `MyTickets`, `ManageTickets` y `ticket-detail.blade.php` comparan `users.id` contra `$employee->id`, y cargan `creator.position` / `first_name` sobre `User`; `HelpdeskTicketPolicy` no tiene scope organizacional; `TicketDetail::addComment()` carece de `Gate::authorize`.
- **Independientes limpios:** `DocumentationModule`, `KnowledgeModule` (`directory_unit_id`), `FilesystemModule`, `DirectoryModule` (`directory_units`), `GeoModule`.

---

## 4. Clasificación y Prioridad de cada Hallazgo

| Prioridad | Categoría | Ítems Clave |
| :--- | :--- | :--- |
| **P0** | Integridad y Seguridad | `SyncOrganizationalResponsibilityScopeListener` (fechas/CHECK), `FindEligibleCallRecordsAction` (bypass `null`), `ReportPolicy`/`ReportGenerator` (scope + exportaciones), `EmployeePolicy` (`salary*`/`delete`), `PendingApprovals`/`RequestManager`/`Helpdesk` (`users.id` vs `employees.id`), `ManageCatalog` y acciones/endpoints sin `authorize()`. |
| **P1** | Fuente de Verdad Organizacional | CRUD `Position` -> `organizational_unit_id`; eliminar escrituras legacy en `PersonnelModule` (`Create/Edit/Update/Import` Employee); `EloquentEmployeeRepository::getSubordinateIds()` -> `employee_supervisors`; `asOfDate` `[valid_from, valid_until)` en `EmployeeOrganizationalAssignment` y `EmployeeSupervisor`; cierre/sincronización de rutas `Directorate`/`Department`. |
| **P2** | Integración Operativa | `WfmModule` (Planning semanal, Intradía, `ManageScheduleExceptions`, `LeaveManagement`, `ManagerApprovals`, `SwapManagement`, `WfmOrganizationalScopeService::allowsAll`); `OperationsModule` (`Dashboard`, `ControlTower/*`, `TeamPerformanceSummary`, `PerformanceScorecard`, `ComparisonDashboard`, `KpiDashboard`, `DailyReport`); `ConnectModule` (`CiscoSync` -> `connect_organizational_unit_mappings`). |
| **P3** | Historia y Analítica | Atribución histórica en `ReportingModule` (`EloquentReportDataRepository`); reparar `RefreshDataMartJob` (eliminar `TRUNCATE CASCADE` destructivo e import `Department`); snapshots SCD2 consistentes; `QualityIntelligence` y `BuildQualityDashboardAction`. |
| **P4** | Desacoplamiento y Limpieza | Eliminar Eloquent cross-module (`User::employee`, `Employee::department`, `OrganizationalUnitResponsibility::assignedByUser`), migrar notificaciones fallback (`team->supervisor`), agregar `Auditable` a `Employee`/`Role`/`Permission` y filtros en `AuditModule`, depurar columnas legacy sin consumidores e ítems independientes (`TemporalAssignment`, `ShiftSwapService`, `AuditModule\ModuleServiceProvider`, etc.). |

---

## 5. Dependencias entre Fases

```text
Fase 0 (fix/org-integrity-security)
  └─► Fase 1 (feature/org-f5-core-cleanup: Organization, Personnel, Core)
        ├─► Fase 2 (feature/org-f6-wfm-integration: WfmModule)
        └─► Fase 3 (feature/org-f7-operations-connect: Operations + Connect)
              └─► Fase 4 (feature/org-f8-reporting-analytics: Reporting + Analytics + Quality)
                    └─► Fase 5 (feature/org-f9-support-integration: Workflows + Helpdesk + Comms + Audit)
                          └─► Fase 6 (feature/org-f10-legacy-cleanup: Depuración final)
```

---

## 6. Plan de Migración y Rollback

- **Estrategia de ramas:** Cada fase nace de la rama anterior ya integrada y validada con tests en PostgreSQL.
- **Reproducibilidad previa:** Antes de corregir cualquier bloqueante, se escribe un test de regresión en Pest que reproduzca el fallo exacto (archivo, método, comportamiento esperado).
- **Rollback por fase:**
  - Cambios de código/policies/Livewire: `git revert` del merge commit de la fase o retorno a la rama base de la fase previa.
  - Migraciones de esquema (p. ej. `positions.organizational_unit_id`, `daily_kpis`, Data Mart): migraciones aditivas primero (dual-read/dual-write temporal si aplica), evitando `DROP COLUMN` hasta Fase 6.
  - `RefreshDataMartJob`: reemplazo de `TRUNCATE ... CASCADE` por carga incremental/transaccional por partición de fechas o tabla staging + swap atómico antes de retirar el mecanismo previo.

---

## 7. Criterios de Aceptación por Fase

1. Toda escritura oficial pasa por la Action/DTO correspondiente dentro de `DB::transaction()`.
2. Toda lectura inter-módulo utiliza los contratos públicos en `app/Shared/Contracts/*`.
3. Cero mezcla de IDs (`teams.id` vs `organizational_unit_id`, `employees.id` vs `users.id`).
4. Scopes organizacionales aplicados en la frontera de ejecución (Livewire, Controllers, Export Actions, Repositories), nunca solo ocultando botones en Blade.
5. Consultas temporales unificadas bajo intervalo semiabierto `[valid_from, valid_until)`.
6. Suite Pest ejecutada contra PostgreSQL sin regresiones ni lazy-loading.

---

## 8. Matriz de Pruebas

| Fase | Suites / Tests Requeridos (Pest / PostgreSQL) |
| :--- | :--- |
| **Fase 0 (P0)** | `P0TemporalAndSecurityIntegrityTest`: (1) `SyncOrganizationalResponsibilityScopeListener` con `valid_until < valid_from` y `config('core.auto_grant_responsibility_scope')`; (2) `FindEligibleCallRecordsAction` usuario sin `Employee` ni `Team` != `null` (retorna vacío / denegado); (3) `ReportPolicy::teamScopeId()` + `ReportGenerator` + `Export*Action` con `UserOrganizationalScope`; (4) `EmployeePolicy` (`salaryView`, `salaryEdit`, `delete`, `forceDelete`) respetando scope; (5) `PendingApprovals`, `RequestManager` y `HelpdeskModule` usando `users.id`; (6) `ManageCatalog`, `ManageTeamAssignments`, `TicketDetail::addComment`, `Home::submitShoutout` bloqueando usuarios sin permiso. |
| **Fase 1 (P1)** | `Position` CRUD con `organizational_unit_id`; `Employee` Create/Edit/Update/Import creando `employee_organizational_assignments` y `employee_supervisors`; `EloquentEmployeeRepository::getSubordinateIds()`; `asOfDate` `[valid_from, valid_until)` en asignaciones, supervisión y scopes. |
| **Fase 2 (P2)** | `WfmOrganizationalScopeService` con `allowsAll()`; `ManageScheduleExceptions`, Planning semanal, Intradía, `LeaveManagement`, `ManagerApprovals`, `SwapManagement` operando con `organizational_unit_id` separado de `teams`. |
| **Fase 3 (P3)** | `Dashboard`, `ControlTower/*`, `TeamPerformanceSummary`, `ComparisonDashboard`, `KpiDashboard`, `DailyReport` bajo scope organizacional; `CiscoSync` usando `connect_organizational_unit_mappings` sin sobrescribir adscripción institucional. |
| **Fase 4 (P4)** | `EloquentReportDataRepository` preservando unidad histórica tras transferencia; `RefreshDataMartJob` sin crash ni pérdida de datos; `QualityDashboard` / `QualityIntelligence` con `UserOrganizationalScope` e historia a fecha `dteval`. |
| **Fase 5** | `WorkflowsModule` (aprobaciones + delegaciones); `HelpdeskModule` (relaciones `User` y scope); `CommunicationsModule` (moderación/creación); `AuditModule` (auditoría de `Employee`/`Role`/`Permission` y filtros). |
| **Fase 6** | Retiro de columnas/rutas legacy y verificación integral de suite completa + `pint`. |

---

## 9. Registro de Decisiones Arquitectónicas (ADR)

1. **Equipos operativos (`teams`) vs. Unidades (`organizational_units`):** `teams` y `team_members` se preservan exclusivamente para agrupación operativa (Cisco/turnos). `organizational_unit_id` es la única fuente de verdad para estructura, adscripción y alcance institucional.
2. **Convención temporal `[valid_from, valid_until)`:** Todos los rangos de vigencia (`organizational_unit_responsibilities`, `employee_organizational_assignments`, `employee_supervisors`, `user_organizational_scopes`) adoptan intervalos semiabiertos `[valid_from, valid_until)`, donde `valid_until IS NULL` representa vigencia abierta y las asignaciones futuras (`valid_from > asOfDate`) no están activas en `asOfDate`.
3. **Independencia de `organizational_unit_responsibilities`:** Cambiar un responsable puede sincronizar scopes derivados (`user_organizational_scopes`), pero nunca transfiere empleados, supervisores, equipos ni otorga permisos RBAC globales ni elimina scopes manuales.
4. **Atribución histórica en Reporting y Analytics:** Prohibido usar `employees.team_id` actual como dimensión histórica o `TRUNCATE ... CASCADE` destructivo. Cada reporte/hecho resuelve la unidad/equipo vigente a la fecha del evento.
5. **Pipeline Cisco (`ConnectModule`):** Separar resolución de mapping (`connect_organizational_unit_mappings`) y sincronización de membresía operativa (`team_members`), prohibiendo sobrescribir adscripciones o responsabilidades institucionales automáticamente.

---

## 10. Control de Avance y Deuda Residual

| Fase | Rama | Estado | Fecha Cierre | Deuda Residual Documentada |
| :---: | :--- | :--- | :---: | :--- |
| 0 | `fix/org-integrity-security` | Completada | 2026-11-29 | — |
| 1 | `feature/org-f5-core-cleanup` | Completada (Parcial UI/rutas legacy) | 2026-11-29 | `StoreEmployeeRequest`/`UpdateEmployeeRequest` y rutas legacy `Directorate`/`Department` |
| 2 | `feature/org-f6-wfm-integration` | Completada | 2026-11-29 | Modelos operativos `WeeklyTeamAssignment`, `ApprovedIntradayPeriod`, `TemporalAssignment` conservan `team_id` |
| 3 | `feature/org-f7-operations-connect` | Completada | 2026-11-29 | `ControlTower/*` widgets secundarios, `OperationalDashboardService`, `ComparisonDashboard::getTeamComparison` y `DataExplorer` conservan métricas legacy `dim_team_id`/`team_id` |
| 4 | `feature/org-f8-reporting-analytics` | Completada | 2026-11-29 | `BuildQualityDashboardAction::filterOptions`/`QualityIntelligence` conservan filtros por equipo operativo; `EloquentReportDataRepository` y `GeneratePdfReportAction` mantienen dependencias de modelos/clases WFM (`WfmModule\Reports\BaseReport`) |
| 5 | `feature/org-f9-support-integration` | Pendiente | — | — |
| 6 | `feature/org-f10-legacy-cleanup` | Pendiente | — | — |

## 11. Fase 5T — Consolidación y Verificación Transversal (iniciativa 2026-11-30)

> Colisión de nomenclatura: el plan original reserva "Fase 5/6" para `support-integration`/`legacy-cleanup`. Esta iniciativa transversal se registra como "5T" sin renombrar lo existente.

| Etapa | Estado | Fecha | Evidencia |
| :---: | :--- | :--- | :--- |
| F5.0 Auditoría transversal | Completada (solo lectura) | 2026-11-30 | `docs/architecture/phase-5-cross-module-audit.md` (rama `feature/org-f8-reporting-analytics`, commit `635bdd3`, árbol limpio) |
| F5.1 Integridad organizacional | Completada | 2026-11-30 | Alta con unidad obligatoria + `F51OrganizationalIntegrityTest` (9 tests); empleado 119 documentado sin tocar datos; 3 fallos preexistentes sin cambios |
| F5.2.0 Auditoría de autorización | Completada (solo lectura) | 2026-11-30 | `docs/architecture/phase-5-authorization-audit.md`; C1,C3,C4,C5 confirmados; DailyReport:283 no reproducido; baseline 74 passed (+1 transitorio no reproducido) |
| F5.2.1 Correcciones de autorización | Completada | 2026-11-30 | C1,C3,C5,C4-EmployeePolicy,C7 corregidos+probados; C4-ReportPolicy/C6-a/C2/DailyReport verificados sin cambio; regresión sin nuevas fallas; Pint passed |
| F5.3.0 Auditoría Reporting & Analytics | Completada (solo lectura) | 2026-11-30 | `docs/architecture/phase-5.3-reporting-analytics-audit.md`; D1–D5 confirmados (R2 histórico, DataExplorer, SCD2 nulo, migrate pendiente); baseline 4 suites; sin cambios de código/datos |
| F5.3.1 D1 Quality histórica + D2 DataExplorer | Completada | 2026-11-30 | `unitId` histórico (`EXISTS [)` vs `dteval`), `by_unit`/`unit_distribution` aditivos, DataExplorer con scope C1 + allowlist + `403` en export; 10 tests F53 verdes; regresión sin nuevas fallas; Pint passed |
| F5.3.1-F Autorización ruta DataExplorer | Completada | 2026-11-30 | `can:analytics.view` en ruta explorer; 3 tests de ruta; flake conocido; Pint passed |
| F5.3.2 CHECKPOINT 0 Auditoría SCD2/migración | Completada (solo lectura) | 2026-11-30 | `docs/architecture/phase-5.3.2-audit.md`; D3 causa raíz + alternativa A; D4 inventario + riesgos; baseline 3 suites |
| F5.3.2 D4 migración + D3 sincronización | Completada | 2026-11-30 | batch 16 verificada (actor externo) + respaldo/restore OK; 2 fixes compatibilidad refresh; listener+sync idempotente; 11 tests SCD2; regresión sin nuevas fallas; Pint passed |
| F5.3.3+ (D5 agregados, forecast/staffing) | Pendiente de aprobación | — | — |

- Baseline F5.0: `F4*OrganizationalIntegrationTest` → 8 passed, 32 assertions (PostgreSQL testing).
- Hallazgo único de integridad: empleado id 119 activo sin adscripción vigente (pendiente F5.1).
- Sin cambios funcionales, migraciones ni correcciones de datos en F5.0.
