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

## 16. NTF-A03 — Administración de vinculaciones de canales

### Alcance
- Vista administrativa Livewire en NotificationModule: `admin.notification-channel-accounts` (`admin.system`).
- Consulta vinculaciones con búsqueda, filtros por canal/estado, paginación.
- Identifica usuarios sin vinculación activa (`no_linked`).
- Permite desvinculación administrativa **lógica** (`is_active=false`, `unlinked_at`), con confirmación.

### Separación de responsabilidades
- **Autoservicio**: `ManageWebexLink` + `GenerateWebexLinkChallengeAction` + `VerifyWebexLinkCodeAction` + `UnlinkWebexAccountAction` + webhook. Sin cambios.
- **Administración**: `AdminUnlinkChannelAccountAction`, `ListNotificationChannelAccountsQuery`, `ListUsersWithoutChannelAccountQuery`, Livewire admin. No verifica identidades ni activa cuentas no verificadas.
- **Integración externa**: Webex API/webhook existentes; no modificados.

### Estados derivados (sin migración)
- **Verificada**: `is_active=true && is_verified=true`.
- **Pendiente de verificación**: `is_active=true && is_verified=false`.
- **Inactiva/desvinculada**: `is_active=false`.
- **Sin vinculación activa**: usuario sin cuenta activa para el canal (consulta dedicada).

### Integridad y auditoría
- Desvinculación admin: `Gate::authorize('admin.system')`, `lockForUpdate`, transacción DB.
- En la misma transacción: desvinculación lógica, revocación de challenges pendientes, creación de `AuditLog` (`action=admin_unlinked`, before/after, actor, usuario afectado, canal, account id). Sin tokens/secretos.
- No se eliminan registros históricos; UK parciales existentes previenen duplicados activos.

### Deliveries y comportamiento NM
- NM no envía a cuentas inactivas/no verificadas. `ProcessNotificationDeliveryJob` omite con `skipped` / `no-linked-account` cuando no hay cuenta activa verificada.
- Deliveries pendientes creadas antes de desvincular: al procesarse, quedan `skipped no-linked-account` (terminal, con evidencia). No se recuperan automáticamente en NTF-A03.
- `NotificationActivationPolicy`, dispatcher, job y `notification_configs` sin cambios de semántica.

## 17. NTF-A04 — Historial administrativo de entregas

- **Vista**: `admin.notification-deliveries` (`admin.system`), Livewire `ManageNotificationDeliveries`, solo lectura.
- **Listado**: nivel `NotificationLog`, sin duplicar filas por JOIN; resumen por estado/canal de deliveries en la página.
- **Filtros**: rango fechas, tipo, destinatario (nombre/email), canal, estado delivery, severidad. Aplicados por `whereHas`/subconsultas.
- **KPIs**: notificaciones y entregas (total/pending/delivered/failed/skipped/cancelled) sobre el **conjunto filtrado**, calculados por agregación SQL (`count(*) filter ...`), sin cargar todas las deliveries.
- **Estados legibles**: Pendiente (incluye sending), Entregada, Fallida, Omitida, Cancelada.
- **Seguridad**: sin respuestas completas de proveedor/payloads/secretos; sin acciones operativas (reintentar/cancelar/reanudar reservadas a NTF-A05).
- **Compatibilidad**: `GetNotificationLogsQuery` y `NotificationLogFiltersDTO` sin cambios de contrato.

## 18. NTF-A05 — Detalle administrativo de entregas

- **Vista**: `admin.notification-deliveries/{notificationLog}` (`admin.system`), Livewire `ShowNotificationDelivery`, solo lectura.
- **Datos mostrados**: metadata del log (tipo, evento, event_key/id, severidad, estado, fechas reales), destinatarios, entregas por canal/estado, intentos, fechas reales (created/sent/delivered/failed/next_retry_at), external_message_id, last_error seguro.
- **No expuesto**: `response` de proveedor, `context` del log, payloads/tokens/secretos, acciones operativas.
- **Diagnóstico**: etiquetas contextuales solo para códigos conocidos verificables (`no-linked-account`, `unknown-channel*`, `webex-auth-*`, `webex-http-429/5xx/4xx`, `webex-connection:*`, `webex-misconfigured:*`, `webex-no-destination:*`). Otros errores: texto técnico escapado/truncado.
- **Rendimiento**: detalle sin cargar grafo completo; resumen por agregación SQL; entregas paginadas por log; selects acotados.
- **Estados**: `pending` y `sending` independientes; `cancelled` soportado en visualización aunque sin productor actual.
- **Fuera de alcance**: reintentar/reanudar/cancelar, recuperación skipped, cambios de procesamiento.

## 19. NTF-A08 — Seguridad integral

### Alcance auditado
- Superficies admin: `ManageChannelAccounts`, `ManageNotificationDeliveries`, `ShowNotificationDelivery`, rutas `admin.notification-*`, queries y `AdminUnlinkChannelAccountAction`.
- Autoservicio Webex: `ManageWebexLink`, `GenerateWebexLinkChallengeAction`, `VerifyWebexLinkCodeAction`, `UnlinkWebexAccountAction`.
- Webhook: `POST /webhooks/webex`, `WebexWebhookController`, `WebexLinkWebhookService`.
- Datos sensibles: `NotificationLog.context`, `NotificationLogDelivery.response/last_error/external_message_id`.

### Controles verificados/reforzados
- **Autorización**: rutas con `auth` + `can:admin.system`; Livewire admin con `Gate::authorize` en mount/render/acciones; `AdminUnlinkChannelAccountAction` autoriza server-side; queries admin con `Gate::authorize('admin.system')` como defensa en profundidad.
- **Autoservicio**: `GenerateWebexLinkChallengeAction` y `UnlinkWebexAccountAction` rechazan usuario autenticado distinto al dueño (403). ManageWebexLink opera solo sobre `auth()->id()`.
- **IDOR**: admin accede a recursos admin por diseño; no se exponen endpoints personales de historial ajeno. Acciones self-service ligadas al usuario autenticado.
- **Webhook Webex**: fail-closed sin `WEBEX_WEBHOOK_SECRET`. Soporta validación `X-Spark-Signature` (HMAC-SHA1 sobre body crudo) cuando el header está presente; fallback legacy a secreto en payload por compatibilidad. Idempotencia por `webex_message_id`; identidad externa obtenida vía API Webex con bot token, nunca confiada del payload.
- **Vinculación**: códigos con entropía `random_int`, hash SHA-256 almacenado; consumo atómico; revocación de desafíos previos; límite de intentos; TTL; verificación de cuenta externa ya vinculada a otro usuario.
- **Datos sensibles**: `response` y `context` ocultos en serialización de modelos; detalle A05 no expone `response/context`; errores mostrados escapados/truncados; auditoría sin secretos.
- **Auditoría**: desvinculación admin registra `AuditLog` en la misma transacción con actor, before/after, sin secretos.

### Pruebas de seguridad
- `tests/Feature/Modules/NotificationModule/NotificationModuleSecurityTest.php`: 11 pruebas, 30 aserciones (auth rutas/componentes, acciones/queries defensa en profundidad, autoservicio IDOR, no exposición response/context, auditoría, firma X-Spark-Signature válida/inválida, fail-closed).

### Limitaciones / pendientes
- Fallback legacy de webhook por secreto en payload mantiene compatibilidad pero es menos robusto que firma nativa; preferir configurar webhooks con `X-Spark-Signature`.
- No hay rate limiting específico adicional para generación de códigos self-service más allá de auth/sesión; evaluar si se requiere.
- `last_error` puede contener texto de proveedor ya almacenado; UI lo trunca/escapa y solo etiqueta códigos conocidos, pero revisar política de redacción de errores en origen.
- No se auditó infraestructura externa Webex, rotación de secretos, ni configuración de WAF/proxy.
- Hallazgos Medium/Low no bloqueantes se documentan en el reporte NTF-A08.
