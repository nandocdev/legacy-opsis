Excelente. La idea de WFM Alerts encaja muy bien con la arquitectura modular de OPSIS. Yo no lo trataría simplemente como un bot de Webex que envía mensajes, sino como un canal de notificaciones de eventos de dominio, con Webex como adaptador de entrega.

El bot no debería conocer las reglas de negocio de OPSIS. Debería recibir notificaciones y entregarlas.

Esto permite que cualquier módulo del sistema genere un evento y, si ese evento amerita una notificación, OPSIS la envíe al usuario, grupo o espacio de Webex correspondiente.
1. Arquitectura propuesta
OPSIS — Módulos de dominio
WFM · Operations · Connect · Personnel · Quality · Workflow
Eventos de dominio
EmployeeCreated · AttendanceIncidentRegistered · SchedulePublished...
Notification Application Layer
Listeners · Notification Dispatcher · Policies · Recipient Resolver

Notification Registry
Eventos, destinatarios, estado y trazabilidad

Queue / Jobs
Entrega asíncrona, reintentos y control



Webex Notification Channel










Webex Bot
API · Mensajes · Spaces


Usuario
DM

Supervisor
DM

Space
Equipo




2. ¿Qué eventos podría notificar OPSIS?
La clave sería construir el catálogo de notificaciones a partir de los eventos reales de los módulos.
Leyenda: ✅ existe en código · ⚠️ propuesto (no existe en código) · 🔄 existe con otro nombre · 🧩 sin evento, notificación directa.

PersonnelModule — 11 eventos reales (`app/Modules/PersonnelModule/Events/`)
Evento	Notificación	Estado / Origen real
EmployeeCreated	Nuevo empleado registrado	✅ `CreateEmployeeAction.php:102`
EmployeeUpdated	Datos del empleado actualizados	✅ `UpdateEmployeeAction.php:62`, `TransferEmployeeToTeamAction.php:66,87,117`
EmployeeDeleted	Baja de empleado	✅ `DeleteEmployeeAction.php:18`
TeamUpdated	Cambios en equipo	✅ `UpdateTeamAction.php:35`
TeamStatusToggled	Equipo activado/desactivado	✅ NUEVO — `ToggleTeamStatusAction.php:29`
EmployeeTransferred	Cambio de equipo / unidad	🔄 NUEVO — reemplaza a `EmployeeAssignedToTeam` propuesto. `TransferEmployeeAction.php:73` (payload: previous/newUnitId, reason)
EmployeeOrganizationalUnitAssigned	Asignación a unidad organizativa	✅ NUEVO — `AssignEmployeeToOrganizationalUnitAction.php:69`
EmployeeOrganizationalAssignmentEnded	Fin de asignación organizativa	✅ NUEVO — `EndEmployeeOrganizationalAssignmentAction.php:38`
EmployeeSupervisorAssigned	Supervisor asignado	✅ NUEVO — `AssignEmployeeSupervisorAction.php:85`
EmployeeSupervisorChanged	Cambio de supervisor	✅ NUEVO — `AssignEmployeeSupervisorAction.php:77`
EmployeeSupervisorRemoved	Supervisor retirado	✅ NUEVO — `RemoveEmployeeSupervisorAction.php:41`
EmployeeAssignedToTeam	Cambio de equipo	⚠️ NO EXISTE — usar `EmployeeTransferred` / `EmployeeOrganizationalUnitAssigned`

WfmModule + Shared Events — 13 eventos reales (`app/Shared/Events/`, disparados desde WfmModule)
Evento	Notificación	Estado / Origen real
LeaveRequestCreated	Nueva solicitud de vacaciones/permisos	🔄 existe como `LeaveRequestCreated` (no `LeaveRequestSubmitted`). `CreateLeaveRequestAction.php:31`
LeaveRequestDecision (approved)	Solicitud aprobada	🔄 existe como `LeaveRequestDecision(status=approved)` (no `LeaveRequestApproved`). `ApproveLeaveRequestAction.php:35`
LeaveRequestDecision (rejected)	Solicitud rechazada	🔄 existe como `LeaveRequestDecision(status=rejected)`. `RejectLeaveRequestAction.php:35`
ShiftSwapRequested	Solicitud de cambio de turno	✅ `RequestShiftSwap.php:173`, `SwapManagement.php:798`
ShiftSwapAccepted	Solicitud aceptada por par	✅ NUEVO — `SwapRequestHistory.php:123`, `SwapManagement.php:345`
ShiftSwapRejectedByPeer	Solicitud rechazada por par	✅ NUEVO — `SwapRequestHistory.php:195`, `SwapManagement.php:387`
ShiftSwapApproved	Cambio de turno aprobado	✅ `ApproveShiftSwapAction.php:43` (3 listeners: aplica swap + mail + notificación)
ShiftSwapRejected	Cambio rechazado por WFM	✅ NUEVO — `RejectShiftSwapAction.php:43`
ShiftSwapCancelled	Solicitud cancelada por empleado	✅ NUEVO — `SwapRequestHistory.php:86`, `SwapManagement.php:449`
ShiftSwapRevoked	Intercambio aprobado revocado	✅ NUEVO — `RevokeApprovedSwapAction.php:83`
WeeklySchedulePublished	Horario publicado	🔄 existe como `WeeklySchedulePublished` (no `SchedulePublished`). `PublishWeeklyScheduleAction.php:32`
ScheduleAssignmentUpdated	Cambio puntual de asignación	✅ NUEVO — `UpdateEmployeeDayAssignmentAction.php:35`, `AssignTeamWeeklyScheduleAction.php:120`
ScheduleExceptionCreated	Excepción de horario registrada	⚠️ NO EXISTE como evento (solo `SaveScheduleExceptionAction` sin dispatch)

OperationsModule — 2 eventos + subsistema Alerts (sin eventos Laravel)
Evento	Notificación	Estado / Origen real
AttendanceIncidentRegistered	Incidencia de asistencia	✅ `ReconcileEmployeeAttendanceAction.php:154`
AdherenceAlertTriggered	Incidencia de adherencia	✅ pero MUERTO — registrado en Provider, jamás disparado. Reemplazado por `Alerts/`
AlertTriggered (notificación directa)	Alerta operacional	🧩 NUEVO — sin evento intermedio. `BaseAlertEvaluator::trigger()` → `AlertTriggeredNotification` (reglas: `adherence.alert`, `agent.no_login`, `agent.break_exceeded`, `agent.lunch_exceeded`, `agent.unexpected_logout`, `agent.upcoming_shift_reminder`)
AlertEscalated (notificación directa)	Workflow escalado / alerta escalada	🧩 NUEVO — `BaseAlertEvaluator::checkEscalation()` → `AlertEscalatedNotification` por rol
OperationalAlertTriggered	Alerta operacional	⚠️ NO EXISTE — usar `AlertTriggered`
QueueThresholdExceeded	Umbral de cola superado	⚠️ NO EXISTE — cubrir con `AlertRule event_type` futuro
AgentAdherenceAlert	Incidencia de adherencia	⚠️ NO EXISTE con ese nombre — usar `AdherenceAlertTriggered` (muerto) o regla `adherence.alert`
StaffingCoverageAlert	Déficit de cobertura	⚠️ NO EXISTE

ConnectModule — 1 evento real
Evento	Notificación	Estado / Origen real
SyncFailed	Fallo en integración / sincronización	🔄 NUEVO — reemplaza a `IntegrationFailureDetected`. `app/Shared/Events/SyncFailed.php` disparado en 7 sitios (`CuicRealtimeSyncJob.php:50`, `CuicSyncCommand.php:95,165`, `FinesseSync*`, `AutoImportUccxCommand.php:108`) → `SendSyncFailedNotification` a `ferncastillo@css.gob.pa`
CallRecordCreated	Nuevo registro de llamada	⚠️ NO EXISTE
QueueStatusChanged	Cambio de estado de cola	⚠️ NO EXISTE
ChannelIncidentDetected	Incidencia de canal	⚠️ NO EXISTE

QualityModule — 8 eventos reales (`app/Modules/QualityModule/Events/`)
Evento	Notificación	Estado / Origen real
EvaluationCreated	Evaluación finalizada	🔄 existe como `EvaluationCreated` (no `EvaluationCompleted`). `StoreEvaluationAction.php:221`, `FinalizeEvaluationAction.php:38` vía `afterCommit`
FeedbackAdded	Feedback enviado	🔄 existe como `FeedbackAdded` (no `EvaluationFeedbackSubmitted`). `StoreFeedbackAction.php:45`
CalibrationCreated	Calibración programada/registrada	🔄 existe como `CalibrationCreated` (no `CalibrationSessionScheduled`). `StoreCalibrationAction.php:49`
CoachingSessionScheduled	Coaching programado	✅ NUEVO — `ScheduleCoachingSessionAction.php:42`
CoachingSessionCompleted	Coaching completado	✅ NUEVO — `CompleteCoachingSessionAction.php:56`
CoachingCommitmentAssigned	Compromiso asignado	✅ NUEVO — `CreateCoachingCommitmentAction.php:56`
ImprovementPlanCreated	Plan de mejora creado	✅ NUEVO — `CreateImprovementPlanAction.php:92`
CriteriaVersionCreated	Nueva versión de criterios	✅ NUEVO — `CreateCriteriaVersionAction.php:46` (solo auditoría)

WorkflowsModule — 3 eventos reales, sin listeners (`app/Modules/WorkflowsModule/Events/`)
Evento	Notificación	Estado / Origen real
WorkflowSubmitted	Aprobación pendiente	🔄 existe como `WorkflowSubmitted` (no `ApprovalRequested`). `SubmitWorkflowAction.php:37`
WorkflowApproved	Aprobación completada	🔄 existe como `WorkflowApproved` (no `ApprovalCompleted`). `ApproveWorkflowAction.php:34` (solo cuando no quedan pasos pendientes)
WorkflowRejected	Aprobación rechazada	✅ NUEVO — `RejectWorkflowAction.php:30`
ApprovalAssigned	Aprobación asignada	⚠️ NO EXISTE (extensible: notificar a `approverIds` al crear `WorkflowApproval`)
WorkflowEscalated	Workflow escalado	⚠️ NO EXISTE

OrganizationModule — 14 eventos reales, SIN catálogo previo (`app/Modules/OrganizationModule/Events/`)
Evento	Notificación	Estado / Origen real
OrganizationalUnitCreated	Unidad organizativa creada	✅ NUEVO — `CreateOrganizationalUnitAction.php:46`
OrganizationalUnitUpdated	Unidad actualizada	✅ NUEVO — `UpdateOrganizationalUnitAction.php:47`
OrganizationalUnitMoved	Unidad movida de padre	✅ NUEVO — `MoveOrganizationalUnitAction.php:65`
OrganizationalUnitActivated / Deactivated	Unidad activada/desactivada	✅ NUEVO — `Activate/DeactivateOrganizationalUnitAction.php`
OrganizationalUnitResponsibleAssigned / Changed / ResponsibilityEnded	Responsable asignado/cambiado/cesado	✅ NUEVO — `Assign/Change/End...ResponsibleAction.php` → consume `CoreModule SyncOrganizationalResponsibilityScopeListener`
DepartmentUpdated / DepartmentStatusToggled	Departamento actualizado / activado	✅ NUEVO — legacy `Update/ToggleDepartmentAction.php`
DirectorateUpdated / DirectorateStatusToggled	Dirección actualizada / activada	✅ NUEVO — legacy
PositionUpdated / PositionStatusToggled	Cargo actualizado / activado	✅ NUEVO — legacy

InventoryModule — 36 eventos reales, SIN catálogo previo (`app/Modules/InventoryModule/Events/`, `readonly class` sin Dispatchable, sin listeners)
Evento	Notificación	Estado / Origen real
AssetRegistered / AssetUpdated	Activo registrado / actualizado	✅ NUEVO — `Create/UpdateAssetAction.php`
AssetAssigned / AssetReturned	Activo asignado / devuelto	✅ NUEVO — `Assign/ReturnAssetAction.php`
AssetTransferRequested / Transferred / Approved / Rejected / Cancelled	Transferencia solicitada / ejecutada / aprobada / rechazada / cancelada	✅ NUEVO (5) — `Create/Approve/Reject/CancelAssetTransferAction.php`
AssetMaintenanceRequested / Scheduled / Started / Received / Completed / Closed / Cancelled	Mantenimiento solicitado / programado / iniciado / recibido / completado / cerrado / cancelado	✅ NUEVO (7) — `Create/Schedule/Start/Receive/Complete/Close/CancelAssetMaintenanceAction.php`
AssetAuditCreated / Scheduled / Started / SubmittedForReview / Approved / Rejected / Cancelled / Closed	Auditoría creada / programada / iniciada / enviada a revisión / aprobada / rechazada / cancelada / cerrada	✅ NUEVO (8) — `Create/Schedule/Start/...AssetAuditAction.php`
AssetAuditItemVerified / FindingRegistered / FindingResolved	Ítem verificado / hallazgo registrado / resuelto	✅ NUEVO (3)
AssetDisposalCreated / Submitted / ReviewStarted / Assessed / Approved / Rejected / Cancelled / Executed	Baja creada / enviada / en revisión / evaluada / aprobada / rechazada / cancelada / ejecutada	✅ NUEVO (8) — `Create/Submit/...AssetDisposalAction.php`

CommunicationsModule — 5 eventos reales, SIN catálogo previo (`app/Modules/CommunicationsModule/Events/`)
Evento	Notificación	Estado / Origen real
MentionCreated	Mención a usuario	✅ NUEVO — `Mention.php:112 (booted::created)` + `ProcessMentionsAction.php:64` (riesgo doble dispatch) → `SendMentionNotificationListener`
CommentCreated	Comentario creado/publicado	✅ NUEVO — `CreateCommentAction.php:37`, `Comment.php:96 publish()` → `SendCommentNotificationListener`
ReactionAdded	Reacción agregada	✅ NUEVO — `ToggleReactionAction.php:50`, `Reaction.php:75` → `SendReactionNotificationListener`
CommentDeleted	Comentario eliminado	✅ NUEVO — sin listener (`Comment.php:115`)
ReactionRemoved	Reacción retirada	✅ NUEVO — sin listener (`ToggleReactionAction.php:38`)

Módulos SIN eventos de dominio propios (verificado por grep):
- HelpdeskModule, DirectoryModule, KnowledgeModule, GeoModule, ReportingModule, DocumentationModule, FilesystemModule: sin `Events/`, sin `event()`/`dispatch()`, sin listeners/notificaciones.
- AnalyticsModule: sin eventos propios; consume `EmployeeOrganizationalUnitAssigned|EmployeeTransferred|EmployeeOrganizationalAssignmentEnded` → `SyncEmployeeSnapshotListener`.
- AuditModule: sin eventos propios; consume 5 Shared (`LeaveRequestCreated`, `LeaveRequestDecision`, `WeeklySchedulePublished`, `ShiftSwapApproved`, `ShiftSwapRevoked`) → listeners `Audit*Listener` (`ShouldQueue`, escriben `AuditLog`).
- CoreModule: sin eventos propios; consume `OrganizationalUnitResponsibleAssigned/Changed/Ended` → `SyncOrganizationalResponsibilityScopeListener` + `Login` framework → `UpdateLastLoginAtListener`. Notificaciones directas (`ResetPassword`, `PasswordChanged`, `MaintenanceMode`) sin evento.

Estos son eventos propuestos para el catálogo, no una afirmación de que todos existan actualmente en el código. La columna Estado indica verificación contra código al 2026-12-01: ✅/🔄/🧩 existen o tienen equivalente; ⚠️ no existen y requieren nuevo evento o regla.


3. El bot debe ser un canal, no el sistema de notificaciones
Yo conservaría la lógica central de notificaciones en OPSIS y haría que Webex sea uno de varios canales posibles.

```mermaid
flowchart TD
    A[Domain Event]:::blue --> B[Notification Listener]:::teal
    B --> C[Notification Dispatcher]:::teal
    C --> D[Resolve Recipients]:::orange
    D --> E[Notification Policy]:::orange
    E --> F[Notification Queue]:::purple
    F --> G[Webex Channel]:::blue
    F --> H[Other Channels]:::gray
    G --> I[Webex Bot API]:::blue
    I --> J[User / Space]:::green

    classDef blue fill:#2563eb,color:#fff
    classDef teal fill:#0d9488,color:#fff
    classDef orange fill:#d97706,color:#fff
    classDef purple fill:#7c3aed,color:#fff
    classDef gray fill:#64748b,color:#fff
    classDef green fill:#16a34a,color:#fff
```

Esto significa que, en el futuro, un evento podría enviar una notificación por:
- Webex — notificación interactiva.
- Email — comunicación formal.
- Notificación interna — campana de OPSIS.
- Push — eventualmente.
- SMS — para eventos excepcionales.
Sin modificar el módulo de origen.

1. Cómo estructuraría el módulo
A partir de la arquitectura modular que estás definiendo para OPSIS, evitaría que Webex se convierta en otro módulo que importe directamente los modelos de todos los demás. La integración debería consumir contratos de eventos y servicios de aplicación. 

Si mantienes el nombre CommunicationsModule, no lo convertiría en dueño de este mecanismo. Lo distinguiría claramente de la comunicación editorial (noticias, anuncios, encuestas).

Podrías crear un módulo independiente:

NotificationModule
NotificationModule/
├── Domain/
│   ├── Events/
│   ├── Entities/
│   ├── Enums/
│   ├── Policies/
│   └── ValueObjects/
│
├── Application/
│   ├── Contracts/
│   │   ├── NotificationChannelInterface.php
│   │   └── RecipientResolverInterface.php
│   ├── DTOs/
│   │   ├── NotificationMessage.php
│   │   └── NotificationRecipient.php
│   ├── Actions/
│   │   ├── DispatchNotificationAction.php
│   │   ├── SendNotificationAction.php
│   │   └── RegisterNotificationAction.php
│   ├── Services/
│   │   ├── NotificationDispatcher.php
│   │   └── NotificationPolicyService.php
│   ├── Listeners/
│   └── Jobs/
│       └── DeliverNotificationJob.php
│
├── Infrastructure/
│   ├── Channels/
│   │   └── Webex/
│   │       ├── WebexBotChannel.php
│   │       ├── WebexApiClient.php
│   │       └── WebexMessageFormatter.php
│   ├── Persistence/
│   ├── Models/
│   ├── Repositories/
│   └── Providers/
│
└── Presentation/
    ├── Livewire/
    ├── Controllers/
    └── Views/


Es una estructura conceptual; los nombres y agrupaciones definitivos deberían ajustarse a tus convenciones vigentes.

5. ¿Cómo se vería una notificación?
Supongamos que un operador llega tarde y OPSIS registra una incidencia.
Evento
AttendanceIncidentRegistered
Receptor
El empleado afectado.
Mensaje de Webex










OPSIS | WFM Alerts
Bot · Mensaje directo


⚠️ Incidencia de asistencia

Se ha registrado una incidencia de tardanza en tu jornada laboral.

Empleado

Juan Pérez

Fecha

01 de diciembre de 2026

Tipo

Tardanza

Detalle

Entrada registrada fuera del horario programado.

Ver detalle en OPSIS


El mensaje no debe ser la fuente de verdad. La fuente de verdad sigue siendo OPSIS.

6. Identificación de usuarios de OPSIS en Webex
Esta es una de las decisiones más importantes.

El bot necesita saber a quién enviar cada notificación.

No usaría nombres ni correos improvisados en los eventos. Implementaría un mecanismo de asociación entre la identidad de OPSIS y la identidad de Webex.
Propuesta
Una tabla conceptual notification_channel_accounts:
Campo	Propósito
id	Identificador
user_id	Usuario OPSIS
channel	webex
external_user_id	Identificador de Webex
external_email	Email de Webex, si aplica
is_verified	Asociación validada
is_active	Estado de asociación
linked_at	Fecha de asociación

El identificador externo debería ser el mecanismo principal de entrega, no el email, una vez que el usuario haya sido vinculado.
Flujo de vinculación


```mermaid
flowchart TD
    A[Usuario autenticado en OPSIS]:::blue --> B[Solicitar vinculación Webex]:::teal
    B --> C[Generar código temporal]:::orange
    C --> D[Usuario envía código al bot]:::purple
    D --> E[Validar código]:::orange
    E --> F[Asociar identidad Webex]:::green
    F --> G[Activar notificaciones]:::green

    classDef blue fill:#2563eb,color:#fff
    classDef teal fill:#0d9488,color:#fff
    classDef orange fill:#d97706,color:#fff
    classDef purple fill:#7c3aed,color:#fff
    classDef green fill:#16a34a,color:#fff
```


Esto evitaría depender de configuraciones manuales y permitiría que cada usuario vincule su cuenta.

1. Administración de notificaciones
También plantearía un pequeño panel administrativo en OPSIS.
notifications.admin
Centro de configuración
24
Tipos de notificación

68
Usuarios vinculados

1,245
Notificaciones entregadas

3
Entrega fallida



Vistas sugeridas
Vista	Propósito
notifications.admin	Dashboard del centro de notificaciones
notifications.event-catalog	Catálogo de eventos notificables
notifications.rules	Reglas de envío y destinatarios
notifications.channels	Configuración de canales
notifications.webex-accounts	Usuarios vinculados a Webex
notifications.delivery-history	Historial de entregas
notifications.delivery-detail	Detalle de entrega, error y reintentos
notifications.preferences	Preferencias de notificación del usuario


8. Reglas de distribución
No todos los eventos deben enviarse a todos los usuarios.

Propondría que las reglas de distribución contemplen:
Criterio	Ejemplo
Usuario	Enviar a un empleado específico
Rol	Todos los supervisores
Equipo	Coordinadores de determinado equipo
Unidad organizativa	Dirección o departamento
Evento	Solicitud de vacaciones
Severidad	Informativa, advertencia, crítica
Canal	Webex
Horario	Envío inmediato o diferido
Escalamiento	Si no se atiende, notificar a otro responsable

Ejemplo de regla
Regla: Incidencia crítica operacional

Evento

OperationalAlertTriggered

Severidad
Critical

Destinatarios

Coordinadores + Backoffice

Canal

Webex

Entrega

Inmediata

Escalamiento

Regla configurada



9. La estructura de un evento y su notificación
Un evento de dominio no debe transportar un mensaje de Webex ya construido.

Por ejemplo:
AttendanceIncidentRegistered
{
    employeeId,
    incidentId,
    incidentType,
    occurredAt
}


El Listener de notificaciones utiliza el evento para construir el contexto de notificación y determinar los destinatarios.

El evento expresa un hecho del negocio. El canal Webex decide cómo presentarlo.
Flujo técnico

```mermaid
sequenceDiagram
    participant Operations as OperationsModule
    participant Event as Domain Event
    participant Notification as NotificationModule
    participant Queue as Queue
    participant Webex as Webex Bot

    Operations->>Event: AttendanceIncidentRegistered
    Event->>Notification: Listener
    Notification->>Notification: Resolver destinatarios
    Notification->>Notification: Evaluar reglas
    Notification->>Queue: DeliverNotificationJob
    Queue->>Webex: Send message
    Webex-->>Queue: Delivery response
    Queue-->>Notification: Update delivery status
   
```


Utilizaría entrega asíncrona y eventos publicados después del commit de la transacción.

Esto es especialmente importante en OPSIS: si una incidencia se registra dentro de una transacción, no deberíamos enviar una notificación que anuncie un registro que todavía no ha sido confirmado en la base de datos.

1.  Mi recomendación para WFM Alerts
WFM Alerts
Un sistema centralizado de notificaciones operacionales para OPSIS, basado en eventos, que utiliza Webex como canal de comunicación con usuarios, coordinadores y equipos de trabajo.

Principios de diseño
- Event-driven: reacciona a hechos del dominio.
- Desacoplado: los módulos no conocen el bot.
- Asíncrono: entrega sin bloquear operaciones.
- Configurable: reglas y destinatarios.
- Trazable: historial de entregas.
- Extensible: canales adicionales.
- Resiliente: reintentos, idempotencia y control de fallos.

Fases de implementación
Fase	Alcance
1	Integrar el bot Webex existente como canal de entrega
2	Crear contrato de notificación y dispatcher
3	Implementar asociación OPSIS ↔ Webex
4	Integrar los primeros 3–5 eventos de dominio
5	Historial, estado de entregas, reintentos
6	Panel de reglas y destinatarios
7	Preferencias, escalamiento y otros canales

Para el MVP, empezaría por solicitudes de WFM, incidencias de asistencia y alertas operacionales. Evitaría construir inicialmente un motor de reglas demasiado genérico.

La evolución natural sería convertir WFM Alerts en el servicio de notificaciones de OPSIS, donde Webex no sea una integración aislada sino una interfaz operacional: el usuario recibe alertas, consulta información e incluso, eventualmente, ejecuta acciones autorizadas desde Webex.

Si quieres, puedo diseñar el módulo NotificationModule de OPSIS como una especificación técnica completa, alineada con tu arquitectura modular, incluyendo contratos, eventos, modelos, migraciones, Actions, Jobs, vistas y el roadmap de implementación.