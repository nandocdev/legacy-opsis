# Plan de implementación — NotificationModule (OPSIS / WFM Alerts)
Objetivo: implementar un sistema centralizado de notificaciones, basado en eventos, desacoplado de los módulos de OPSIS y con Webex como primer canal de entrega.

El plan está diseñado para ejecutarse sobre la arquitectura modular existente de OPSIS, aprovechando los eventos ya identificados en DomainEventsNotify.md, sin reconstruir los mecanismos existentes ni introducir abstracciones prematuras.
## Resultado esperado del MVP

- OPSIS registra notificaciones originadas por eventos de dominio.
- Resuelve destinatarios de manera consistente.
- Entrega mensajes mediante el bot Webex existente.
- Permite vincular la cuenta OPSIS con Webex.
- Gestiona errores, reintentos e idempotencia.
- Mantiene historial de notificaciones y entregas.
- Permite administrar las notificaciones habilitadas.

## 1. Alcance de implementación

### Incluido en el MVP

| Componente            | Alcance                                  |
| --------------------- | ---------------------------------------- |
| NotificationModule    | Módulo transversal de notificaciones     |
| Event integration     | Integración con eventos existentes       |
| Notification Registry | Persistencia de notificaciones           |
| Recipients            | Resolución y asociación de destinatarios |
| Webex                 | Canal inicial                            |
| Identity linking      | Vinculación OPSIS ↔ Webex                |
| Delivery              | Jobs, retries, tracking                  |
| Administration        | Configuración de tipos de notificación   |
| Preferences           | Preferencias básicas                     |
| History               | Registro de entregas y errores           |
| Security              | Autorización y validación                |
| Testing               | Pruebas unitarias e integración          |

### Fuera del MVP

- Motor de reglas dinámico genérico.
- SMS.
- Push notifications.
- Integración con múltiples bots.
- Bot interactivo para ejecutar acciones de negocio.
- Escalamiento configurable de múltiples niveles.
- Editor visual de plantillas.
- Envío masivo arbitrario.
- Campañas de notificaciones.
- Analítica avanzada.

## 2. Arquitectura de implementación

```mermaid
flowchart TD
    A[OPSIS Domain Modules] --> B[Domain Events]
    B --> C[Notification Listeners]
    C --> D[Notification Application Layer]
    D --> E[Notification Registry]
    D --> F[Recipient Resolver]
    D --> G[Notification Policy]
    D --> H[Delivery Queue]
    H --> I[Webex Channel]
    H --> J[Future Channels]
    I --> K[Webex Bot API]
    K --> L[Webex Users / Spaces]

```

### Responsabilidades

| Componente         | Responsabilidad                                  |
| ------------------ | ------------------------------------------------ |
| Domain Modules     | Emitir hechos de negocio                         |
| Listeners          | Adaptar los eventos al sistema de notificaciones |
| Application Layer  | Crear, procesar y despachar notificaciones       |
| Policy             | Determinar si se notifica y bajo qué condiciones |
| Recipient Resolver | Identificar destinatarios                        |
| Registry           | Persistir notificaciones y entregas              |
| Jobs               | Ejecutar entregas asincrónicas                   |
| Channel            | Implementar el protocolo de entrega              |
| Webex Adapter      | Comunicar con Webex                              |
| Presentation       | Configurar, consultar y administrar              |

## 3. Fases de implementación

Orden recomendado: completar cada fase y sus criterios de aceptación antes de avanzar a la siguiente.
### Fase 0 — Preparación

Auditoría de integración y decisiones técnicas

Duración orientativa: 1 sesión de desarrollo

### Objetivo

Verificar los contratos existentes, el bot Webex y las convenciones del repositorio antes de modificar código.
### Tareas

- [ ] Revisar DomainEventsNotify.md.
- [ ] Verificar los eventos seleccionados en código.
- [ ] Revisar la integración Webex existente (WFM Alerts).
- [ ] Verificar configuración, credenciales y mecanismo de envío.
- [ ] Identificar los mecanismos actuales de eventos, listeners y Jobs.
- [ ] Revisar la infraestructura de colas de Laravel.
- [ ] Revisar Identity/Core para determinar cómo identificar usuarios.
- [ ] Revisar permisos y convenciones de módulos.
- [ ] Definir si el bot ya dispone de una estrategia de identificación de destinatarios.
- [ ] Documentar decisiones arquitectónicas definitivas.
### Decisiones que deben quedar cerradas

| Decisión          | Propuesta                           |
| ----------------- | ----------------------------------- |
| Módulo            | NotificationModule                  |
| Primer canal      | Webex                               |
| Persistencia      | PostgreSQL                          |
| Entrega           | Queue Jobs                          |
| Identidad         | OPSIS User ↔ Webex Person ID        |
| Fuente de eventos | Eventos existentes de OPSIS         |
| Generación        | Listener + Application Actions      |
| Reintentos        | Laravel Queue + control de delivery |
| Seguridad         | Asociación verificada de identidad  |
| Transacciones     | Eventos / listeners tras commit     |
| Idempotencia      | Clave de negocio por notificación   |

### Criterio de aceptación

El desarrollador conoce exactamente cómo conectar NotificationModule al código existente, sin duplicar servicios, eventos ni mecanismos de integración.

### Fase 1 — Fundación

Crear NotificationModule

### Objetivo

Crear la estructura modular, proveedor, contratos y configuración base.
### Estructura propuesta

```text
src/
└── NotificationModule/
    ├── Domain/
    │   ├── Entities/
    │   ├── Enums/
    │   ├── Events/
    │   ├── Exceptions/
    │   ├── Policies/
    │   └── ValueObjects/
    │
    ├── Application/
    │   ├── Actions/
    │   ├── Contracts/
    │   ├── DTOs/
    │   ├── Listeners/
    │   ├── Services/
    │   └── Jobs/
    │
    ├── Infrastructure/
    │   ├── Channels/
    │   │   └── Webex/
    │   ├── Persistence/
    │   │   ├── Migrations/
    │   │   └── Repositories/
    │   ├── Models/
    │   ├── Config/
    │   └── Providers/
    │
    └── Presentation/
        ├── Controllers/
        ├── Livewire/
        ├── Routes/
        └── Views/

```

La estructura es una propuesta de ubicación. Los nombres y agrupaciones deben ajustarse a las convenciones vigentes del repositorio y no deben introducir duplicación de mecanismos ya existentes.
### Tareas

- [ ] Crear NotificationModuleProvider.
- [ ] Registrar el módulo.
- [ ] Registrar configuración.
- [ ] Registrar rutas si corresponde.
- [ ] Registrar bindings de contratos.
- [ ] Definir convenciones de nombres.
- [ ] Definir las fronteras entre Domain, Application, Infrastructure y Presentation.
- [ ] Definir permisos iniciales.
### Configuración propuesta

```php
return [
    'enabled' => env('NOTIFICATIONS_ENABLED', true),

    'channels' => [
        'webex' => [
            'enabled' => env('NOTIFICATIONS_WEBEX_ENABLED', true),
        ],
    ],

    'queue' => [
        'connection' => env('NOTIFICATIONS_QUEUE_CONNECTION'),
        'name' => env('NOTIFICATIONS_QUEUE', 'notifications'),
    ],

    'delivery' => [
        'max_attempts' => 5,
    ],
];

```

La configuración debe integrarse con la estrategia de configuración existente, evitando duplicar valores que ya estén administrados por Laravel o por el sistema.
### Criterio de aceptación

- El módulo está registrado y operativo.
- No altera módulos existentes.
- Las dependencias se resuelven mediante el contenedor.
- Se pueden ejecutar pruebas del módulo.

### Fase 2 — Persistencia

Construir el Notification Registry

### Objetivo

Implementar el modelo de datos que permita registrar notificaciones y controlar las entregas.
#### 2.1. Tablas

Propondría inicialmente cinco tablas de dominio y configuración.
##### A. notifications

Representa la notificación lógica generada por OPSIS.

| Campo         | Tipo conceptual   | Propósito                               |
| ------------- | ----------------- | --------------------------------------- |
| id            | UUID              | Identificador                           |
| event_type    | string            | Evento que originó la notificación      |
| event_id      | string / nullable | Identificador del evento, si disponible |
| source_module | string            | Módulo de origen                        |
| subject       | string            | Título                                  |
| body          | text              | Contenido lógico                        |
| data          | JSONB             | Contexto estructurado                   |
| severity      | enum / string     | Nivel                                   |
| occurred_at   | timestamp         | Fecha del hecho                         |
| created_at    | timestamp         | Registro                                |

No almacenaría necesariamente un body definitivo de Webex en esta tabla. El contenido debe permitir presentación independiente por canal.
B. notification_recipients
Representa a los destinatarios de una notificación.

| Campo           | Tipo conceptual      | Propósito               |
| --------------- | -------------------- | ----------------------- |
| id              | UUID                 | Identificador           |
| notification_id | UUID                 | Notificación            |
| user_id         | FK                   | Usuario OPSIS           |
| status          | string / enum        | Estado lógico           |
| read_at         | timestamp / nullable | Lectura, cuando aplique |
| created_at      | timestamp            | Registro                |

El estado de lectura es útil si posteriormente se incorpora el centro interno de notificaciones. No debe confundirse con la entrega de Webex.
C. notification_deliveries
Representa la entrega de una notificación por un canal.

| Campo                     | Tipo conceptual      | Propósito                  |
| ------------------------- | -------------------- | -------------------------- |
| id                        | UUID                 | Identificador              |
| notification_recipient_id | UUID                 | Destinatario               |
| channel                   | string               | Canal                      |
| status                    | string / enum        | Estado                     |
| attempts                  | integer              | Intentos                   |
| external_message_id       | string / nullable    | ID externo                 |
| last_error                | text / nullable      | Último error               |
| sent_at                   | timestamp / nullable | Fecha de envío             |
| delivered_at              | timestamp / nullable | Fecha confirmada si aplica |
| failed_at                 | timestamp / nullable | Fecha de fallo             |
| next_retry_at             | timestamp / nullable | Reintento                  |
| created_at                | timestamp            | Registro                   |

D. notification_channel_accounts
Vinculación entre OPSIS y Webex.

| Campo            | Tipo conceptual      | Propósito     |
| ---------------- | -------------------- | ------------- |
| id               | UUID                 | Identificador |
| user_id          | FK                   | Usuario OPSIS |
| channel          | string               | Webex         |
| external_user_id | string               | ID externo    |
| external_email   | string / nullable    | Email         |
| is_verified      | boolean              | Validación    |
| is_active        | boolean              | Estado        |
| linked_at        | timestamp / nullable | Vinculación   |

E. notification_types
Catálogo de tipos de notificación habilitados.

| Campo         | Tipo conceptual | Propósito     |
| ------------- | --------------- | ------------- |
| id            | UUID / PK       | Identificador |
| code          | string unique   | Código        |
| name          | string          | Nombre        |
| description   | text / nullable | Descripción   |
| source_module | string          | Módulo        |
| event_type    | string          | Evento        |
| severity      | string          | Nivel         |
| is_enabled    | boolean         | Estado        |
| created_at    | timestamp       | Registro      |
| updated_at    | timestamp       | Actualización |

#### 2.2. Consideraciones de diseño

- UUID como identificadores cuando corresponda según las convenciones de OPSIS.
- Foreign keys donde sean viables.
- Índices por usuario, estado, canal y fechas.
- Índice único para prevenir duplicados de entregas.
- JSONB para contexto estructurado.
- Timestamps consistentes.
- Integridad referencial.
- Restricciones de unicidad de identidades externas.
#### 2.3. Idempotencia

Propondría una clave idempotente a nivel de notificación y entrega.

Ejemplo conceptual:
event_type + event_id + recipient_id + notification_type

Una restricción única debe evitar que el mismo evento, para el mismo destinatario y tipo, genere entregas duplicadas.
### Criterios de aceptación

- Migraciones completas.
- Modelos con relaciones.
- Integridad de datos.
- Repositorios implementados según las convenciones.
- Pruebas de persistencia.
- Prevención de duplicados.

### Fase 3 — Application

Implementar el núcleo de notificaciones

### Objetivo

Implementar las operaciones que permiten crear, resolver, registrar y procesar notificaciones.
#### 3.1. Contratos

NotificationChannelInterface
Define el contrato para todos los canales.

```php
interface NotificationChannelInterface
{
    public function channelName(): string;

    public function send(
        NotificationMessage $message,
        NotificationRecipient $recipient
    ): DeliveryResult;
}

```

Los tipos de retorno y DTO deben definirse con las convenciones reales de OPSIS. El contrato no debe depender de Webex.
RecipientResolverInterface

```php
interface RecipientResolverInterface
{
    public function resolve(
        NotificationContext $context
    ): Collection;
}

```

Su función es resolver destinatarios a partir del contexto de la notificación.
NotificationRepositoryInterface
Responsable de la persistencia y consulta de notificaciones.
NotificationDeliveryRepositoryInterface
Responsable de la persistencia y consulta de entregas.
NotificationTypeRepositoryInterface
Responsable de consultar los tipos de notificación configurados.
#### 3.2. DTOs

| DTO                   | Responsabilidad       |
| --------------------- | --------------------- |
| NotificationMessage   | Mensaje lógico        |
| NotificationRecipient | Destinatario          |
| NotificationContext   | Contexto del evento   |
| DeliveryResult        | Resultado de entrega  |
| NotificationRequest   | Solicitud de creación |

#### 3.3. Actions

| Action                              | Responsabilidad                        |
| ----------------------------------- | -------------------------------------- |
| CreateNotificationAction            | Crear notificación                     |
| ResolveNotificationRecipientsAction | Resolver destinatarios                 |
| RegisterNotificationAction          | Persistir notificación y destinatarios |
| DispatchNotificationAction          | Iniciar distribución                   |
| SendNotificationAction              | Ejecutar entrega                       |
| GetNotificationHistoryAction        | Consultar historial                    |

No implementaría Actions redundantes si una operación ya está adecuadamente encapsulada en otra. La tabla representa las responsabilidades funcionales que deben cubrirse.
#### 3.4. Flujo de procesamiento

```mermaid
flowchart TD
    A[Event Listener] --> B[Notification Request]
    B --> C[Check Notification Type]
    C --> D[Resolve Recipients]
    D --> E[Apply Policies]
    E --> F[Register Notification]
    F --> G[Register Deliveries]
    G --> H[Queue Delivery Jobs]

```

#### 3.5. Reglas de procesamiento

1. El listener recibe un evento.
2. Determina el tipo de notificación asociado.
3. Verifica que esté habilitado.
4. Obtiene el contexto necesario.
5. Resuelve los destinatarios.
6. Aplica las políticas de distribución.
7. Registra la notificación.
8. Registra las entregas correspondientes.
9. Encola los Jobs.
10. Los Jobs procesan las entregas.
### Criterios de aceptación

- Se puede crear una notificación desde una Action.
- Los destinatarios se resuelven correctamente.
- Se registra la notificación.
- Se registran las entregas.
- Se encolan los Jobs.
- El proceso es idempotente.
- Las pruebas no requieren Webex real.

### Fase 4 — Integración

Implementar Webex Notification Channel

### Objetivo

Convertir el bot WFM Alerts existente en el primer adaptador de entrega del NotificationModule.

### Estructura

```text
Infrastructure/
└── Channels/
    └── Webex/
        ├── WebexNotificationChannel.php
        ├── WebexApiClient.php
        ├── WebexMessageFormatter.php
        ├── WebexDeliveryResultMapper.php
        └── DTOs/

```

#### 4.1. WebexApiClient

Responsabilidades:
- Autenticación con la API.
- Envío de mensajes.
- Manejo de respuestas.
- Errores HTTP.
- Timeout.
- Configuración.
- Registro de operaciones técnicas.
No debe conocer las reglas de distribución de OPSIS.
#### 4.2. WebexNotificationChannel

Responsabilidades:
- Recibir un mensaje lógico.
- Obtener la identidad externa del receptor.
- Delegar al API Client.
- Interpretar el resultado.
- Retornar DeliveryResult.
#### 4.3. WebexMessageFormatter

Responsabilidades:
- Transformar el mensaje lógico a la presentación de Webex.
- Generar texto o formatos soportados por Webex.
- Incorporar links de OPSIS.
- Aplicar convenciones visuales.
- Mantener la presentación fuera de los módulos de negocio.
#### 4.4. Configuración

```env
WEBEX_BOT_TOKEN=
WEBEX_BOT_EMAIL=
WEBEX_API_BASE_URL=
NOTIFICATIONS_WEBEX_ENABLED=true

```

Los nombres finales deben ajustarse a la integración existente. El token debe almacenarse de manera segura y nunca exponerse en vistas, logs o repositorios.
#### 4.5. Entrega

El flujo será:

```mermaid
sequenceDiagram
    participant Job as DeliveryJob
    participant Channel as WebexChannel
    participant Client as WebexApiClient
    participant Webex as Webex API
    participant DB as Registry

    Job->>Channel: Send message
    Channel->>Client: Request
    Client->>Webex: API request
    Webex-->>Client: Response
    Client-->>Channel: Result
    Channel-->>Job: DeliveryResult
    Job->>DB: Update delivery

```

#### 4.6. Manejo de errores

| Situación                 | Comportamiento                           |
| ------------------------- | ---------------------------------------- |
| Error de conexión         | Reintentar                               |
| Timeout                   | Reintentar con precaución e idempotencia |
| HTTP 429                  | Respetar límite / Retry-After            |
| HTTP 5xx                  | Reintentar                               |
| Usuario no encontrado     | Marcar fallo y revisar vinculación       |
| Bot sin autorización      | Marcar fallo y alertar administrador     |
| Destinatario desvinculado | No enviar                                |
| Payload inválido          | Fallo no recuperable salvo corrección    |

### Criterios de aceptación

- Envío real a un usuario de prueba.
- No se exponen credenciales.
- Timeout controlado.
- Manejo de errores.
- Registro de resultado.
- Integración desacoplada.
- Pruebas del canal usando mocks.

### Fase 5 — Identidad

Vincular usuarios OPSIS con Webex

### Objetivo

Permitir que cada usuario habilite su recepción de notificaciones en Webex mediante un proceso verificable.
#### 5.1. Componentes

- notification_channel_accounts.
- WebexAccountLinkingService.
- GenerateWebexLinkCodeAction.
- VerifyWebexLinkCodeAction.
- UnlinkWebexAccountAction.
- WebexIdentityRepository.
#### 5.2. Flujo

```mermaid
flowchart TD
    A[Usuario OPSIS] --> B[Solicitar vinculación]
    B --> C[Generar código]
    C --> D[Mostrar código]
    D --> E[Enviar código al bot]
    E --> F[Validar código]
    F --> G[Verificar Webex User]
    G --> H[Persistir asociación]
    H --> I[Activar canal]

```

#### 5.3. Código temporal

El código debe:
- Ser aleatorio y seguro.
- Expirar.
- Tener uso único.
- Limitar intentos.
- No almacenarse en texto plano si se puede almacenar de manera segura mediante hash.
- No permitir asociar un usuario OPSIS diferente de quien inició la vinculación.
- Tener un proceso de revocación.
#### 5.4. Vistas

| Vista                           | Propósito                     |
| ------------------------------- | ----------------------------- |
| notifications.channels          | Consultar canales habilitados |
| notifications.webex-link        | Vincular cuenta               |
| notifications.webex-link-status | Consultar estado              |
| notifications.webex-unlink      | Desvincular cuenta            |

Las vistas pueden consolidarse. No es necesario crear cuatro páginas independientes.
### Criterios de aceptación

- Usuario autenticado solicita vinculación.
- Código temporal válido.
- Bot recibe código.
- OPSIS identifica la persona de Webex.
- Asociación persistida.
- Usuario puede desvincularse.
- Asociación inválida no permite envío.
- Pruebas del ciclo completo.

### Fase 6 — MVP funcional

Integrar eventos de dominio reales

### Objetivo

Integrar las primeras notificaciones utilizando eventos existentes, sin modificar innecesariamente los módulos de origen.

Esta es la fase en la que OPSIS empieza a generar valor operacional.
#### 6.1. Selección de eventos iniciales

Empezaría con ocho casos, agrupados por impacto operacional.

| #   | Evento                       | Módulo     | Destinatario inicial                          |
| --- | ---------------------------- | ---------- | --------------------------------------------- |
| 1   | LeaveRequestCreated          | WFM        | Responsable de aprobación                     |
| 2   | LeaveRequestDecision         | WFM        | Empleado afectado                             |
| 3   | ShiftSwapRequested           | WFM        | Receptor / responsable según flujo            |
| 4   | ShiftSwapApproved            | WFM        | Empleados involucrados                        |
| 5   | WeeklySchedulePublished      | WFM        | Empleados afectados                           |
| 6   | AttendanceIncidentRegistered | Operations | Empleado / destinatario definido por política |
| 7   | AlertTriggered               | Operations | Destinatarios de la alerta                    |
| 8   | WorkflowSubmitted            | Workflows  | Responsables de aprobación                    |

La resolución concreta de destinatarios debe verificarse en cada evento y flujo. No asumiría que los destinatarios están disponibles en el payload.
#### 6.2. Listener por integración

Organizaría los listeners por responsabilidad, sin crear un listener por cada mensaje si se puede reutilizar correctamente una integración.

```text
Application/
└── Listeners/
    ├── Wfm/
    │   ├── NotifyLeaveRequestCreatedListener.php
    │   ├── NotifyLeaveRequestDecisionListener.php
    │   ├── NotifyShiftSwapListener.php
    │   └── NotifySchedulePublishedListener.php
    │
    ├── Operations/
    │   ├── NotifyAttendanceIncidentListener.php
    │   └── NotifyOperationalAlertListener.php
    │
    └── Workflows/
        └── NotifyWorkflowSubmittedListener.php

```

#### 6.3. Adaptación de eventos

Los listeners deben:
- Recibir el evento.
- Extraer identificadores y hechos relevantes.
- Crear una solicitud de notificación.
- Invocar el Application Layer.
- No enviar mensajes Webex directamente.
- No consultar APIs de Webex.
- No contener lógica de negocio del módulo de origen.
#### 6.4. Integración con Operations Alerts

No reemplazar el subsistema Alerts existente.

La integración deberá analizar el mecanismo actual de AlertTriggeredNotification y AlertEscalatedNotification.

El objetivo es identificar el punto en el que una alerta operacional puede convertirse en una notificación registrada en NotificationModule.

El diseño debe evitar:
- Alertas duplicadas.
- Evaluaciones duplicadas.
- Reglas de adherencia duplicadas.
- Envío directo y envío centralizado simultáneos.
- Escalamiento duplicado.
- Notificaciones generadas sin control de idempotencia.
### Criterios de aceptación

- Los eventos seleccionados generan notificaciones.
- Los destinatarios son correctos.
- Los eventos no habilitados no generan entregas.
- Se respeta la configuración.
- No se duplican mensajes.
- Los módulos de origen no conocen Webex.
- Se ejecutan pruebas por cada integración.

### Fase 7 — Administración

Construir el centro de administración

### Objetivo

Permitir la administración de tipos de notificación, canales, usuarios vinculados y entregas.
#### 7.1. Árbol de vistas

```text
notifications/
├── admin
├── event-catalog
├── types
├── channels
├── webex-accounts
├── delivery-history
└── delivery-detail

```

#### 7.2. Vistas y componentes

| Vista                          | Componentes                                        | Acciones                            |
| ------------------------------ | -------------------------------------------------- | ----------------------------------- |
| notifications.admin            | Dashboard, estadísticas, fallos recientes, canales | Consultar estado                    |
| notifications.event-catalog    | Listado de eventos, módulo, estado                 | Consultar catálogo                  |
| notifications.types            | Tipos de notificación, filtros, formularios        | Habilitar, deshabilitar, configurar |
| notifications.channels         | Canales, estado, configuración                     | Activar/desactivar canal            |
| notifications.webex-accounts   | Usuarios, estado de vinculación                    | Consultar, revocar                  |
| notifications.delivery-history | Filtros, listado, estados                          | Consultar, filtrar                  |
| notifications.delivery-detail  | Detalle, error, payload permitido, historial       | Reintentar, inspeccionar            |

#### 7.3. Dashboard

Indicadores iniciales:
- Notificaciones registradas.
- Entregas pendientes.
- Entregas exitosas.
- Entregas fallidas.
- Usuarios vinculados.
- Notificaciones por módulo.
- Notificaciones por canal.
- Últimos errores.
#### 7.4. Configuración de tipos

Cada tipo notificable debería permitir:
- Nombre.
- Código.
- Módulo de origen.
- Evento de origen.
- Descripción.
- Severidad.
- Estado habilitado.
- Canal habilitado.
- Configuración de destinatarios cuando corresponda.
No permitir que el administrador altere libremente la semántica de los eventos. La configuración debe limitarse a las capacidades soportadas por la implementación.
#### 7.5. Seguridad

Permisos sugeridos:

| Permiso                             | Propósito              |
| ----------------------------------- | ---------------------- |
| notifications.view                  | Consultar centro       |
| notifications.manage_types          | Configurar tipos       |
| notifications.manage_channels       | Administrar canales    |
| notifications.manage_accounts       | Gestionar asociaciones |
| notifications.view_delivery_history | Consultar entregas     |
| notifications.retry_delivery        | Reintentar entregas    |

### Criterios de aceptación

- Administrador puede configurar tipos.
- Administrador puede consultar canales.
- Administrador puede consultar entregas.
- Administrador puede identificar fallos.
- Acciones protegidas por permisos.
- Sin consultas Eloquent en Livewire.
- Las Actions gestionan la lógica de negocio.

### Fase 8 — Experiencia

Preferencias y centro personal

### Objetivo

Permitir al usuario controlar las notificaciones que recibe y consultar su historial.
#### 8.1. MVP

Implementaría primero:
- Estado de vinculación Webex.
- Estado del canal.
- Preferencias por tipo notificable cuando sean opcionales.
- Consulta de notificaciones recibidas.
- Historial personal básico.
#### 8.2. Vista propuesta

notifications.preferences

Componentes:
- Estado de Webex.
- Vinculación / desvinculación.
- Categorías de notificación.
- Configuración de preferencias.
- Estado de entrega cuando resulte apropiado.
- Historial personal.
#### 8.3. Preferencias

No todas las notificaciones deberían ser opcionales.

Separaría:

| Categoría       | Comportamiento                                           |
| --------------- | -------------------------------------------------------- |
| Informativas    | Puede permitir desactivar                                |
| Operacionales   | Configuración restringida                                |
| Críticas        | No desactivables por usuario si la política lo establece |
| Transaccionales | Determinadas por flujo y política                        |

### Criterios de aceptación

- El usuario puede vincular su cuenta.
- Consulta sus preferencias.
- Modifica preferencias permitidas.
- Consulta su historial.
- No puede acceder a notificaciones de otros usuarios.

### Fase 9 — Estabilización

Pruebas, seguridad y resiliencia

### Objetivo

Garantizar que NotificationModule funcione de manera confiable, incluso ante fallos de terceros o procesos concurrentes.
#### 9.1. Pruebas unitarias

| Componente                 | Verificación                                 |
| -------------------------- | -------------------------------------------- |
| Notification Policy        | Determina correctamente si se debe notificar |
| Recipient Resolver         | Resuelve destinatarios                       |
| Create Notification Action | Registra correctamente                       |
| Dispatcher                 | Coordina el procesamiento                    |
| Idempotencia               | Evita duplicados                             |
| Webex Formatter            | Formato correcto                             |
| Link Code Service          | Validación, expiración, uso único            |
| Preferences                | Respeta preferencias                         |

#### 9.2. Pruebas de integración

- Evento → listener.
- Listener → Action.
- Action → persistencia.
- Persistencia → Job.
- Job → canal.
- Canal → API simulada.
- Respuesta API → estado de entrega.
- Error → reintento.
- Identidad inválida → fallo controlado.
#### 9.3. Pruebas de resiliencia

| Escenario                     | Resultado esperado                             |
| ----------------------------- | ---------------------------------------------- |
| Webex indisponible            | Reintento                                      |
| Timeout                       | Reintento controlado                           |
| API 429                       | Reintento respetando límites                   |
| API 500                       | Reintento                                      |
| Token inválido                | Error y alerta administrativa                  |
| Usuario sin vinculación       | No enviar                                      |
| Duplicación de evento         | No duplicar entrega                            |
| Job ejecutado simultáneamente | Evitar procesamiento concurrente no controlado |
| Transacción no confirmada     | No enviar                                      |
| Preferencia deshabilitada     | No enviar, cuando aplique                      |

#### 9.4. Seguridad

- Protección de tokens.
- Validación de identidad.
- Autorización de administración.
- Restricción de acceso a historial.
- Protección de códigos temporales.
- Registro de operaciones administrativas.
- Evitar información sensible en logs.
- Limitar datos incluidos en mensajes.
- Evitar información personal innecesaria.
- Sanitización de enlaces y contenidos.
- Validación de payloads.
- Control de abuso de reintentos.
### Criterios de aceptación

- Cobertura de casos críticos.
- Pruebas automatizadas satisfactorias.
- No se filtran credenciales.
- No se expone información sensible.
- Se gestionan fallos externos.
- No hay duplicaciones conocidas.
- Se respetan los permisos.

### Fase 10 — Producción

Despliegue gradual y activación

### Objetivo

Activar NotificationModule sin poner en riesgo la operación de OPSIS.
#### 10.1. Despliegue

1. Desplegar migraciones.
2. Registrar el módulo.
3. Configurar el canal Webex.
4. Configurar la cola de notificaciones.
5. Configurar workers.
6. Crear los tipos de notificación iniciales.
7. Vincular cuentas de prueba.
8. Activar una notificación.
9. Verificar entregas.
10. Activar gradualmente el resto.
#### 10.2. Activación gradual

| Etapa | Alcance                              |
| ----- | ------------------------------------ |
| 1     | Usuario administrador                |
| 2     | Grupo de prueba                      |
| 3     | Coordinadores                        |
| 4     | Supervisores / responsables          |
| 5     | Usuarios operacionales seleccionados |
| 6     | Activación general según política    |

#### 10.3. Observabilidad

Registrar métricas como:
- Notificaciones generadas.
- Entregas exitosas.
- Entregas fallidas.
- Tiempo de entrega.
- Número de reintentos.
- Jobs pendientes.
- Errores por canal.
- Eventos que generan más notificaciones.
#### 10.4. Rollback

El sistema debe permitir:
- Desactivar el canal Webex.
- Desactivar tipos específicos.
- Detener el procesamiento de notificaciones.
- Mantener los registros existentes.
- Reanudar la entrega pendiente de manera controlada.
### Criterios de aceptación

- Activación controlada.
- Métricas disponibles.
- Logs útiles.
- Configuración de emergencia.
- Procedimiento de rollback documentado.
- Sistema operativo en producción.

## 4. Orden de ejecución del trabajo

Este sería el backlog de implementación en el orden en que lo ejecutaría.

| Status | ID      | Tarea                                    | Fase | Prioridad |
| ------ | ------- | ---------------------------------------- | ---- | --------- |
| [x]    | NTF-001 | Auditoría de integración existente       | 0    | P0        |
| [x]    | NTF-002 | Definir arquitectura y contratos         | 0    | P0        |
| [x]    | NTF-003 | Crear NotificationModule                 | 1    | P0        |
| [x]    | NTF-004 | Registrar Provider y configuración       | 1    | P0        |
| [x]    | NTF-005 | Migración notifications                  | 2    | P0        |
| [x]    | NTF-006 | Migración recipients                     | 2    | P0        |
| [x]    | NTF-007 | Migración deliveries                     | 2    | P0        |
| [x]    | NTF-008 | Migración channel accounts               | 2    | P0        |
| [x]    | NTF-009 | Migración notification types             | 2    | P0        |
| [x]    | NTF-010 | Models y repositorios                    | 2    | P0        |
| [x]    | NTF-011 | DTOs y Contracts                         | 3    | P0        |
| [x]    | NTF-012 | CreateNotificationAction                 | 3    | P0        |
| [x]    | NTF-013 | RecipientResolver                        | 3    | P0        |
| [x]    | NTF-014 | Notification Dispatcher                  | 3    | P0        |
| [x]    | NTF-015 | DeliverNotificationJob                   | 3    | P0        |
| [x]    | NTF-016 | WebexApiClient                           | 4    | P0        |
| [x]    | NTF-017 | Webex Notification Channel               | 4    | P0        |
| [x]    | NTF-018 | Webex Formatter                          | 4    | P0        |
| [x]    | NTF-019 | Identity linking                         | 5    | P0        |
| [x]    | NTF-020 | Integración LeaveRequestCreated          | 6    | P0        |
| [x]    | NTF-021 | Integración LeaveRequestDecision         | 6    | P0        |
| [x]    | NTF-022 | Integración ShiftSwapRequested           | 6    | P0        |
| [x]    | NTF-023 | Integración ShiftSwapApproved            | 6    | P0        |
| [x]    | NTF-024 | Integración WeeklySchedulePublished      | 6    | P0        |
| [x]    | NTF-025 | Integración AttendanceIncidentRegistered | 6    | P0        |
| [x]    | NTF-026 | Integración AlertTriggered               | 6    | P0        |
| [x]    | NTF-027 | Integración WorkflowSubmitted            | 6    | P0        |
| [ ]    | NTF-028 | Administración de tipos                  | 7    | P1        |
| [ ]    | NTF-029 | Administración de canales                | 7    | P1        |
| [ ]    | NTF-030 | Vinculaciones Webex                      | 7    | P1        |
| [ ]    | NTF-031 | Historial de entregas                    | 7    | P1        |
| [ ]    | NTF-032 | Detalle de entregas                      | 7    | P1        |
| [ ]    | NTF-033 | Preferencias de usuario                  | 8    | P1        |
| [ ]    | NTF-034 | Historial personal                       | 8    | P1        |
| [ ]    | NTF-035 | Pruebas de seguridad                     | 9    | P0        |
| [ ]    | NTF-036 | Pruebas de resiliencia                   | 9    | P0        |
| [ ]    | NTF-037 | Despliegue gradual                       | 10   | P0        |

## 5. Cómo ejecutaría cada tarea de desarrollo

No implementaría este backlog como una sola tarea grande.

Trabajaría mediante unidades pequeñas con este ciclo:

### 1. Inspeccionar

Revisar código existente, convenciones, dependencias y contexto de la tarea.

### 2. Especificar

Definir archivos, responsabilidades, criterios de aceptación y pruebas.

### 3. Implementar

Realizar únicamente los cambios necesarios para completar la tarea.

### 4. Verificar

Ejecutar pruebas, validaciones y revisión arquitectónica.

### 5. Cerrar

Documentar resultado, archivos modificados, limitaciones y estado.

### Definition of Done — cada tarea

- [ ] Cumple el alcance.
- [ ] Respeta la arquitectura modular.
- [ ] No introduce dependencias indebidas.
- [ ] Tiene pruebas apropiadas.
- [ ] Las pruebas pasan.
- [ ] Se revisa la seguridad cuando aplica.
- [ ] No deja código muerto.
- [ ] No introduce duplicación innecesaria.
- [ ] Documenta decisiones relevantes.
- [ ] Está lista para integrarse.

## 6. Plan de entregas

En lugar de estimar el proyecto en días rígidos, lo dividiría en entregables funcionales.
### ENTREGA 1 — Notification Core

Fases 0–3

Resultado:

OPSIS registra notificaciones, identifica destinatarios y genera entregas pendientes, sin depender todavía de Webex.

### ENTREGA 2 — Webex Integration

Fases 4–5

Resultado:

Los usuarios pueden vincular Webex y OPSIS puede entregar una notificación real a un usuario de prueba.

### ENTREGA 3 — WFM Notifications

### Fase 6 — Resultado:

Las notificaciones seleccionadas de WFM y Operations se generan y entregan automáticamente.

### ENTREGA 4 — Notification Administration

Fases 7–8

Resultado:

Administración de notificaciones, consulta de entregas y preferencias.

### ENTREGA 5 — Production Ready

Fases 9–10

Resultado:

Sistema probado, seguro, observable, resiliente y activado progresivamente.

## 7. Recomendación final de ejecución

No empezaría por el dashboard, las vistas administrativas ni el catálogo completo de eventos.

Comenzaría por el siguiente pequeño vertical slice:
### Primer objetivo de desarrollo

Enviar una notificación real desde OPSIS a un usuario vinculado de Webex.

1. Crear NotificationModule.
2. Crear persistencia mínima de notificación y entrega.
3. Crear contrato del canal.
4. Adaptar el bot Webex existente.
5. Crear vinculación OPSIS ↔ Webex.
6. Crear Action de registro y despacho.
7. Crear Job de entrega.
8. Generar una notificación de prueba.
9. Verificar recepción real.
Cuando este flujo esté funcionando, el núcleo tecnológico habrá demostrado su viabilidad.

Después integraría AttendanceIncidentRegistered, porque representa un caso operacional concreto y permite validar que el sistema no solo envía mensajes de prueba, sino que reacciona a un evento real de OPSIS.

El orden de construcción sería: Core → Webex → Identidad → Evento real → Administración → Expansión.

Este orden minimiza el riesgo, evita construir infraestructura sin demostrar entrega real y permite tener un sistema funcional desde las primeras etapas.

Si deseas, puedo convertir este plan en un documento de implementación IMPLEMENTATION_PLAN.md listo para colocar en la raíz del repositorio OPSIS y utilizarlo como guía de ejecución para Codex/OpenCode.
