# Coexistencia y transición: Legacy Notifications ↔ NotificationModule

## 1. Resumen ejecutivo

Este documento define la política de coexistencia entre los mecanismos legacy de notificación y el `NotificationModule` de OPSIS durante la estabilización de la Fase 6 (NTF-020..027). Es un artefacto de **análisis y diseño**: no autoriza cambios funcionales, eliminación de listeners legacy ni activación productiva de Webex.

**Estado**: NTF-020..027 implementados y probados funcionalmente; NTF-028 cerró consistencia de catálogo. La fase **no está lista para producción**. Los riesgos principales son duplicidad legacy/NM, diferencias de destinatarios/canales, brechas de cobertura y validación pendiente de Webex real.

**Principio**: no hay equivalencia por mismo evento. Solo hay equivalencia cuando coinciden hecho notificado, destinatario, canal y comportamiento esperado.

## 2. Fuentes inspeccionadas (código = verdad)

- `app/Modules/WfmModule/Providers/ModuleServiceProvider.php` — registro eventos WFM legacy.
- `app/Modules/OperationsModule/Providers/ModuleServiceProvider.php` — registro Operations legacy.
- `app/Modules/NotificationModule/Providers/ModuleServiceProvider.php` — registro NM NTF-020..027.
- `config/notifications.php` — flags NM (enabled, canal webex, cola, delivery, linking).
- `app/Shared/Notifications/BaseNotification.php` — canales legacy via `NotificationConfigService`, fallback database/broadcast (+webex legacy si bot_token/room_id).
- `app/Shared/Services/NotificationConfigService.php`, `app/Modules/CoreModule/Console/Commands/SeedNotificationConfigs.php`, `app/Modules/CoreModule/Models/NotificationConfig.php` — catálogo legacy.
- Listeners NM: `NotifyLeaveRequestCreatedListener`, `NotifyLeaveRequestDecisionListener`, `NotifyShiftSwapListener`, `NotifySchedulePublishedListener`, `NotifyAttendanceIncidentListener`, `NotifyOperationalAlertListener`, `NotifyWorkflowSubmittedListener`.
- Legacy: `SendLeaveRequestNotification`, `SendShiftSwapNotification`, `NotifyShiftSwapApproved`, `NotifyShiftSwapRevoked`, `SendScheduleNotification`, `SendAttendanceIncidentNotification`, `SendAdherenceAlertNotification`, `ApplyShiftSwapToSchedule`, `BaseAlertEvaluator`, `AlertTriggeredNotification`, `AlertEscalatedNotification`.
- Eventos: `LeaveRequestCreated`, `LeaveRequestDecision`, `ShiftSwapRequested/Approved/Revoked/Rejected/Cancelled/Accepted/RejectedByPeer`, `WeeklySchedulePublished`, `ScheduleAssignmentUpdated`, `AttendanceIncidentRegistered`, `AdherenceAlertTriggered`, `AlertTriggered` (Shared, NTF-026), `WorkflowSubmitted`.

## 3. Matriz de coexistencia

Leyenda paridad: **Total** = mismo hecho, destinatarios, canal y comportamiento; **Parcial** = coincide hecho pero difiere destinatario/canal/comportamiento; **Inexistente** = no hay NM; **N/A** = no es notificación sustituible.

| Evento / hecho | Origen | Flujo legacy | Destinatarios legacy | Canales legacy | After commit legacy | Flujo NM | Destinatarios NM | Canales NM | Idempotencia NM | Paridad | Riesgo | Decisión |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `LeaveRequestCreated` | `Wfm\Actions\CreateLeaveRequestAction` (DB tx, dispatch evento) | `Wfm\Listeners\SendLeaveRequestNotification::handleLeaveRequestCreated` (ShouldQueue, sin `afterCommit`) | Manager empleado o supervisor equipo (regla WFM) | Laravel Notification vía `BaseNotification`: database/broadcast por `NotificationConfigService`; webex legacy posible si config default | **No** (`afterCommit` ausente) | `NM\Listeners\Wfm\NotifyLeaveRequestCreatedListener` (ShouldQueue, `afterCommit=true`) | Manager empleado o supervisor equipo vía `RecipientReferences`+`RecipientResolver` | Webex NM (registry→dispatcher→job→canal) | `leave-request-created:{id}`, UK `notification_logs.event_key` | Parcial (hecho/destinatario similar; canal distinto; timing distinto) | Duplicado usuario; legacy pre-commit; pérdida si NM deshabilitado sin legacy | Coexistir temporalmente |
| `LeaveRequestDecision` | `Wfm\Actions\Approve/RejectLeaveRequestAction` (DB tx) | `SendLeaveRequestNotification::handleLeaveRequestDecision` (ShouldQueue, sin afterCommit) | Empleado propietario | database/broadcast (BaseNotification) | No | `NM\Listeners\Wfm\NotifyLeaveRequestDecisionListener` (afterCommit) | Empleado propietario (employeeId) | Webex NM | `leave-request-decision:{id}:{status}` | Parcial (canal/timing distinto) | Duplicado; pre-commit legacy | Coexistir temporalmente |
| `ShiftSwapRequested` | WFM Livewire/Actions (solicitud swap) | `SendShiftSwapNotification::handleShiftSwapRequested` (ShouldQueue, sin afterCommit) | Receptor + supervisor equipo receptor | database/broadcast | No | `NM\Listeners\Wfm\NotifyShiftSwapListener::handleShiftSwapRequested` (afterCommit) | Receptor userId + team supervisor teamId | Webex NM | `shift-swap-requested:{id}` | Parcial (canal/timing; destinatarios alineados a regla real) | Duplicado | Coexistir temporalmente |
| `ShiftSwapApproved` | Aprobación swap WFM | `SendShiftSwapNotification::handleShiftSwapApproved` (requester+recipient) + `NotifyShiftSwapApproved` (requester, manager requester, recipient, manager recipient, approver; mail+in-app; ShouldQueue, sin afterCommit) + `ApplyShiftSwapToSchedule` (sync, operación de negocio) | Varía: requester/recipient/managers/approver según listener | database/broadcast; NotifyShiftSwapApproved también envía Mail | No (listeners cola) / sync Apply | `NM\Listeners\Wfm\NotifyShiftSwapListener::handleShiftSwapApproved` (afterCommit) | Requester+recipient (userIds dedupe) | Webex NM | `shift-swap-approved:{id}` | Parcial (hecho igual; destinatarios NM más acotados; canales distintos; legacy tiene mail/managers/approver) | Duplicado múltiple; pérdida de mail/managers si se retira legacy; Apply no tocar | Coexistir; NO retirar legacy sin decisión funcional |
| `ShiftSwapRevoked` | `Wfm\Actions\RevokeApprovedSwapAction` | `NotifyShiftSwapRevoked` (ShouldQueue, sin afterCommit) | Requester, manager requester, recipient, manager recipient (filtra email) | database/broadcast | No | **Sin integración NM** | — | — | — | Inexistente | Brecha de cobertura | Backlog |
| `ShiftSwapRejected` | Flujo swap WFM | `SendShiftSwapNotification::handleShiftSwapRejected` | Requester+recipient | database/broadcast | No | Sin integración NM | — | — | — | Inexistente | Brecha | Backlog |
| `ShiftSwapCancelled` | Flujo swap WFM | `SendShiftSwapNotification::handleShiftSwapCancelled` | Recipient | database/broadcast | No | Sin integración NM | — | — | — | Inexistente | Brecha | Backlog |
| `ShiftSwapAccepted` | Aceptación peer swap | `SendShiftSwapNotification::handleShiftSwapAccepted` | Requester + managers requester/recipient | database/broadcast | No | Sin integración NM | — | — | — | Inexistente | Brecha | Backlog |
| `ShiftSwapRejectedByPeer` | Rechazo peer swap | `SendShiftSwapNotification::handleShiftSwapRejectedByPeer` | Requester | database/broadcast | No | Sin integración NM | — | — | — | Inexistente | Brecha | Backlog |
| `WeeklySchedulePublished` | `Wfm\Actions\PublishWeeklyScheduleAction` (dispatch) | `SendScheduleNotification::handleWeeklySchedulePublished` (ShouldQueue, sin afterCommit) | Empleados con asignaciones en schedule publicado | database/broadcast | No | `NM\Listeners\Wfm\NotifySchedulePublishedListener` (afterCommit) | Empleados con asignaciones (employeeIds distinct) | Webex NM | `weekly-schedule-published:{id}` | Parcial (destinatarios alineados; canal/timing distinto) | Duplicado | Coexistir temporalmente |
| `ScheduleAssignmentUpdated` | Actualización asignación WFM | `SendScheduleNotification::handleScheduleAssignmentUpdated` (ShouldQueue, sin afterCommit) | Empleado afectado por la asignación | database/broadcast | No | **Sin integración NM** | — | — | — | Inexistente | Brecha; distinto alcance que publicación semanal | Backlog |
| `AttendanceIncidentRegistered` | `Operations\Actions\ReconcileEmployeeAttendanceAction` | `SendAttendanceIncidentNotification` (ShouldQueue, sin afterCommit) | Empleado afectado | database/broadcast | No | `NM\Listeners\Operations\NotifyAttendanceIncidentListener` (afterCommit) | Empleado afectado (employeeIds) | Webex NM | `attendance-incident-registered:{id}` | Parcial | Duplicado | Coexistir temporalmente |
| `AlertTriggered` (activación alerta operacional) | `Operations\Alerts\Evaluators\BaseAlertEvaluator::trigger()` crea nuevo `AlertEvent` y despacha `Shared\Events\AlertTriggered` | `BaseAlertEvaluator::sendNotification()` → `AlertTriggeredNotification` (Laravel notify) por cada trigger; `checkEscalation` → `AlertEscalatedNotification` | Manager/supervisor empleado + roles escalamiento (regla evaluador) | database/broadcast por NotificationConfigService (BaseNotification) | Ejecución dentro de trigger; no listener afterCommit separado | `NM\Listeners\Operations\NotifyOperationalAlertListener` (afterCommit) | Manager/supervisor (employeeId) + usuarios por `escalation_roles` | Webex NM | `operational-alert-triggered:{alert_event_id}` | Parcial (solo activación nueva; NM no cubre re-trigger ni escalación; canal distinto) | Duplicado activación; escalación sin NM; inconsistencia employee_id en alert_events | Coexistir; escalación backlog |
| `AdherenceAlertTriggered` | Evaluador adherencia (evento específico) | `SendAdherenceAlertNotification` (ShouldQueue, sin afterCommit) | Manager/supervisor empleado | database/broadcast | No | Sin integración NM directa (cobertura parcial vía AlertTriggered si pasa por BaseAlertEvaluator; verificar por caso) | — | — | — | Parcial/Inexistente según ruta | Posible brecha o doble ruta | Analizar en NTF-031/032 |
| `WorkflowSubmitted` | `Workflows\Actions\SubmitWorkflowAction` (DB tx, dispatch) | No se detectó listener legacy de notificación equivalente | — | — | — | `NM\Listeners\Workflows\NotifyWorkflowSubmittedListener` (afterCommit) | Aprobadores nivel pendiente actual (mínimo step_order) | Webex NM | `workflow-submitted:{id}` | N/A (sin legacy equivalente detectado) | Bajo; validar expectativa de canal interno | Piloto NM |

## 4. Clasificación de implementaciones legacy

| Implementación | Clasificación | Justificación |
|---|---|---|
| `Wfm\Listeners\ApplyShiftSwapToSchedule` | **CONSERVAR (no notificación)** | Ejecuta operación de negocio: aplica swap físico en asignaciones (`ProcessShiftSwapAction`). No envía notificación. Excluir explícitamente de sustitución/retiro. |
| `SendLeaveRequestNotification` | **CONSERVAR TEMPORALMENTE** | Cubre canal interno database/broadcast usado por UI/campana; NM solo cubre Webex. Paridad parcial. |
| `SendShiftSwapNotification` | **CONSERVAR TEMPORALMENTE** | Cubre múltiples eventos swap y canales internos; NM solo cubre Requested/Approved por Webex. |
| `NotifyShiftSwapApproved` | **CONSERVAR TEMPORALMENTE** | Incluye managers, approver y correo (`Mail::to`); NM no cubre esos destinatarios/canales. Requiere decisión funcional antes de retirar. |
| `NotifyShiftSwapRevoked` | **CONSERVAR TEMPORALMENTE** | Sin equivalente NM; brecha de cobertura. |
| `SendScheduleNotification` | **CONSERVAR TEMPORALMENTE** | Cubre Published y AssignmentUpdated internos; NM solo Published Webex. |
| `SendAttendanceIncidentNotification` | **CONSERVAR TEMPORALMENTE** | Canal interno; NM solo Webex. |
| `SendAdherenceAlertNotification` | **CONSERVAR TEMPORALMENTE** | Ruta específica AdherenceAlertTriggered; revisar solapamiento con NM AlertTriggered. |
| `AlertTriggeredNotification` / `AlertEscalatedNotification` | **CONSERVAR TEMPORALMENTE** | Notificaciones internas de alertas; UI/centro notificaciones puede depender. Escalación sin NM. |
| `BaseAlertEvaluator` | **CONSERVAR (motor de negocio)** | Evalúa reglas, crea/actualiza AlertEvent, cooldown, escalamiento. NM solo consume evento despachado en creación. No sustituible. |

## 5. Brechas identificadas

### 5.1. ShiftSwapRevoked
- **Legacy**: `NotifyShiftSwapRevoked` escucha `ShiftSwapRevoked`, notifica requester/recipient + managers; in-app database/broadcast; ShouldQueue sin afterCommit.
- **NM**: sin listener/registro.
- **Pendiente**: definir destinatarios/canal/paridad; implementar NTF futuro solo tras decisión. No implementar en NTF-029.

### 5.2. ScheduleAssignmentUpdated
- **Legacy**: `SendScheduleNotification::handleScheduleAssignmentUpdated` notifica empleado afectado por la asignación.
- **NM**: solo `WeeklySchedulePublished`; no cubre cambios individuales.
- **Riesgo**: asumir cobertura por publicación semanal causa pérdida de notificación de cambios puntuales.

### 5.3. Escalamiento de alertas
- **Legacy**: `BaseAlertEvaluator::checkEscalation()` crea `AlertEscalation`, notifica `AlertEscalatedNotification` a roles escalados, marca `notified_at`.
- **NM**: `NotifyOperationalAlertListener` escucha `AlertTriggered` despachado solo al crear nuevo `AlertEvent`; no escucha escalaciones.
- **Diferencia**: activación inicial ≠ escalación. No mapear escalación como activación; requiere contrato/evento/clave idempotente separado.

### 5.4. Otros eventos swap legacy
- `ShiftSwapRejected`, `ShiftSwapCancelled`, `ShiftSwapAccepted`, `ShiftSwapRejectedByPeer` tienen handlers legacy en `SendShiftSwapNotification`; NM no los cubre. Backlog según priorización funcional.

## 6. Política de precedencia por evento y canal

| Canal | Responsable actual | NM cubre | Precedencia recomendada | Condición para retiro legacy |
|---|---|---|---|---|
| `database` | Laravel Notifications legacy (`BaseNotification` + NotificationConfigService) | No | **Legacy conserva** | NM debe implementar persistencia/UI interna equivalente y demostrar paridad. |
| `broadcast` | Laravel Notifications legacy | No | **Legacy conserva** | Igual que database. |
| `mail` | Legacy puntual (`NotifyShiftSwapApproved` usa `Mail::to`) | No | **Legacy conserva** | Definir canal mail en NM o confirmar no requerido. |
| `webex` legacy (BaseNotification.toWebex por canal custom, si aplica) | Legacy/config notification | Parcial/indirecto | **No asumir activo**; auditar canal custom real | Verificar si existe canal `webex` Laravel registrado fuera NM. |
| `webex` NM | `NotificationChannelRegistry` → `WebexNotificationChannel` → Job/Dispatcher | Sí (NTF-020..027) | **NM responsable** cuando habilitado y cuenta vinculada | N/A; NM es nuevo camino. |

**Regla anti-duplicidad**: durante transición, se permite coexistencia database/broadcast legacy + webex NM. No se permite doble entrega por el mismo canal para el mismo destinatario/hecho sin aprobación explícita. Antes de retirar legacy, demostrar cobertura del canal a retirar.

## 7. Estrategia de rollout (diseño, no ejecutar)

### 7.1. Preparación
- Verificar `notifications.enabled`, `notifications.channels.webex.enabled`, `services.webex.bot_token/webhook_secret`.
- Confirmar cuentas Webex vinculadas/verificadas para población piloto.
- Confirmar worker de cola `notifications` y observabilidad de `notification_log_deliveries.last_error/status`.
- Validar destinatarios con consultas reales en entorno controlado.
- Verificar que no hay despliegue que elimine legacy.

### 7.2. Activación gradual
Orden propuesto: 1) LeaveRequestCreated, 2) LeaveRequestDecision, 3) ShiftSwapRequested, 4) ShiftSwapApproved, 5) WeeklySchedulePublished, 6) AttendanceIncidentRegistered, 7) AlertTriggered, 8) WorkflowSubmitted.

Por etapa:
- **Entrada**: pruebas automatizadas verdes, cuentas vinculadas piloto, flag NM habilitado en entorno controlado, responsables identificados.
- **Evidencia**: log NM creado, recipient correcto, delivery `delivered` o error observable, sin duplicado no aprobado.
- **Métricas**: entregas delivered/failed/skipped, sin cuenta vinculada, reintentos, latencia, quejas de duplicado.
- **Avance**: 0 errores críticos de destinatario, tasa entrega aceptada, rollback probado.
- **Suspensión**: destinatario incorrecto, duplicado no aprobado, fallas masivas Webex, cola saturada.

### 7.3. Criterios de salida
Evento migrado en NM para canal Webex: paridad funcional aprobada para ese canal. Legacy retirable solo cuando los canales/responsabilidades que cubre estén reemplazados o declarados innecesarios por producto/operación.

## 8. Rollback

- **Desactivación**: `NOTIFICATIONS_ENABLED=false` o `NOTIFICATIONS_WEBEX_ENABLED=false` según alcance; mantener legacy intacto.
- **Antes de desactivar**: capturar conteo deliveries pending/sending/failed y últimos `last_error`.
- **Después**: confirmar legacy sigue generando database/broadcast; confirmar NM no encola nuevas entregas.
- **No hacer**: borrar `notification_logs/*`; son trazabilidad. No purgar colas sin inspección.
- **Criterios**: destinatario incorrecto → desactivar evento/canal inmediato; duplicado masivo → desactivar NM Webex; fallo Webex sostenido → desactivar canal webex.

## 9. Checklist de paridad (reutilizable)

- [ ] Hecho de negocio identificado y origen documentado.
- [ ] Momento de emisión y comportamiento transaccional documentados.
- [ ] Destinatarios coinciden con política aprobada (o diferencia aprobada).
- [ ] Canales requeridos cubiertos (o coexistencia aprobada).
- [ ] Contenido/contexto suficiente y sin datos sensibles innecesarios.
- [ ] Ejecución post-commit verificada.
- [ ] Idempotencia verificada (`event_key`/UK o equivalente).
- [ ] Reintentos/fallos con comportamiento observable.
- [ ] UI interna/campana conserva funcionalidad requerida.
- [ ] Sin duplicidades no deseadas.
- [ ] Evidencia automatizada y/o smoke controlado.
- [ ] Rollback documentado y probado.

## 10. Decisiones pendientes y riesgos

| Tipo | Ítem | Detalle |
|---|---|---|
| Decisión | Precedencia canales internos | ¿NM debe cubrir database/broadcast o seguir siendo Webex-only? |
| Decisión | Destinatarios ShiftSwapApproved | NM notifica requester+recipient; legacy también managers/approver/mail. Definir paridad esperada. |
| Decisión | Escalamiento alertas | ¿Integrar AlertEscalated como NTF separado? |
| Riesgo técnico | `alert_events.employee_id` FK users vs relación Employee | Inconsistencia preexistente; NM mitiga defensivamente. Requiere NTF-032. |
| Riesgo técnico | Legacy sin `afterCommit` | Puede notificar antes de commit/rollback en algunos flujos. |
| Riesgo técnico | Doble canal webex | BaseNotification tiene `toWebex`/fallback; verificar si existe canal Laravel `webex` registrado y su interacción. |
| Riesgo operativo | Cuentas Webex no vinculadas | NM marca skipped; usuarios sin cuenta no reciben Webex. |
| Decisión | `notification_configs` | ¿Catálogo legacy solo informativo o control operativo NM? No acoplar implícitamente. |
| Decisión | Flag `notifications.enabled` | Verificar uso real antes de declararlo feature flag operativo. |

## 11. Backlog posterior

- **NTF-030**: Rollout operativo controlado por evento/entorno, con evidencias.
- **NTF-031**: Cerrar brechas legacy no integradas (ShiftSwapRevoked, Rejected/Cancelled/Accepted/RejectedByPeer, ScheduleAssignmentUpdated, escalación alertas) según priorización.
- **NTF-032**: Contrato canónico `alert_events.employee_id` (diseño, migración, backfill).
- **NTF-033**: Política de precedencia/sustitución de canales internos (database/broadcast/mail) y decisión de alcance NM.

## 12. Restricciones de esta tarea (NTF-029)

- Sin cambios funcionales en código, config, rutas, migraciones, vistas o listeners.
- Sin eliminación/desactivación de legacy.
- Sin commits/push/cambio de rama.
- Documento creado: `docs/architecture/notification-coexistence.md`.

---

## Addendum — NTF-A02 / NTF-B08 / NTF-B07 (Bloque 1)

**Fecha:** 2026-12-02 (contexto de sesión). **Alcance:** política de activación, controles efectivos y coexistencia; sin retiro legacy.

### Actualizaciones de consistencia

- La política operativa definitiva y verificable se documenta en `docs/architecture/notification-policy.md`. Este addendum no reemplaza la auditoría NTF-029; la complementa.
- `notifications.enabled` y `notifications.channels.webex.enabled` ahora tienen consumo operativo en NM mediante `NotificationActivationPolicy`, `DispatchPendingDeliveriesAction` y `ProcessNotificationDeliveryJob`.
- Semántica de deshabilitación temporal: deliveries no se cancelan silenciosamente; dispatcher/job no procesan cuando sistema/canal está deshabilitado; deliveries permanecen `pending` recuperables. `skipped` se reserva para omisiones definitivas (ej. `no-linked-account`).
- `notification_configs.is_enabled` permanece como control legacy; no gobierna NM implícitamente.
- La matriz de coexistencia de la sección 3 sigue vigente como auditoría base. La decisión operativa por evento/canal se consolida en la política nueva.

### Hallazgos históricos preservados

Los hallazgos NTF-029 (brechas, riesgos, clasificación legacy, no equivalencia por mismo evento) permanecen válidos salvo lo explícitamente actualizado arriba.
