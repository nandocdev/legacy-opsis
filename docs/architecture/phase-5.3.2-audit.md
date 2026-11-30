# F5.3.2 — Auditoría Diagnóstica: SCD2, Migración y Data Mart (CHECKPOINT 0)

**Fecha:** 2026-11-30 · **Rama:** `feature/org-f8-reporting-analytics` · **Commit base:** `4df5718`
**Modo:** solo lectura. Cero cambios de código, migraciones, datos o configuraciones.
**Base documental:** `phase-5.3-reporting-analytics-audit.md` (§18 F5.3.1/F), F5.0 (R1–R8), F5.2 (C1–C7), F5.1, ADR-002/003/004/005, `phase-4-module-integration.md`, contratos vigentes. Código verificado en árbol limpio (sin asumir informes previos).

---

## A. Estado general

| Elemento | Estado |
|---|---|
| Rama | `feature/org-f8-reporting-analytics`, árbol limpio |
| Commits F5.3.1 presentes | `eacedca`, `fa46205`, `3fb03ba`, `5a9c6b5`, `4df5718` ✅ |
| Migración `2026_11_29_000010` en `opsis_legacy` | **Pending** (sin objetos parciales: sin `dim_organizational_unit`, sin columnas org, sin índices `*_org_unit_idx`; `daily_kpis_unique` en versión antigua) |
| BD pruebas | PostgreSQL `opsis_legacy_testing` (`migrate:fresh` + seeders por `tests/TestCase.php`) |

### Baseline (PostgreSQL, sin cambios)

| Suite | Resultado |
|---|---|
| AnalyticsModule (incl. F4.1, Data Mart, idempotencia) | 8 passed, 32 assertions |
| F4 Reporting (`F4ReportingOrganizationalIntegrationTest`) + F5.1 (`F51OrganizationalIntegrityTest`) | 11 passed, 44 assertions |
| F5.3 Quality Historical Attribution | 5 passed, 31 assertions |

---

## B. D3 — Ciclo de vida SCD2

### B.1 Flujo actual (código vigente)

1. **Alta** (`PersonnelModule/Actions/CreateEmployeeAction.php:40-109`): una sola `DB::transaction`: `Employee::create()` (:57, dispara `EmployeeObserver::created` → snapshot con `organizational_unit_id = null` porque la adscripción aún no existe) → `AssignEmployeeToOrganizationalUnitAction` (:81, cierra anterior + crea `[valid_from, null)` + `event()` **dentro** de la transacción) → supervisor → `EmployeeCreated` (también intra-TX). Sin oyentes para ninguno de estos eventos (verificado: cero `Event::listen` y cero clases en `PersonnelModule/Listeners/`).
2. **Transferencia** (`TransferEmployeeAction.php:36-92`): TX con `lockForUpdate` (empleado + asignación vigente) + exclusión gist anti-solape (ADR-003); `event(EmployeeTransferred|EmployeeOrganizationalUnitAssigned)` **después** del commit (:71-88, inconsistente con el alta intra-TX). Sin oyentes.
3. **Cierre silencioso** (`EndEmployeeOrganizationalAssignmentAction.php:15-31`): TX que fija `valid_until`, **sin evento**.
4. **Observer** (`PersonnelModule/Observers/EmployeeObserver.php`, registrado en `ModuleServiceProvider:129`):
   - `created` → snapshot inmediato (pre-adscripción en alta).
   - `updated` → solo si `isDirty([department_id, position_id, team_id, supervisor_id, employment_status_id])`; los cambios en `employee_organizational_assignments` **nunca** tocan `employees` → el snapshot inicial nulo **persiste** indefinidamente.
   - `deleted` (soft) → cierra vigente; `restored` → nuevo snapshot; `forceDeleted/deleting` → borra snapshots.
5. **Snapshot** (`AnalyticsModule/Models/EmployeeSnapshot.php`): SCD2 (`valid_from/valid_to/is_current`), escribe `organizational_unit_id` (:100, :119). **Sin consumidores**: ningún lector en `app/` fuera del observer y migraciones (job y KPIs usan asignaciones, no snapshots).

### B.2 Causa raíz

Doble defecto compositivo: (i) el snapshot se crea en `Employee::create()`, antes de que exista la adscripción; (ii) no existe ningún mecanismo posterior que lo sincronice (observer ciego a la tabla de asignaciones + eventos de dominio sin suscriptores). Clasificación F5.3.0 confirmada: **persistente y analítico**, afecta a todas las altas; sin duplicados (flujo `is_current` único) y sin corrupción de hechos (el job no lee snapshots).

### B.3 Respuestas a las preguntas del diagnóstico

- Snapshot inicial: dentro de `Employee::create()`, **pre-commit** (intra-transacción del alta).
- Observer: siempre pre-commit (observers Eloquent corren dentro de la TX que los dispara).
- Adscripción en alta: misma TX, posterior al `create`. En transferencias: TX propia posterior. Si la adscripción falla en el alta → rollback total (incluido el snapshot). Empleado sin adscripción vía Action es imposible (`organizationalUnitRequired`), pero el snapshot nulo ocurre igual por orden de eventos.
- Cambio efectivo de unidad = cierre (`valid_until`) + apertura (`valid_from`) atómicos con `lockForUpdate` + exclusión gist; transferencias futuras = fila con `valid_from` futuro (vigencia no comenzada); retroactivas = `valid_until` pasado en fila cerrada (rango `[)` las excluye del presente).
- Duplicados: unicidad parcial `WHERE valid_until IS NULL` + gist; el observer consulta `is_current` antes de versionar (condición de carrera teórica entre dos `createSnapshot` concurrentes del mismo empleado — sin lock; ventana estrecha, sin evidencia de ocurrencia).
- Carrera observer/listener/job: hoy inexistente (sin listeners; el job no lee snapshots). Aparecería al añadir sincronización sin `afterCommit`/locks.

### B.4 Alternativas evaluadas

| Alternativa | Ventajas | Desventajas / riesgos |
|---|---|---|
| A. Listener de `EmployeeOrganizationalUnitAssigned` + `EmployeeTransferred` (`Event::listen` en provider, precedente `CoreModule:178-181`) que invoque una Action de sincronización | Reutiliza eventos existentes; sin tocar acciones ni observer; convención del proyecto | `Assigned` se despacha intra-TX en el alta (oyente vería estado no confirmado) → exige alinear despacho a post-commit o `afterCommit`/cola |
| B. Listener con `ShouldQueue` o `afterCommit` | Ejecución post-commit garantizada; reintentos | Infraestructura de colas en juego; orden de eventos; más piezas móviles para un volumen bajo |
| C. Observer de `EmployeeOrganizationalAssignment` | Reacción automática a cualquier escritura (incl. `End...`, hoy silencioso) | Acopla Analytics a modelo de Personnel (restricción arquitectónica); dispara en escrituras que no son cambios de unidad vigente (futuras/retroactivas) |
| D. Orquestación desde las Actions de asignación | Explícito, transaccional, testeable | Toca 3 acciones (`Assign`, `Transfer`, `End`); cada nueva vía de escritura debe recordar sincronizar |
| E. Job idempotente de reconciliación | Cubre escrituras directas/backfills; repara deriva | Reintroduce "segundo mecanismo"; latencia; sin schedule hoy para snapshots |

**Recomendada: A (+ `afterCommit` donde falte) con una `SyncEmployeeSnapshotOnAssignmentAction` dedicada** que (i) bloquee (`lockForUpdate`) la fila vigente del snapshot, (ii) cierre la versión actual con `valid_to = valid_from - 1 día` solo si la unidad difiere, (iii) abra la nueva versión con la unidad y `valid_from` del evento, (iv) sea no-op si ya existe versión idéntica (idempotencia ante doble despacho/reintento), (v) ignore asignaciones futuras (vigencia no comenzada) y no reescriba historia ante retroactivas (documentar). Empleados sin adscripción: snapshot explícito sin unidad (no inferir). Transferencias: el evento post-commit de `TransferEmployeeAction` ya es la fuente correcta. `End...` (baja/cierre): requiere despacho de evento nuevo o reutilizar `Transferred` con unidad destino nula — **decisión pendiente**.

### B.5 Plan de implementación propuesto (tras aprobación)

1. Alinear despacho de `EmployeeOrganizationalUnitAssigned` a post-commit en `AssignEmployeeToOrganizationalUnitAction` (como `TransferEmployeeAction:71`).
2. Nueva `SyncEmployeeSnapshotOnAssignmentAction` (TX + `lockForUpdate` + no-op idempotente).
3. Listener `SyncEmployeeSnapshotListener` registrado en `PersonnelModule` provider (sincrónico, precedente CoreModule; evaluar `ShouldQueue` solo si la medición lo justifica).
4. **Sin backfills** (fuera de alcance): solo versiones hacia adelante.
5. Tests: alta con/sin adscripción (la 2.ª solo vía factory directa, no vía Action), adscripción posterior, transferencia, rollback (sin snapshot nuevo), doble despacho, `valid_from` futuro, retroactiva sin reescritura, unicidad `is_current`.

### B.6 Plan de pruebas D3

Los 13 casos del brief, con énfasis en: rollback de TX (el oyente no debe haber versionado), doble ejecución (no-op), concurrencia controlada (dos transferencias mismo empleado), futura/retroactiva, cero duplicados (`is_current` único), consistencia snapshot↔asignaciones↔`dim_employee`.

---

## C. D4 — Migración `2026_11_29_000010`

### C.1 Descripción

Archivo: `app/Modules/AnalyticsModule/Database/Migrations/2026_11_29_000010_create_dim_organizational_unit_and_extend_data_mart.php` (aditiva, reversible). Crea `dim_organizational_unit` ( espejo de unidades activas ); añade `organizational_unit_id` (+ índice `*_org_unit_idx`) a `fact_calls/schedule/quality/absence/agent_interval`, `daily_kpis`, `analytics_employee_snapshot`; añade `organizational_unit_id/name` a `dim_employee`; crea unicidades PG (`fact_calls_source_call_unique`, `fact_quality_source_evaluation_unique`, dos compuestas fecha×intervalo×empleado) y redefine `daily_kpis_unique` con `NULLS NOT DISTINCT` incluyendo la nueva columna. `down()` revierte todo (incl. caída de datos org en facts si se revierte tras operar — riesgo documentado).

### C.2 Dependencias

Tablas base de `000015` (`dim_employee` y dims) y `000016` (facts), `employee_organizational_assignments` (`PersonnelModule 2026_11_27_000010`), `organizational_units` (`OrganizationModule`). Código que **ya la asume** (roto en `opsis_legacy` hasta aplicarla): `RefreshDataMartJob:108` (`dim_organizational_unit`), `:144-147` (`dim_employee` org cols), facts `:279/357/398/448/480/524`, y **`EmployeeObserver::createSnapshot` (:100/:119) → `Employee::create()` falla en dev/prod con `42703 undefined column`** (certeza a nivel esquema; sin escritura de prueba por restricción del checkpoint). En testing (`migrate:fresh`) el esquema está completo: las suites verdes lo confirman.

### C.3 Estado real y riesgos

Pendiente, sin objetos parciales (verificado solo-lectura: `migrate:status` + `information_schema` + `pg_indexes`; conviven índices legacy `org_unit_resp_*` de ADR-005, no relacionados). Riesgos: ventana de fallo si el job corre durante el `ALTER` (locks DDL breves; mitigable en ventana de bajo tráfico); `down()` destructivo de datos org; divergencia si alguien la aplicó en otro entorno (no evidenciada). Riesgo de **no** aplicarla: altas de empleados y refresco del Data Mart inoperativos fuera de testing.

### C.4 Planes (requieren aprobación + entorno autorizado)

- **Precondiciones:** confirmar `opsis_legacy` y conexión, `Pending` vigente, sin objetos parciales, respaldo recuperable verificado, ventana de bajo tráfico, job detenido o tolerante al reintento.
- **Ejecución controlada:** `php artisan migrate --step` o `--path` del archivo (sin `fresh`/`wipe`/rollbacks generales ni migraciones adicionales); registrar salida.
- **Verificación:** `migrate:status` Ran; columnas/índices presentes; alta de empleado de humo en dev; suite AnalyticsModule + F4.1; `daily_kpis_unique` con `NULLS NOT DISTINCT`.
- **Recuperación:** ante fallo, detenerse y documentar; `down()` solo con aprobación (destruye columnas org); restauración desde respaldo como vía principal.

---

## D. Data Mart

Componentes: dims (`dim_organizational_unit/employee/team/department`), facts (calls/schedule/quality/absence/agent_interval + `forecast/staffing`), snapshots (solo observer), `RefreshDataMartJob` (TX única + `pg_advisory_xact_lock` + `WithoutOverlapping`), `CalculateDailyKpisAction` (`updateOrCreate` por tupla), consumidores (Kpi/Comparison/Trends/DataExplorer, §9 F5.3.0). Idempotencia demostrada por diseño + doble ejecución F4.1; concurrencia serializada por locks. Dependencia real de D4: total (dims, facts, snapshots, altas). Integridad: hechos con `organizational_unit_id` nulo hasta D4 (atribución reconstruible vía asignaciones, como hace el job); snapshots divergentes de dims hasta D3. **Observación fuera de alcance:** `fact_forecast/fact_staffing` sin job de refresco en AnalyticsModule (propietario por determinar; no tocar).

## E. Propuesta de implementación (separada)

- **Código (D3):** B.5 (listener + sync action + alineación post-commit). Estimación: 2 archivos nuevos + 2 ediciones + tests.
- **Esquema (D4):** solo la migración auditada, con aprobación y ventana.
- **Datos:** ninguno (sin backfills, sin reescrituras, sin inferencias).
- **Pruebas:** §B.6 + regresión §A + `RefreshDataMartJobTest`.
- **Documentación:** este informe + roadmap + ADR solo si surge decisión arquitectónica nueva.

## F. Decisiones pendientes (requieren aprobación explícita)

1. Aprobar el diseño D3 (alternativa A + `afterCommit`) y el tratamiento de `End...` (¿nuevo evento o `Transferred` con destino nulo?).
2. Autorizar D4: entorno (`opsis_legacy`), ventana, respaldo verificado y ejecutor (el migrate lo ejecuta el usuario o el agente con orden explícita).
3. Política ante retroactivas: no reconstruir (propuesto) salvo orden específica con análisis de impacto.
4. `fact_forecast/fact_staffing`: ¿auditar propietario en otra fase? (propuesto: sí, fuera de F5.3.2).
5. Confirmar que la verificación de humo post-D4 puede crear un empleado de prueba en dev (o vía suite en testing únicamente).
