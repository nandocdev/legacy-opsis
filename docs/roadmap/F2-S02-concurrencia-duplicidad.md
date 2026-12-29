# F2-S02 — Concurrencia y duplicidad (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 2 — Integridad y consistencia de datos  
**Sprint:** 2.2 — Concurrencia y duplicidad  
**Base:** `develop` @ `89f60d3`  
**Estado:** completado (D-02, D-04, D-05, D-08 cerrados; D-03/D-06/D-09 permanecen en F2-S03)

---

## 1. Tareas del sprint

- [x] **Corregir la inconsistencia de unicidad de `attendance_incidents`.** Migración de `UNIQUE(employee_id, incident_date)` a `UNIQUE(employee_id, incident_type_id, incident_date)` (`attendance_incidents_employee_type_date_unique`).
- [x] **Definir si se permite más de una incidencia por empleado y día.** Decisión ADR-F0-09: **sí, si son tipos distintos**; un mismo tipo/día queda bloqueado por aplicación y BD.
- [x] **Corregir la concurrencia de creación de `ForecastGroup`.** `UNIQUE(group_type, reference_id) NULLS NOT DISTINCT` + consolidación de duplicados históricos; `firstOrCreate` respaldado por índice.
- [x] **Proteger la asignación concurrente de `forecast_versions.version_number`.** `lockForUpdate()` sobre la fila `ForecastGroup` antes de `max+1` en `GenerateForecastAction` e `ImportForecastAction`; `UNIQUE(forecast_group_id, version_number)` como última defensa.
- [x] **Revisar operaciones `firstOrCreate` sin respaldo de índices únicos.** Auditoría completa y política ADR-F0-12; corregido `quality_red_flag_criteria.criterio_text` con unique + dedupe.
- [x] **Revisar procesos de aprobación concurrentes.** Añadidos `lockForUpdate()` en aprobación/rechazo de permisos y bloqueo de la fila `WorkflowRequest` en aprobación/rechazo de workflows, con guarda de estado pendiente.
- [x] **Aplicar bloqueos adecuados donde exista riesgo de carrera.** Forecast (grupo), leave approvals (solicitud), workflow (solicitud + approval), reconciliación attendance vía unique/firstOrCreate.
- [x] **Mantener las restricciones de base de datos como última defensa.** Nuevas constraints únicas en attendance, forecast_groups y red flags; se conservan las existentes de forecast_versions, workflow_approvals y call_records.

## 2. Cambios implementados

### 2.1 `attendance_incidents` (ADR-F0-09)
- Migración `2026_12_29_130000_change_attendance_incidents_unique.php`.
- `ReconcileEmployeeAttendanceAction`: `firstOrCreate` por `(employee_id, incident_type_id, incident_date)`; solo notifica y dispara `AttendanceIncidentRegistered` si `wasRecentlyCreated`.
- Pruebas: `AttendanceIncidentUniquenessTest` (distintos tipos mismo día permitidos; mismo tipo duplicado rechazado), `AttendanceReconciliationTest` (re-ejecución idempotente), `CssrhAttendanceRulesTest`.

### 2.2 Forecast (ADR-F0-10)
- Migración `2026_12_29_130100_add_unique_group_type_reference_to_forecast_groups.php`:
  - Consolida grupos duplicados históricos (conserva el más antiguo, reasigna versiones y renumera colisiones) antes de crear el índice.
  - Crea `forecast_groups_group_type_reference_id_unique` con `NULLS NOT DISTINCT`.
- `GenerateForecastAction` e `ImportForecastAction`: `lockForUpdate()` de la fila de grupo antes de calcular `max(version_number) + 1`.
- Pruebas: `ForecastConcurrencyTest` (unique con `reference_id` y `NULL`, consolidación de duplicados, dos procesos concurrentes reales que generan 1 grupo y versiones `[1, 2]`).

### 2.3 `quality_red_flag_criteria` (ADR-F0-12)
- Migración `2026_12_29_130200_add_unique_criterio_text_to_quality_red_flag_criteria.php`:
  - Consolida criterios duplicados por `criterio_text`, reasigna referencias y elimina conflictos en tablas pivote/únicas.
  - Crea `quality_red_flag_criteria_criterio_text_unique`.
- Auditoría de todos los `firstOrCreate`/`updateOrCreate` documentada en ADR-F0-12; no quedan faltantes activos en flujos revisados.

### 2.4 Aprobaciones concurrentes
- `ApproveLeaveRequestAction` / `RejectLeaveRequestAction`: `lockForUpdate()` sobre la solicitud pendiente; la segunda operación concurrente no encuentra estado `pending` y falla sin duplicar aprobación/evento.
- `ApproveWorkflowAction` / `RejectWorkflowAction`: `lockForUpdate()` sobre `WorkflowRequest`, guarda `status === pending`, y `lockForUpdate()` sobre el `WorkflowApproval` pendiente; serializa aprobaciones de pasos concurrentes y evita transiciones tras rechazo.
- `ApproveShiftSwapAction`/`RejectShiftSwapAction` y `ProcessShiftSwapAction` ya usaban `lockForUpdate()`; revisados.

## 3. Pruebas y validación

- Pruebas nuevas/actualizadas:
  - `tests/Feature/Modules/AnalyticsModule/ForecastConcurrencyTest.php`
  - `tests/Feature/Modules/Operations/AttendanceIncidentUniquenessTest.php`
  - `tests/Feature/Modules/Operations/AttendanceReconciliationTest.php`
  - `tests/Feature/Modules/QualityModule/RedFlagCriteriaUniquenessTest.php`
  - `tests/Feature/Modules/WfmModule/Actions/LeaveRequestActionsTest.php`
  - `tests/Feature/Modules/WorkflowsModule/WorkflowsActionsTest.php`
- Resultados:
  - Forecast/Attendance/Quality/WFM/Workflows (incluye concurrencia real): **41 passed (105 assertions)**.
  - Regresión ampliada con ScheduleModule/Livewire: 6 fallos preexistentes `RoleDoesNotExist` en `WfmSwapApprovalsTest`/`RespondShiftSwapTest` por pruebas con `RefreshDatabase` sin roles sembrados; no relacionados con este sprint.
  - `vendor/bin/pint --dirty --format agent` → OK.
  - `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02.

## 4. Evidencia / ADRs

- `docs/adr/ADR-F0-09-unicidad-attendance-incidents.md`
- `docs/adr/ADR-F0-10-concurrencia-forecast.md`
- `docs/adr/ADR-F0-12-politica-firstorcreate-upserts.md`
- `tests/Support/concurrent_forecast_worker.php`

## 5. Pendientes derivados (F2-S03 / posterior)

- **D-03:** envolver `ReconcileEmployeeAttendanceAction` y sus efectos (notificación/evento) en transacción/`afterCommit`.
- **D-06:** endurecer idempotencia/estado procesado de `ProcessShiftSwapAction` y listener síncrono.
- **D-09:** unificar `after_commit` de colas y listeners.
- **D-07:** otras Actions multi-escritura sin transacción.
- Evaluar constraints únicas para `leave_request_approvals`/`shift_swap_approvals` si se confirma que un único `step_order=1` es la regla definitiva (hoy protegido por lock de solicitud).
- Evaluar `EXCLUDE` de solapamientos en `temporal_assignments`/`schedule_exceptions`/`leave_requests`/`approved_intraday_periods` con regla funcional aprobada.
