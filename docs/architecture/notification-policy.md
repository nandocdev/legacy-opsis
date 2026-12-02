# Política de activación, canales y coexistencia — NotificationModule

## 1. Objetivo y alcance

Este documento define la política operativa de **NTF-A02 (canales/activación)**, **NTF-B08 (controles efectivos)** y **NTF-B07 (coexistencia legacy/NM)** para el `NotificationModule` de OPSIS.

Alcance:
- Activación global y por canal del NotificationModule.
- Separación entre **registro**, **activación/creación de entrega** y **procesamiento**.
- Semántica de estados de delivery.
- Tratamiento de cuentas no vinculadas y errores de proveedor.
- Matriz de coexistencia y precedencia con mecanismos legacy.
- Rollback y riesgos.

Fuera de alcance:
- Cambios funcionales en listeners/notificaciones legacy.
- Eliminación de legacy.
- Integración de brechas backlog (ShiftSwapRevoked, ScheduleAssignmentUpdated, escalamiento alertas, otros swaps).
- Pruebas contra Webex real.

## 2. Arquitectura de activación

Componentes relevantes:
- `config/notifications.php`: fuente de flags NM.
- `App\Modules\NotificationModule\Services\NotificationActivationPolicy`: decisión centralizada.
- `RegisterNotificationAction`: registra log/recipients/deliveries (trazabilidad).
- `DispatchPendingDeliveriesAction`: encola deliveries pendientes elegibles.
- `ProcessNotificationDeliveryJob`: reclama y procesa una delivery.
- `NotificationChannelRegistry` + `NotificationChannelInterface`: resolución de adaptadores.

### Decisión centralizada

`NotificationActivationPolicy` expone:
- `isSystemEnabled()`: `notifications.enabled`.
- `isChannelEnabled(channel)`: `notifications.channels.{channel}.enabled` (default `true` si canal no configurado).
- `canRegister()`: `true` (preserva trazabilidad).
- `canDispatchChannel(channel)`: sistema y canal habilitados.
- `canProcessDelivery(channel)`: sistema y canal habilitados.

Los listeners NM no verifican flags; continúan llamando `RegisterNotificationAction`.

## 3. Separación registro / entrega / procesamiento

| Capa | Responsabilidad | Comportamiento cuando NM/canal deshabilitado |
|---|---|---|
| Registro | Persistir hecho notificado (`notification_logs`, recipients) | Se mantiene. `canRegister()` es `true` para preservar trazabilidad histórica. |
| Activación/creación de entrega | Crear `notification_log_deliveries` por recipient/canal | Se crean deliveries como `pending` para mantener intención y permitir recuperación; no se despachan/procesan mientras esté deshabilitado. |
| Procesamiento | Reclamar y enviar delivery por canal | No se procesa. Dispatcher no encola; Job bailable antes de claim devuelve sin consumir intento. Si ya fue reclamada y se detecta deshabilitación, se libera a `pending` sin quemar intento. |

Rationale: desactivar Webex/NM no debe perder registro histórico ni cancelar silenciosamente pendientes recuperables.

## 4. Semántica de estados

Estados en esquema (`notification_log_deliveries.status`): `pending`, `sending`, `delivered`, `failed`, `skipped`, `cancelled`.

| Estado | Semántica | Terminal | Recuperación automática |
|---|---|---|---|
| `pending` | Elegible para despacho cuando `next_retry_at` es nulo/pasado y política permite. | No | Sí, por dispatcher/job cuando se habilita. |
| `sending` | Reclamada por worker; intento en curso. | No | Sí, dispatcher recupera stale sending a pending por timeout. |
| `delivered` | Confirmada por canal/proveedor. | Sí | No. |
| `failed` | Fallo terminal (no reintentable o intentos agotados). | Sí | No automática; manual solo con criterio operativo. |
| `skipped` | Omisión definitiva/no entregable bajo política actual. | Sí | No automática; requiere intervención manual documentada. |
| `cancelled` | Cancelación explícita. | Sí | No automática. |
| `paused` (semántica) | No existe en esquema. La pausa temporal se representa como `pending` no despachable por política/config (recuperable). | N/A | Sí al reactivar. |

### Motivos usados en `last_error`

- `channel-disabled`: canal deshabilitado al procesar (se libera a pending; no terminal por defecto).
- `system-disabled`: sistema NM deshabilitado (se libera a pending).
- `no-linked-account`: sin cuenta vinculada/verificada elegible para canal que lo requiere. **Skipped terminal**.
- `unknown-channel: {channel}`: canal no registrado. **Failed terminal**.
- Errores de proveedor: `webex-http-*`, `webex-auth-*`, `webex-connection:*`, `webex-misconfigured:*`, `webex-no-destination:*`.

## 5. Configuración y variables de entorno

Fuente: `config/notifications.php`.

| Variable | Default | Efecto |
|---|---:|---|
| `NOTIFICATIONS_ENABLED` | `true` | Kill switch global NM. No afecta legacy. |
| `NOTIFICATIONS_WEBEX_ENABLED` | `true` | Habilita/deshabilita canal Webex NM. |
| `NOTIFICATIONS_QUEUE_CONNECTION` | `null` | Conexión de cola (default Laravel). |
| `NOTIFICATIONS_QUEUE` | `notifications` | Cola dedicada. |
| `NOTIFICATIONS_DELIVERY_MAX_ATTEMPTS` | `5` | Intentos máximos por delivery. |
| `NOTIFICATIONS_DELIVERY_BACKOFF_BASE` | `60` | Backoff base segundos. |
| `NOTIFICATIONS_DELIVERY_BACKOFF_MAX` | `3600` | Backoff máximo. |
| `NOTIFICATIONS_PROCESSING_TIMEOUT` | `900` | Stale sending timeout / uniqueFor. |
| `NOTIFICATIONS_HTTP_TIMEOUT` | `15` | Timeout HTTP Webex. |
| `NOTIFICATIONS_JOB_TIMEOUT` | `120` | Timeout Job. |

`notification_configs.is_enabled` (legacy, tabla `notification_configs`, `NotificationConfigService`) **no controla NM**. Mantiene semántica legacy para canales database/broadcast/mail configurables por ese catálogo.

## 6. Política global de activación

| Operación | NM enabled=true | NM enabled=false |
|---|---|---|
| Registro log/recipients/deliveries | Sí | Sí (trazabilidad; deliveries pendientes no despachables) |
| Dispatch de pending | Sí | No (retorna 0 despachadas; recupera stale opcionalmente no requerido) |
| Procesamiento Job | Sí, si canal habilitado | No; delivery permanece/retorna a pending |
| Entregas ya delivered | Sin cambio | Sin cambio |
| Legacy database/broadcast/mail | Sin cambio | Sin cambio |

## 7. Política por canal

| Condición | Registro | Delivery creada | Dispatch | Procesamiento | Estado/result. |
|---|---|---|---|---|---|
| Global off | Sí | Sí, pending | No | No | Pending recuperable |
| Global on, canal off | Sí | Sí, pending | No | No | Pending recuperable |
| Global on, canal on, cuenta vinculada/verificada | Sí | Sí, pending | Sí | Sí | delivered / pending retry / failed |
| Global on, canal on, sin cuenta vinculada o no verificada | Sí | Sí, pending | Sí | Job omite | skipped `no-linked-account` |
| Global on, canal on, error temporal proveedor | Sí | Sí | Sí | Reintenta | pending + next_retry_at |
| Global on, canal on, error permanente proveedor | Sí | Sí | Sí | Falla | failed terminal |
| Canal desconocido/no registrado | Sí | Sí | Depende config; Job resuelve null | Falla | failed `unknown-channel` |

## 8. Cuentas no vinculadas

- No se envía mensaje real.
- Se registra evidencia: `status=skipped`, `last_error=no-linked-account`.
- No genera reintentos infinitos (terminal).
- Recuperación tras vincular cuenta: **no automática** por defecto. Requiere intervención operativa (recrear delivery o reset manual controlado) porque la delivery está terminal. Debe documentarse antes de usar en producción.

## 9. Matriz de coexistencia legacy/NM

| Evento | Legacy | NM | Destinatarios | Canales legacy | Canal NM | Clasificación | Decisión |
|---|---|---|---|---|---|---|---|
| LeaveRequestCreated | SendLeaveRequestNotification | NotifyLeaveRequestCreatedListener | Similares (manager/supervisor) | database/broadcast | webex | Complementario por canal | Coexistir |
| LeaveRequestDecision | SendLeaveRequestNotification | NotifyLeaveRequestDecisionListener | Empleado | database/broadcast | webex | Complementario por canal | Coexistir |
| ShiftSwapRequested | SendShiftSwapNotification | NotifyShiftSwapListener | Receptor/supervisor | database/broadcast | webex | Complementario por canal | Coexistir |
| ShiftSwapApproved | SendShiftSwapNotification + NotifyShiftSwapApproved + ApplyShiftSwapToSchedule | NotifyShiftSwapListener | NM: requester+recipient; legacy: incluye managers/approver/mail | database/broadcast/mail | webex | Diferencia funcional + complementario | Coexistir; no retirar legacy |
| WeeklySchedulePublished | SendScheduleNotification | NotifySchedulePublishedListener | Empleados asignados | database/broadcast | webex | Complementario por canal | Coexistir |
| AttendanceIncidentRegistered | SendAttendanceIncidentNotification | NotifyAttendanceIncidentListener | Empleado | database/broadcast | webex | Complementario por canal | Coexistir |
| AlertTriggered | BaseAlertEvaluator + AlertTriggered/EscalatedNotification | NotifyOperationalAlertListener | NM parcial; legacy incluye escalación/UI | database/broadcast | webex | Parcial/diferencia funcional | Coexistir; escalación backlog |
| WorkflowSubmitted | No detectado | NotifyWorkflowSubmittedListener | Aprobadores pendientes | — | webex | No equivalente/solo NM | Piloto NM controlado |

## 10. Precedencia por evento

1. **Legacy conserva** canales internos (database/broadcast/mail) hasta paridad demostrada.
2. **NM conserva** Webex como canal externo cuando habilitado.
3. **No se retira** ningún listener legacy por esta política.
4. **ApplyShiftSwapToSchedule** es negocio, nunca retirado por política de notificaciones.
5. **Escalación/activación alertas**: legacy mantiene comportamiento existente; NM solo activación inicial registrada por AlertTriggered.

## 11. Política de recuperación

- Reactivar `NOTIFICATIONS_ENABLED`: dispatcher puede volver a encolar deliveries pending elegibles.
- Reactivar `NOTIFICATIONS_WEBEX_ENABLED`: deliveries webex pending vuelven a ser elegibles.
- Deliveries `skipped` por `no-linked-account`: no auto-recuperables; crear nuevo evento/delivery o reset manual controlado.
- Deliveries `failed` terminales: no auto-recuperables.
- Antes de reactivar en producción, revisar backlog pending/sending/failed y causas.

## 12. Rollback

1. Deshabilitar NM: `NOTIFICATIONS_ENABLED=false` (o canal específico).
2. Mantener workers legacy intactos.
3. No borrar `notification_log_*`.
4. No purgar cola sin inspección.
5. Confirmar que legacy sigue entregando database/broadcast.
6. Validar que no hay nuevos envíos Webex NM.
7. Registrar incidente y causa antes de reactivar.

## 13. Riesgos conocidos

- Duplicidad percibida por usuario si recibe database/broadcast legacy y Webex NM (complementario, debe comunicarse).
- Destinatarios ShiftSwapApproved no equivalentes entre legacy y NM.
- Escalación de alertas sin cobertura NM.
- Cuentas no vinculadas generan skipped terminal; requiere proceso operativo.
- Legacy listeners sin `afterCommit` pueden emitir antes de commit (preexistente).
- `notifications.enabled` default `true` en config; despliegues deben definir intención explícita por entorno.
- `notification_configs` legacy no gobierna NM; posible confusión operativa.

## 14. Backlog pendiente

- NTF-030: rollout operativo controlado.
- NTF-031: brechas legacy no integradas (ShiftSwapRevoked, ScheduleAssignmentUpdated, escalación alertas, swaps restantes).
- NTF-032: contrato canónico `alert_events.employee_id`.
- NTF-033: precedencia/sustitución canales internos.
- Evaluar estado `paused` real en esquema si se requiere pausa operativa granular con UI.
- Definir mecanismo controlado de recuperación para `skipped no-linked-account`.

## 15. Límites NTF-A01 (Administración de tipos — Opción A)

- **Fuente canónica de tipos**: `App\Shared\Enums\NotificationType`.
- **Metadatos**: `NotificationConfigService` expone catálogo tipado (`NotificationTypeMetadataDTO`) con `code`, `label`, `description`, `category`, `suggestedSeverity`, `mandatory`, `available`. No se duplica arbitrariamente el catálogo en DB.
- **Configuración legacy**: `notification_configs` gobierna exclusivamente canales internos legacy consumidos por `NotificationConfigService`/`BaseNotification` (database/broadcast/mail/webex legacy según config). La UI `admin/notifications` edita esta configuración.
- **NM fuera de alcance**: Webex de NotificationModule se gobierna por `config/notifications.php` y `NotificationActivationPolicy`. Cambios en `notification_configs.is_enabled/channels` **no deben** habilitar/deshabilitar deliveries Webex NM.
- **Obligatoriedad**: tipos `mandatory=true` no pueden deshabilitarse desde la UI legacy; la restricción se aplica en servidor.
- **Permisos**: acceso/edición bajo `admin.system`.
