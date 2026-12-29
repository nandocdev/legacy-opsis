# F2-S03 — Transacciones e idempotencia (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 2 — Integridad y consistencia de datos  
**Sprint:** 2.3 — Transacciones e idempotencia  
**Base:** `develop` @ `c76cff1`  
**Estado:** completado (D-03, D-06, D-07, D-09 y D-10 cerrados)

---

## 1. Tareas del sprint

- [x] **Auditar Actions que ejecutan escrituras múltiples.** Auditoría de candidatos D-07 y Actions de aprobación/rechazo/importación/sync; hallazgos documentados y corregidos.
- [x] **Incorporar transacciones en operaciones no atómicas.** `ImportEmployeesAction`, `ImportUccxInboundAction`, `SyncTeamsWithCiscoAction`, `ReorderQueueCriteriaAction`, `ResetUserPassword`, `ReconcileEmployeeAttendanceAction`.
- [x] **Revisar `ReconcileEmployeeAttendanceAction`.** Transacción + efectos (notificación/evento) después del commit de la incidencia; primera ejecución notifica/emite una sola vez.
- [x] **Revisar `ProcessShiftSwapAction` y sus efectos.** Idempotencia con `processed_at`/`processed_by_user_id`, uso de `$approverUserId`, validación de snapshot en todos los días del rango, listener síncrono documentado y protegido por idempotencia.
- [x] **Garantizar idempotencia en importaciones y sincronizaciones.** Pruebas de doble ejecución en UCCX inbound, `SyncCsqRealtimeStatsAction` (upsert) y `SyncTeamsWithCiscoAction`; `ImportEmployeesAction` mantiene detección de duplicados por empleado y batch transaccional.
- [x] **Revisar operaciones de aprobación y rechazo.** Locks de Sprint 2.2 + eventos `LeaveRequestDecision`/`WorkflowApproved`/`WorkflowRejected` despachados después de la transacción; swap mantiene atomicidad aprobación+intercambio.
- [x] **Separar mutaciones de negocio de efectos externos.** Efectos de reconciliación post-commit; notificación de password después de transaction; jobs/listeners con `after_commit`; eventos de aprobación fuera de transacción cuando corresponde.
- [x] **Aplicar `afterCommit` en listeners y trabajos asíncronos.** 17 listeners `ShouldQueue` recibieron `public bool $afterCommit = true`; configuración global de colas `after_commit` por defecto `true`.
- [x] **Revisar la configuración `after_commit` de las colas.** `config/queue.php`: conexiones `database`, `beanstalkd`, `sqs`, `redis` leen `QUEUE_AFTER_COMMIT` con default `true`; `.env.example` documentado.

## 2. Cambios implementados por Action

| Action | Cambio |
|---|---|
| `ReconcileEmployeeAttendanceAction` | `DB::transaction` para creación idempotente; efectos (`AttendanceIncidentNotification` y `AttendanceIncidentRegistered`) post-commit en `dispatchIncidentEffects()` |
| `ProcessShiftSwapAction` | Rechaza reproceso si `processed_at` existe (`false`); valida snapshot en cada día; persiste `processed_at` y `processed_by_user_id`; lock de solicitud y asignaciones |
| `ShiftSwapRequest` / migración | Nuevas columnas `processed_at` y `processed_by_user_id` (FK users nullable) |
| `ApplyShiftSwapToSchedule` | Documentado como listener síncrono intencional para atomicidad; reproceso seguro por `processed_at` |
| `ImportUccxInboundAction` | Chunks de 500 con `DB::transaction` y savepoint por fila; errores de fila no abortan el chunk; actualización idempotente por `cisco_call_id` |
| `ImportEmployeesAction` | Lectura de CSV antes de crear batch; creación de batch en transacción; dispatch de `Bus::batch` fuera de la escritura y marcado `failed` si falla el dispatch |
| `SyncTeamsWithCiscoAction` | `DB::transaction` + `lockForUpdate` por `cisco_team_id`; log/rollback con `Throwable` |
| `ReorderQueueCriteriaAction` | `moveUp`/`moveDown` envueltos en `DB::transaction` con `lockForUpdate` de ambos registros |
| `ResetUserPassword` | Actualización de contraseña en `DB::transaction`; `PasswordChangedNotification` después del commit |
| `ApproveLeaveRequestAction` / `RejectLeaveRequestAction` | `LeaveRequestDecision` despachado fuera de la transacción (tras commit) |
| `ApproveWorkflowAction` / `RejectWorkflowAction` | `WorkflowApproved`/`WorkflowRejected` despachados después de la transacción; mantiene locks de Sprint 2.2 |
| `SaveScheduleExceptionAction` | Auditada: una sola escritura, sin cambios |
| `EnsureRealtimeSyncChainsAction` | Auditada: sin escrituras DB; solo cache + dispatch con `after_commit` global |
| `DispatchPendingDeliveriesAction` | Auditada: `UPDATE` de recuperación + dispatch de Jobs idempotentes; sin cambios |

## 3. Colas y listeners

- `config/queue.php`: `'after_commit' => filter_var(env('QUEUE_AFTER_COMMIT', true), FILTER_VALIDATE_BOOL)` en conexiones persistentes.
- `.env.example`: `QUEUE_AFTER_COMMIT=true` documentado.
- 17 listeners `ShouldQueue` sin propiedad recibieron `public bool $afterCommit = true`:
  - `OperationsModule`: `SendAttendanceIncidentNotification`, `SendAdherenceAlertNotification`.
  - `AuditModule`: 5 listeners de auditoría de leave/swap/schedule.
  - `CommunicationsModule`: `SendCommentNotificationListener`, `SendReactionNotificationListener`, `SendMentionNotificationListener`.
  - `WfmModule`: `NotifyShiftSwapApproved`, `NotifyShiftSwapRevoked`, `SendLeaveRequestNotification`, `SendScheduleNotification`, `SendShiftSwapNotification`.
  - `QualityModule`: `LogFeedbackAudit`, `LogEvaluationAudit`.
- Los 7 listeners de `NotificationModule` ya tenían `$afterCommit = true`; no se duplicó.

## 4. Pruebas y validación

- `tests/Feature/Modules/CoreModule/TransactionQueueHardeningTest.php` (nuevo): `after_commit` de conexiones, `afterCommit` en listeners, `ResetUserPassword` transaccional + notificación.
- `tests/Feature/Modules/Operations/AttendanceReconciliationTest.php`: evento `AttendanceIncidentRegistered` emitido exactamente una vez y sin duplicar en re-ejecución.
- `tests/Feature/Modules/WfmModule/FullShiftSwapFlowTest.php`: `processed_at`/`processed_by_user_id`, segundo `ProcessShiftSwapAction` retorna `false` sin duplicar asignaciones.
- `tests/Feature/Security/CallRecordIdempotencyTest.php`: doble ejecución de importación UCCX mantiene una fila.
- `tests/Feature/Modules/ConnectModule/SyncCsqRealtimeStatsActionTest.php`: doble ejecución del upsert realtime no duplica.
- `tests/Feature/Modules/PersonnelModule/PersonnelOrganizationalIntegrationTest.php`: `SyncTeamsWithCiscoAction` ejecutado dos veces no duplica equipos.
- `tests/Feature/Modules/QualityModule` / `ReorderQueueCriteriaAction`: cambio transaccional sin regresión en pruebas relacionadas.
- Resultados:
  - Suite dirigida F2-S03 (Connect/WFM/Workflows/Operations/Core/Personnel/Security/Auth): **42 passed (124 assertions)**.
  - Regresión ampliada Security/Auth/Connect/ContactCenter/Operations/WFM/Workflows/Core/Personnel/Notification/Quality: **179 passed, 2 skipped (686 assertions)**.
  - `EmployeeImportTest`: fallo preexistente de línea base F0-S02 (importa 0 por falta de unidad organizacional en el fixture), no relacionado con este sprint.
  - `vendor/bin/pint --dirty --format agent` → OK.
  - `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02.

## 5. Evidencia

- `docs/adr/ADR-F0-11-politica-transaccional-efectos-externos.md`
- `database/migrations/2026_12_29_140000_add_processed_fields_to_shift_swap_requests.php`
- `tests/Feature/Modules/CoreModule/TransactionQueueHardeningTest.php`

## 6. Pendientes / observaciones

- `EmployeeImportTest` requiere actualizar su fixture con unidad organizacional (deuda de pruebas heredada de la unificación organizacional, fuera de alcance de este sprint).
- HMAC-02-09/10 continúan bloqueadas por acceso al SBC real.
- Fases posteriores (Fase 3+) mantienen su backlog sin cambios.
