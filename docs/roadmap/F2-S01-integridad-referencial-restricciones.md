# F2-S01 — Integridad referencial y restricciones (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 2 — Integridad y consistencia de datos  
**Sprint:** 2.1 — Integridad referencial y restricciones  
**Base:** `develop` @ `e32b716`  
**Estado:** completado (D-01 corregido; D-11 auditado y documentado; hallazgos de F2-S02/F2-S03 registrados)

---

## 1. Tareas del sprint

- [x] **Corregir la FK de `alert_events.employee_id`.** Migración, backfill no destructivo, listener simplificado y pruebas de regresión.
- [x] **Revisar las relaciones Eloquent afectadas.** `AlertEvent::employee()` confirma `employees(id)`; evaluadores ya escribían `employee.id`; `NotifyOperationalAlertListener` ahora usa la relación directa; fixture de test corregido de `user_id` a `id`.
- [x] **Auditar FKs entre módulos.** 393 FKs totales; 209 cross-module en 35 pares de módulos; matriz completa y detalle SQL en `docs/architecture/data-ownership-matrix.md` y `docs/roadmap/evidence/F2-S01/schema-audit.json`.
- [x] **Revisar restricciones `UNIQUE`.** 162 índices únicos (25 parciales). Revisados los casos críticos; hallazgos trasladados a F2-S02/F2-S03.
- [x] **Revisar índices compuestos y parciales.** 25 índices únicos parciales validados; 199 columnas líder de FK sin índice dedicado inventariadas como backlog de performance (detalle en JSON).
- [x] **Revisar restricciones PostgreSQL `EXCLUDE`.** 4 constraints revisados (definiciones correctas); candidatos de solapamiento a evaluar en F2-S02 según regla de negocio.
- [x] **Identificar tablas sin restricciones para sus invariantes de negocio.** 15 tablas sin FK/UNIQUE/CHECK/EXCLUDE (excluyendo PK); clasificación y candidatos documentados.
- [x] **Documentar la propiedad de cada tabla y relación cross-module.** `docs/architecture/data-ownership-matrix.md` (221 tablas agrupadas por módulo + 35 pares cross-module) y JSON de evidencia.

## 2. Hallazgos y decisiones

### 2.1 `alert_events.employee_id` (D-01 / ADR-F0-08)

- **Antes:** FK `alert_events_employee_id_foreign` → `users(id)`; dominio esperaba `employees(id)`; listener con workaround dual.
- **Después:** FK → `employees(id) ON DELETE SET NULL` (`2026_12_29_120000_change_alert_events_employee_fk_to_employees.php`).
- **Backfill:** conserva `employees.id` directos; convierte `users.id` legacy a `employees.id` vía `employees.user_id`; los valores sin empleado resoluble se conservan en `context.legacy_alert_event_employee_id` y `employee_id=NULL`.
- **Dato local:** 1 fila (`employee_id=121`, `employees.id=121` existe con `user_id=147`), conservada sin cambios.

### 2.2 FKs y acoplamiento cross-module

- **393 FKs** totales; **209 cross-module** en **35 pares**.
- Pares de mayor volumen: `Inventory → Core` (37), `Quality → Core` (33), `Inventory → Organization` (18), `Quality → Connect` (11), `Communications → Core` (9), `Personnel → Core` (9), `Inventory → Personnel` (8), `Quality → Personnel` (8), `Wfm → Personnel` (8).
- Clasificación: referencias compartidas esperadas a `users`, `employees`/`teams` y `organizational_units`; deuda de acoplamiento a resolver en Fase 4 mediante contratos/read models (empezando por Inventory/Quality/Wfm).
- No se modifican FKs de dominio adicionales en este sprint.

### 2.3 Restricciones `UNIQUE`

- **162 índices únicos**, de los cuales **25 son parciales** (activos, vigencias abiertas, evaluaciones activas, etc.).
- Casos críticos revisados:
  - `call_records.cisco_call_id`: `UNIQUE` simple creado en F1-H; se conserva además el UNIQUE legado `(cisco_call_id, sequence_number)` (redundante pero compatible).
  - `forecast_versions`: existe `UNIQUE(forecast_group_id, version_number)`; la asignación concurrente `max+1` sigue requiriendo lock/secuencia en F2-S02 (D-05).
  - `forecast_groups`: **falta** `UNIQUE(group_type, reference_id)`; se corrige en F2-S02 (D-04).
  - `attendance_incidents`: existe `UNIQUE(employee_id, incident_date)` pero el dominio permite múltiples tipos por día; decisión y ajuste en F2-S02 (D-02/D-03).
  - `analytics_processing_runs`: índice parcial único de ejecución `running` correcto.
  - `agent_state_transitions`: unique `(agent_login_id, transition_time, agent_state)` correcto para sync idempotente.

### 2.4 Índices compuestos y parciales

- Los 25 índices únicos parciales revisados responden a invariantes reales (un activo vigente, una asignación abierta, una evaluación activa por llamada, etc.).
- **199 columnas líder de FK sin índice dedicado** (PostgreSQL no indexa automáticamente el lado referenciante). No se crean índices masivos en este sprint; inventario completo en `schema-audit.json` → `unindexed_fk_leading_columns`.
- Mayores concentraciones: `asset_disposals` (15), `asset_maintenances` (11), `asset_transfers` (11), `asset_audit_items` (10), `asset_audits` (6), `employees` (6), `analytics_employee_snapshot` (5), `asset_assignments` (5), `asset_movements` (5).

### 2.5 Restricciones `EXCLUDE`

Revisadas las 4 existentes (correctas):

| Tabla | Constraint | Definición |
|---|---|---|
| `intraday_activities` | `intraday_no_overlap` | `EXCLUDE (employee_id =, time_range &&)` |
| `employee_organizational_assignments` | `emp_org_assign_no_overlap` | `EXCLUDE (employee_id =, daterange(valid_from, valid_until, '[)') &&)` |
| `employee_supervisors` | `emp_sup_no_overlap` | `EXCLUDE (employee_id =, daterange(valid_from, valid_until, '[)') &&)` |
| `organizational_unit_responsibilities` | `org_unit_resp_no_overlap` | `EXCLUDE (organizational_unit_id =, daterange(valid_from, valid_until, '[)') &&)` |

- Candidatos a evaluar en F2-S02 (requieren decisión funcional): solapamientos en `temporal_assignments`, `schedule_exceptions`/`leave_requests` y `approved_intraday_periods`. No se agregan constraints sin regla de negocio aprobada.

### 2.6 Tablas sin FK/UNIQUE/CHECK/EXCLUDE (sin contar PK)

15 tablas:

- **Framework/infraestructura:** `migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`.
- **Catálogos sin unicidad explícita:** `knowledge_categories`, `knowledge_queues`, `quality_red_flag_criteria` (candidatos a UNIQUE/CHECK según regla de negocio).
- **Analítica/forecast:** `analytics_calendar_dimension` (PK fecha), `forecast_groups` (D-04), `forecast_accuracy`, `fact_forecast`, `fact_staffing` (evaluar unicidad de grain/upsert en F2-S02/F2-S03).

> Nota: el conteo de CHECK en evidencia JSON incluye restricciones `NOT NULL` expuestas por PostgreSQL 18; los CHECK de negocio explícitos son 51.

## 3. Pruebas y validación

- `tests/Feature/Modules/OperationsModule/AlertEventEmployeeForeignKeyTest.php` (nuevo): rechazo de `employee_id` inexistente por FK y backfill legacy `users.id → employees.id` + preservación de huérfano en `context`.
- `tests/Feature/Modules/NotificationModule/NotifyOperationalAlertListenerTest.php` actualizado a `employee_id = employee.id`.
- Comandos:
  - `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Modules/OperationsModule/AlertEventEmployeeForeignKeyTest.php tests/Feature/Modules/NotificationModule/NotifyOperationalAlertListenerTest.php --compact` → **6 passed (18 assertions)**.
  - Regresión Operations/Notification/Security/Auth/Connect/ContactCenter → **141 passed, 2 skipped, 2 fallos preexistentes** en `TimelineWidgetTest` por selectores/textos de vista (`bg-red-500`, `Sin eventos relevantes`) tras el cambio de UI `b379b01`; no relacionados con la FK ni con el listener, vista no modificada.
  - `vendor/bin/pint --dirty --format agent` → OK.
  - `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02.

## 4. Evidencia generada

- `docs/architecture/data-ownership-matrix.md` — 221 tablas por módulo + matriz 35 pares cross-module.
- `docs/roadmap/evidence/F2-S01/schema-audit.json` — inventario completo de FKs, matriz cross-module, índices únicos/parciales, EXCLUDE, CHECK, tablas sin restricciones y columnas FK sin índice.
- `docs/adr/ADR-F0-08-alert-events-employee-fk.md` — decisión de migración de FK y backfill.

## 5. Pendientes derivados (F2-S02 / F2-S03 / F4)

- F2-S02: `forecast_groups` unique `(group_type, reference_id)` (D-04), `forecast_versions` lock/seq (D-05), `attendance_incidents` cardinalidad (D-02/D-03), evaluar EXCLUDE de solapamientos y unicidad de catálogos/analytics.
- F2-S03: transacciones/idempotencia en importaciones y sync (D-07/D-10 restantes).
- F4: reducir 209 FKs cross-module mediante contratos/read models.
- Performance: evaluar índices para columnas FK de alto uso (Inventory/Employees/Analytics) con métricas reales.
