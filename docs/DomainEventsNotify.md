# Plan de implementación — NotificationModule (OPSIS / WFM Alerts)

> **Actualizado**: 2026-12-02 — contrastado con código y documentación de arquitectura.
> **Fuentes de verdad**: código en `app/Modules/NotificationModule/`, `config/notifications.php`, `app/Shared/Enums/NotificationType.php`, `docs/architecture/notification-coexistence.md`, git log e informes de trabajo.

Objetivo: implementar un sistema centralizado de notificaciones, basado en eventos, desacoplado de los módulos de OPSIS y con Webex como primer canal de entrega.

El plan está diseñado para ejecutarse sobre la arquitectura modular existente de OPSIS, aprovechando los eventos ya identificados en este documento, sin reconstruir los mecanismos existentes ni introducir abstracciones prematuras.

## Estado real contrastado con código

### Resumen ejecutivo

El núcleo de NotificationModule está construido: persistencia, resolución de destinatarios, registro, despacho, entregas asíncronas, canal Webex e integraciones de negocio NTF-020..027. **Lo que falta no es principalmente el motor**; faltan experiencia de usuario, validación integral, cierre operativo de coexistencia y rollout controlado.

**Avance reciente (2026-12-02)**: Bloque 1 implementado (`NotificationActivationPolicy`, controles `notifications.enabled`/`channels.webex.enabled`, semántica recuperable); NTF-A01 (Opción A, catálogo tipado/admin legacy) implementado; NTF-A03 (vinculaciones admin), NTF-A04 (historial admin) y NTF-A05 (detalle read-only) implementados con pruebas y commits atómicos en `feature/NTF-notification-module`. Validación operativa/UI real y smoke end-to-end NM pendientes.

**Criterios de estado usados en este documento**:

| Marca | Significado                                                              |
| ----- | ------------------------------------------------------------------------ |
| `[x]` | Implementación completada según código/pruebas reportadas.               |
| `[~]` | Implementación parcial o completada con validación importante pendiente. |
| `[ ]` | Pendiente de implementación.                                             |

> **Regla**: una tarea puede estar implementada y, al mismo tiempo, tener validación operativa pendiente. La columna **Validación** separa ambos estados.

### Hallazgos clave del contraste

| Hallazgo                                                             | Evidencia en código                                                                                                                                                                                                                                    | Impacto                                                                     |
| -------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------- |
| `notifications.enabled` / canal webex tienen política centralizada en código | `NotificationActivationPolicy` + consumo en `DispatchPendingDeliveriesAction` y `ProcessNotificationDeliveryJob`; deshabilitación temporal mantiene deliveries `pending` (recuperable), no terminaliza en `skipped` | Conectado en código/pruebas; falta validación operativa real y definir defaults por entorno. |
| `notification_configs.is_enabled` no controla envíos NM              | No hay consumo en NM; solo referencia descriptiva en `RecipientReferences` DTO                                                                                                                                                                         | No confundir catálogo legacy con control NM.                                |
| No existe tabla/modelo `notification_types` en NM                    | Migraciones NM: `notification_logs`, `notification_log_recipients`, `notification_log_deliveries`, `notification_channel_accounts`, `notification_link_challenges`, `notification_webex_inbound_events`; tipos via `App\Shared\Enums\NotificationType` | NTF-028/029 del plan original deben ajustarse a la realidad implementada.   |
| No hay patrón Repository en NM                                       | Estructura usa Actions/Queries/Services/Models con Eloquent                                                                                                                                                                                            | NTF-010 se considera completado con implementación alternativa documentada. |
| `RegisterNotificationAction` es el punto de entrada real             | `Actions/RegisterNotificationAction.php`                                                                                                                                                                                                               | NTF-012 del plan original corresponde a esta Action.                        |
| `ProcessNotificationDeliveryJob` procesa entregas                    | `Jobs/ProcessNotificationDeliveryJob.php`, `tries=1`, claim atómico, reintentos por dispatcher                                                                                                                                                         | NTF-015 corresponde a este Job.                                             |
| Canal deshabilitado / sin cuenta vinculada termina en `skipped`      | `ProcessNotificationDeliveryJob::finishSkipped()` con `channel-disabled` / `no-linked-account`                                                                                                                                                         | `skipped` no equivale a pausa recuperable.                                  |
| 8 integraciones NTF-020..027 registradas                             | `ModuleServiceProvider::registerEventListeners()`                                                                                                                                                                                                      | Implementadas; paridad legacy pendiente de cierre en rollout.               |
| Vinculación Webex implementada, validación real pendiente            | Acciones/servicios/webhook/livewire existen; coexistence doc marca Webex real pendiente                                                                                                                                                                | No declarar producción-ready.                                               |

### Corrección de numeración (colisión de IDs)

Hay colisión entre identificadores usados en historial/trabajos previos y los IDs NTF-028..037 de la tabla original:

| ID           | Uso histórico reportado                                                                             | Uso en tabla original de este plan           | Acción                                                                |
| ------------ | --------------------------------------------------------------------------------------------------- | -------------------------------------------- | --------------------------------------------------------------------- |
| NTF-028      | Consistencia catálogo `NotificationType`, labels/descripciones, preservación `is_enabled` en seeder | Administración de tipos                      | **Reservar histórico**; usar nuevo ID para administración de tipos.   |
| NTF-029      | Análisis/documentación coexistencia legacy/NM                                                       | Administración de canales                    | **Reservar histórico**; usar nuevo ID para administración de canales. |
| NTF-030..033 | Backlog en `docs/architecture/notification-coexistence.md`                                          | Vinculaciones/Historial/Detalle/Preferencias | **No reutilizar**; renumerar tareas pendientes de este plan.          |

> Para preservar trazabilidad, los IDs históricos NTF-028/029/030..033 citados en otros documentos **no se reasignan**. Las tareas pendientes de administración/UX/calidad/despliegue se renombran como **NTF-A01..A10** en este documento hasta que se acuerde una numeración definitiva.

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

**Estado**: `[x]` Implementada | **Validación**: `[~]` Decisiones operativas pendientes al despliegue.

Auditoría de integración y decisiones técnicas.

#### Tareas

- [x] Revisar DomainEventsNotify.md.
- [x] Verificar los eventos seleccionados en código.
- [x] Revisar la integración Webex existente (WFM Alerts).
- [x] Verificar configuración, credenciales y mecanismo de envío.
- [x] Identificar los mecanismos actuales de eventos, listeners y Jobs.
- [x] Revisar la infraestructura de colas de Laravel.
- [x] Revisar Identity/Core para determinar cómo identificar usuarios.
- [x] Revisar permisos y convenciones de módulos.
- [x] Definir si el bot ya dispone de una estrategia de identificación de destinatarios.
- [x] Documentar decisiones arquitectónicas definitivas.

#### Decisiones cerradas / pendientes

| Decisión          | Propuesta                           | Estado real                                            |
| ----------------- | ----------------------------------- | ------------------------------------------------------ |
| Módulo            | NotificationModule                  | Cerrada.                                               |
| Primer canal      | Webex                               | Cerrada para MVP.                                      |
| Persistencia      | PostgreSQL                          | Cerrada.                                               |
| Entrega           | Queue Jobs                          | Cerrada; reconciliar driver/cola en despliegue.        |
| Identidad         | OPSIS User ↔ Webex Person ID        | Cerrada a nivel diseño; validación E2E real pendiente. |
| Fuente de eventos | Eventos existentes de OPSIS         | Cerrada para NTF-020..027.                             |
| Generación        | Listener + Application Actions      | Cerrada.                                               |
| Reintentos        | Laravel Queue + control de delivery | Cerrada; ver resiliencia.                              |
| Seguridad         | Asociación verificada de identidad  | Parcial; falta auditoría integral.                     |
| Transacciones     | Eventos / listeners tras commit     | Cerrada en NM (`afterCommit` donde aplica).            |
| Idempotencia      | Clave de negocio por notificación   | Cerrada (`event_key`/UK en logs; claim en deliveries). |

### Fase 1 — Fundación

**Estado**: `[x]` Implementada | **Validación**: `[~]` Controles globales por confirmar.

Crear NotificationModule.

#### Tareas

- [x] Crear NotificationModuleProvider.
- [x] Registrar el módulo.
- [x] Registrar configuración.
- [x] Registrar rutas si corresponde.
- [x] Registrar bindings de contratos.
- [x] Definir convenciones de nombres.
- [x] Definir las fronteras entre Domain, Application, Infrastructure y Presentation.
- [x] Definir permisos iniciales.

#### Observaciones

- La configuración se expone en `config/notifications.php`; no se usa `mergeConfigFrom` en el provider (convención del repo).
- `notifications.enabled` existe pero no está conectado al flujo de envío NM. **No tratarlo como kill switch efectivo**.
- `NotificationChannelRegistry` registra `webex`; agregar canales no requiere tocar dispatcher/Job.

### Fase 2 — Persistencia

**Estado**: `[x]` Implementada | **Validación**: `[x]` Base estructural presente; revisar índices/uso operativo en admin.

Construir el Notification Registry.

#### Tablas implementadas (realidad)

| Tabla                               | Propósito                                    | Estado        |
| ----------------------------------- | -------------------------------------------- | ------------- |
| `notification_logs`                 | Notificación lógica / evento registrado      | Implementada. |
| `notification_log_recipients`       | Destinatarios por notificación               | Implementada. |
| `notification_log_deliveries`       | Entregas por destinatario/canal              | Implementada. |
| `notification_channel_accounts`     | Vinculación OPSIS ↔ canal externo            | Implementada. |
| `notification_link_challenges`      | Retos/códigos de vinculación Webex           | Implementada. |
| `notification_webex_inbound_events` | Eventos inbound Webex / idempotencia webhook | Implementada. |

> El plan original proponía `notification_types`. En la implementación actual los tipos se modelan con `App\Shared\Enums\NotificationType` y el campo `notification_logs.type`; no existe tabla `notification_types` en NM.

#### Tareas

- [x] Migraciones de registry/logs/recipients/deliveries.
- [x] Migraciones de cuentas de canal y linking.
- [x] Modelos con relaciones.
- [x] Integridad de datos / checks / índices base.
- [x] Persistencia operativa vía Actions/Queries (sin repositorios formales).
- [x] Prevención de duplicados por `event_key`/UK e idempotencia de delivery.

#### Criterios de aceptación

- Migraciones completas.
- Modelos con relaciones.
- Integridad de datos.
- Persistencia implementada según convenciones del módulo (Actions/Queries Eloquent, no Repository pattern).
- Pruebas de persistencia.
- Prevención de duplicados.

### Fase 3 — Application

**Estado**: `[x]` Implementada | **Validación**: `[~]` Falta validación integral de resiliencia/seguridad.

Implementar el núcleo de notificaciones.

#### Componentes reales

| Responsabilidad planificada     | Componente real                                                                  | Estado                             |
| ------------------------------- | -------------------------------------------------------------------------------- | ---------------------------------- |
| Crear/registrar notificación    | `RegisterNotificationAction`                                                     | Implementado.                      |
| Registrar log                   | `RegisterNotificationLogAction` / `CreateNotificationLogAction`                  | Implementado.                      |
| Registrar recipients/deliveries | `CreateNotificationLogRecipientsAction`, `CreateNotificationLogDeliveriesAction` | Implementado.                      |
| Resolver destinatarios          | `RecipientResolver`                                                              | Implementado (User/Employee/Team). |
| Despachar entregas pendientes   | `DispatchPendingDeliveriesAction`, `DispatchPendingDeliveriesCommand`            | Implementado.                      |
| Procesar entrega                | `ProcessNotificationDeliveryJob`                                                 | Implementado.                      |
| Contrato de canal               | `NotificationChannelInterface`                                                   | Implementado.                      |
| Historial/consultas             | Queries `GetNotificationLogsQuery`, `GetNotificationLog*`                        | Implementado (capa consulta).      |

#### Reglas de procesamiento confirmadas

- `RegisterNotificationAction` valida, registra log, resuelve destinatarios, registra recipients y deliveries en transacción.
- Si no hay destinatarios, conserva log como traza sin fallback.
- `ProcessNotificationDeliveryJob`: claim atómico `pending -> sending`, un intento por ejecución, reintentos reencolados por dispatcher/backoff.
- Entrega terminal: `delivered`, `failed`, `skipped`, `cancelled` (según esquema/checks).
- `channel-disabled` o `no-linked-account` => `skipped`.

#### Criterios de aceptación

- Se puede crear una notificación desde una Action. ✅
- Los destinatarios se resuelven correctamente. ✅
- Se registra la notificación. ✅
- Se registran las entregas. ✅
- Se encolan/procesan entregas. ✅
- El proceso es idempotente. ✅
- Las pruebas no requieren Webex real. ✅

### Fase 4 — Integración Webex

**Estado**: `[~]` Implementada, validación real pendiente | **Validación**: `[ ]` Webex real E2E.

Implementar Webex Notification Channel.

#### Observaciones

- Existe integración Webex mediante servicios/adaptadores del módulo (`WebexNotificationChannel`, `WebexLinkWebhookService`, controlador webhook, etc.).
- La integración técnica y pruebas simuladas están reportadas/implementadas; falta validación completa contra Webex real, credenciales reales, cuentas vinculadas reales y comportamiento operativo.
- Los errores de canal deshabilitado y cuenta no vinculada se marcan como `skipped`; no son reintentos recuperables automáticos.

#### Criterios de aceptación

- [~] Envío real a un usuario de prueba (pendiente validación en entorno real).
- [x] No se exponen credenciales por diseño/config.
- [x] Timeout controlado (config delivery/http/job).
- [x] Manejo de errores.
- [x] Registro de resultado.
- [x] Integración desacoplada.
- [x] Pruebas del canal usando mocks/simulaciones.

### Fase 5 — Identidad

**Estado**: `[~]` Implementada, validación real pendiente | **Validación**: `[ ]` E2E Webex real.

Vincular usuarios OPSIS con Webex.

#### Componentes reales observados

- `notification_channel_accounts`, `notification_link_challenges`, `notification_webex_inbound_events`.
- `GenerateWebexLinkChallengeAction`, `VerifyWebexLinkCodeAction`, `UnlinkWebexAccountAction`.
- `WebexLinkWebhookService`, `WebexWebhookController`.
- UI autoservicio: `Livewire/ManageWebexLink` + vista `manage-webex-link.blade.php`, ruta web.

#### Criterios de aceptación

- [x] Usuario autenticado solicita vinculación.
- [x] Código temporal válido (modelo/servicio implementado).
- [x] Bot recibe código (webhook implementado).
- [~] OPSIS identifica persona Webex en entorno real (pendiente validación E2E).
- [x] Asociación persistida.
- [x] Usuario puede desvincularse.
- [x] Asociación inválida no permite envío (resulta en skipped/no-linked-account).
- [~] Pruebas del ciclo completo con Webex real.

### Fase 6 — Integraciones de negocio

**Estado**: `[x]` Implementada | **Validación**: `[~]` Coexistencia legacy y paridad funcional pendientes.

Integrar eventos de dominio reales.

| Status | ID      | Tarea                                    | Validación | Observación                                                                          |
| ------ | ------- | ---------------------------------------- | ---------- | ------------------------------------------------------------------------------------ |
| [x]    | NTF-020 | Integración LeaveRequestCreated          | `[~]`      | Implementada. Pendiente verificar paridad completa de destinatarios con legacy.      |
| [x]    | NTF-021 | Integración LeaveRequestDecision         | `[~]`      | Implementada y probada. Revisar coexistencia de canal/timing con legacy.             |
| [x]    | NTF-022 | Integración ShiftSwapRequested           | `[~]`      | Implementada y probada. Revisar coexistencia.                                        |
| [x]    | NTF-023 | Integración ShiftSwapApproved            | `[~]`      | Implementada. Duplicidad legacy y diferencias de destinatarios/canales por resolver. |
| [x]    | NTF-024 | Integración WeeklySchedulePublished      | `[~]`      | Implementada. NM deduplica empleados con varias asignaciones.                        |
| [x]    | NTF-025 | Integración AttendanceIncidentRegistered | `[~]`      | Implementada y probada.                                                              |
| [x]    | NTF-026 | Integración AlertTriggered               | `[~]`      | Implementada. Falta completar paridad de reactivaciones y escalamiento.              |
| [x]    | NTF-027 | Integración WorkflowSubmitted            | `[~]`      | Implementada y probada.                                                              |

**Importante**: marcar estas tareas como completadas es correcto desde implementación técnica, **no** equivale a equivalencia funcional con legacy. Ver `docs/architecture/notification-coexistence.md`.

Asuntos abiertos de coexistencia:
- Duplicidad en `ShiftSwapApproved`.
- Diferencias de destinatarios entre listeners legacy y NM.
- Diferencias de canales: legacy usa database/broadcast/mail en algunos casos; NM usa Webex.
- Diferencias en alertas existentes/reactivadas/escalamiento.
- Eventos legacy no cubiertos por NM.

### Fase 7 — Administración

**Estado**: `[ ]` Pendiente / parcial | **Validación**: `[ ]`.

| Status | ID      | Tarea                     | Validación | Observación                                                                                                                                 |
| ------ | ------- | ------------------------- | ---------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| `[x]`  | NTF-A01 | Administración de tipos   | `[~]`      | Opción A implementada: catálogo tipado por enum, admin legacy `admin.notifications` con metadata/categoría/severidad/obligatoriedad; sin acoplar NM a `notification_configs`. |
| `[x]`  | NTF-A02 | Administración de canales | `[~]`      | `NotificationActivationPolicy` + controles en dispatcher/job; semántica deshabilitación temporal recuperable. Falta validación operativa real. |
| `[x]`  | NTF-A03 | Vinculaciones Webex       | `[~]`      | Admin `admin.notification-channel-accounts`: consulta/filtros/sin vinculación activa, desvinculación lógica con auditoría. Autoservicio preservado. |
| `[x]`  | NTF-A04 | Historial de entregas     | `[~]`      | Admin `admin.notification-deliveries`: listado por log, filtros, KPIs filtrados por agregación SQL. Read-only. |
| `[x]`  | NTF-A05 | Detalle de entregas       | `[~]`      | Detalle `admin.notification-deliveries/{log}`: resumen SQL, entregas paginadas, diagnóstico seguro, sin payloads/acciones operativas. |

### Fase 8 — Experiencia del usuario

**Estado**: `[ ]` Pendiente.

| Status | ID      | Tarea                   | Validación | Observación                                                                                   |
| ------ | ------- | ----------------------- | ---------- | --------------------------------------------------------------------------------------------- |
| `[ ]`  | NTF-A06 | Preferencias de usuario | `[ ]`      | Pendiente. Definir preferencias por canal/tipo respetando políticas obligatorias del sistema. |
| `[ ]`  | NTF-A07 | Historial personal      | `[ ]`      | Datos registrados en registry; falta UI de consulta personal con autorización.                |

### Fase 9 — Calidad y validación

**Estado**: `[ ]` Pendiente / parcial.

| Status | ID      | Tarea                  | Validación | Observación                                                                                                                                          |
| ------ | ------- | ---------------------- | ---------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| `[ ]`  | NTF-A08 | Pruebas de seguridad   | `[ ]`      | Hay pruebas específicas; falta auditoría integral (tokens, webhooks, permisos, acceso a historial, abuso de retries, PII en logs/payloads).          |
| `[~]`  | NTF-A09 | Pruebas de resiliencia | `[ ]`      | Hay cobertura de dispatcher/reintentos/recuperación reportada; faltan escenarios reales de Webex, concurrencia, colas, timeouts y fallos sostenidos. |

### Fase 10 — Despliegue

**Estado**: `[ ]` Pendiente.

| Status | ID      | Tarea              | Validación | Observación                                                                                        |
| ------ | ------- | ------------------ | ---------- | -------------------------------------------------------------------------------------------------- |
| `[ ]`  | NTF-A10 | Despliegue gradual | `[ ]`      | Existe análisis de coexistencia; falta rollout controlado, métricas, runbook y rollback operativo. |

## 4. Backlog de ejecución (reconciliado)

### 4.1. Núcleo implementado (histórico NTF-001..027)

| Status | ID | Tarea | Fase | Validación | Nota |
|---|---|---|---:|---|---|
| [x] | NTF-001 | Auditoría de integración existente | 0 | `[~]` | Diagnóstico realizado. |
| [x] | NTF-002 | Definir arquitectura y contratos | 0 | `[~]` | Decisiones documentadas. |
| [x] | NTF-003 | Crear NotificationModule | 1 | `[x]` | Estructura/provider creados. |
| [x] | NTF-004 | Registrar Provider y configuración | 1 | `[~]` | Config/provider ok; controles global/canal conectados por `NotificationActivationPolicy` (Bloque 1), falta validación operativa. |
| [x] | NTF-005 | Migración notifications/logs | 2 | `[x]` | Implementado como `notification_logs`. |
| [x] | NTF-006 | Migración recipients | 2 | `[x]` | Implementado. |
| [x] | NTF-007 | Migración deliveries | 2 | `[x]` | Implementado. |
| [x] | NTF-008 | Migración channel accounts | 2 | `[x]` | Implementado. |
| [~] | NTF-009 | Tipos de notificación / catálogo | 2 | `[~]` | No hay tabla `notification_types`; tipos via `App\Shared\Enums\NotificationType`. Cubierto de forma distinta al plan original. |
| [x] | NTF-010 | Models y persistencia | 2 | `[x]` | Implementado con Actions/Queries Eloquent, no Repository pattern. |
| [x] | NTF-011 | DTOs y Contracts | 3 | `[x]` | Implementado. |
| [x] | NTF-012 | Registro/orquestación | 3 | `[x]` | Nombre real: `RegisterNotificationAction`. |
| [x] | NTF-013 | RecipientResolver | 3 | `[x]` | User/Employee/Team. |
| [x] | NTF-014 | Notification Dispatcher | 3 | `[x]` | Dispatch asíncrono implementado. |
| [x] | NTF-015 | DeliverNotificationJob | 3 | `[x]` | Nombre real: `ProcessNotificationDeliveryJob`. |
| [~] | NTF-016 | WebexApiClient/adapter técnico | 4 | `[ ]` | Falta validación real Webex. |
| [~] | NTF-017 | Webex Notification Channel | 4 | `[ ]` | Falta entrega real E2E. |
| [x] | NTF-018 | Webex Formatter | 4 | `[~]` | Mantener pruebas de contenido/límites. |
| [~] | NTF-019 | Identity linking | 5 | `[ ]` | Falta validación E2E Webex real. |
| [x] | NTF-020 | Integración LeaveRequestCreated | 6 | `[~]` | Paridad legacy pendiente. |
| [x] | NTF-021 | Integración LeaveRequestDecision | 6 | `[~]` | Paridad legacy pendiente. |
| [x] | NTF-022 | Integración ShiftSwapRequested | 6 | `[~]` | Paridad legacy pendiente. |
| [x] | NTF-023 | Integración ShiftSwapApproved | 6 | `[~]` | Duplicidad/destinatarios/canales por resolver. |
| [x] | NTF-024 | Integración WeeklySchedulePublished | 6 | `[~]` | Paridad legacy pendiente. |
| [x] | NTF-025 | Integración AttendanceIncidentRegistered | 6 | `[~]` | Paridad legacy pendiente. |
| [x] | NTF-026 | Integración AlertTriggered | 6 | `[~]` | Falta reactivaciones/escalamiento. |
| [x] | NTF-027 | Integración WorkflowSubmitted | 6 | `[~]` | Paridad/expectativa de canal interno por confirmar. |

### 4.2. Trabajo pendiente (IDs nuevos para evitar colisión)

> Los IDs NTF-028..037 del plan original no se reutilizan. Se usan **NTF-A01..A10** y **NTF-B01..B08**.

| Status | ID | Tarea | Fase | Prioridad | Validación |
|---|---|---|---:|---:|---|
| [x] | NTF-A01 | Administración de tipos de notificación | 7 | P1 | `[~]` |
| [x] | NTF-A02 | Administración de canales y política de activación | 7 | P0 | `[~]` |
| [x] | NTF-A03 | Administración de vinculaciones Webex | 7 | P1 | `[~]` |
| [x] | NTF-A04 | Historial administrativo de entregas | 7 | P1 | `[~]` |
| [x] | NTF-A05 | Detalle de notificación y entregas | 7 | P1 | `[~]` |
| [ ] | NTF-A06 | Preferencias de usuario | 8 | P1 | `[ ]` |
| [ ] | NTF-A07 | Historial personal | 8 | P1 | `[ ]` |
| [ ] | NTF-A08 | Pruebas de seguridad integrales | 9 | P0 | `[ ]` |
| [~] | NTF-A09 | Pruebas de resiliencia integrales | 9 | P0 | `[ ]` |
| [ ] | NTF-A10 | Despliegue gradual y rollback operativo | 10 | P0 | `[ ]` |
| [ ] | NTF-B01 | Corrección del contrato `alert_events.employee_id` | 9 | P1 | `[ ]` |
| [ ] | NTF-B02 | Integrar `ShiftSwapRevoked` | 9 | P1 | `[ ]` |
| [ ] | NTF-B03 | Integrar `ScheduleAssignmentUpdated` | 9 | P1 | `[ ]` |
| [ ] | NTF-B04 | Escalamiento de alertas | 9 | P1 | `[ ]` |
| [ ] | NTF-B05 | Otros eventos ShiftSwap | 9 | P2 | `[ ]` |
| [ ] | NTF-B06 | `AdherenceAlertTriggered` | 9 | P2 | `[ ]` |
| [~] | NTF-B07 | Política de coexistencia y precedencia | 10 | P0 | `[~]` |
| [x] | NTF-B08 | Controles de activación reales | 1 | P0 | `[~]` |

## 5. Plan de trabajo detallado

## ENTREGA 1 — Control operativo y políticas

**Objetivo:** establecer cómo se habilitan, deshabilitan y controlan las notificaciones antes de construir la administración.

### NTF-A02 — Administración de canales y política de activación
**Estado:** Implementado en código/base documental (validación operativa pendiente)
**Prioridad:** P0

#### Actividades

1. [x] Niveles definidos: sistema completo y canal (NM). Tipo/preferencias de usuario quedan para NTF-A01/A06 con separación explícita.
2. [x] Semántica documentada: enabled/disabled; `skipped` terminal con causa; `failed` terminal; `cancelled` existente en esquema; `paused` no agregado al esquema, pausa temporal representada por `pending` bloqueado por policy (recuperable).
3. [x] `notifications.enabled` conectado a flujo NM (`NotificationActivationPolicy`, dispatcher/job).
4. [x] `channels.webex.enabled` conectado a dispatch/proceso; deshabilitación temporal no terminaliza.
5. [x] `notification_configs.is_enabled` permanece legacy; no gobierna NM.
6. [x] Controles en registro (trazabilidad), despacho y procesamiento Job.
7. [x] Deshabilitación no cancela silenciosamente pendientes recuperables; job libera a pending sin quemar intento.
8. [x] Pruebas de activación global/canal/reactivación/cuenta no vinculada/error temporal.

#### Criterios de aceptación

- [x] Existe una política documentada de activación (`docs/architecture/notification-policy.md`).
- [x] El control global tiene efecto real en código.
- [x] Los canales pueden habilitarse y deshabilitarse.
- [~] Las entregas pausadas pueden reanudarse (semántica recuperable vía `pending` + policy; no hay estado `paused` dedicado en DB).
- [x] Las entregas `skipped` conservan una causa identificable.
- [~] Los cambios administrativos no producen envíos duplicados (cubierto por diseño/claim; falta smoke operativo).
- [x] Existen pruebas para las transiciones de estado relevantes.

### NTF-B07 — Política de coexistencia y precedencia
**Estado:** Parcial (documentación base; decisiones operativas por evento pendientes)
**Prioridad:** P0

#### Actividades

1. [x] Revisar los listeners legacy que generan notificaciones para los eventos NTF-020..027 (base en `docs/architecture/notification-coexistence.md`).
2. [x] Clasificar mecanismos existentes: Webex, database, broadcast, correo, auditoría, operación de negocio.
3. [~] Definir qué mecanismos permanecen activos durante la transición (documentado a nivel general; falta decisión final por evento/ambiente).
4. [~] Identificar duplicidades por evento, destinatario y canal (identificadas a nivel documental; falta cierre operativo).
5. [~] Establecer estrategia de transición por integración.
6. [~] Documentar qué listeners pueden retirarse y cuáles deben permanecer.
7. [x] Preservar operaciones de negocio y listeners de auditoría como restricción explícita.

#### Integraciones que requieren especial atención

- `LeaveRequestCreated`: fallback de supervisor.
- `LeaveRequestDecision`: canales y timing legacy.
- `ShiftSwapRequested`: coexistencia de listeners.
- `ShiftSwapApproved`: duplicidad y diferencias de destinatarios.
- `WeeklySchedulePublished`: notificaciones por asignación frente a deduplicación por empleado.
- `AttendanceIncidentRegistered`: coexistencia con OperationsModule.
- `AlertTriggered`: reactivaciones y escalamiento.
- `WorkflowSubmitted`: expectativa de notificación interna.

#### Criterios de aceptación

- [~] Existe una matriz de coexistencia por evento (base documental; falta validación/cierre).
- [~] Cada mecanismo legacy tiene una decisión documentada.
- [ ] No existen duplicidades involuntarias (pendiente validación operativa).
- [x] Se preservan las operaciones de negocio.
- [x] Se preservan los registros de auditoría.
- [~] Existe una estrategia de retirada gradual.

### NTF-B08 — Controles de activación reales
**Estado:** Implementado en código (validación operativa pendiente)
**Prioridad:** P0

#### Actividades

1. [x] Revisar controles existentes (`notifications.enabled`, `channels.webex.enabled`, `notification_configs.is_enabled`).
2. [x] Conectar controles NM al flujo vía `NotificationActivationPolicy` (registro trazable, dispatch/proceso efectivos).
3. [x] Marcar/documentar `notification_configs.is_enabled` como legacy; NM no lo consume.
4. [x] Evitar doble fuente de verdad para NM Webex (config/policy); legacy separado explícitamente.
5. [x] Documentar precedencia en `docs/architecture/notification-policy.md`.

#### Criterios de aceptación

- [x] No existen controles de activación engañosos en NM (alcance legacy documentado).
- [x] Cada configuración tiene un consumidor identificable o está marcada legacy.
- [x] La precedencia está documentada.
- [x] Los cambios tienen cobertura de pruebas (validación operativa real pendiente).

---

## ENTREGA 2 — Administración

**Objetivo:** permitir que los administradores configuren y supervisen el comportamiento del NotificationModule.

### NTF-A01 — Administración de tipos de notificación
**Estado:** Implementado (Opción A, validación operativa pendiente)
**Prioridad:** P1

#### Actividades

1. [x] Auditar el catálogo `App\Shared\Enums\NotificationType`.
2. [x] Revisar las etiquetas y descripciones existentes.
3. [x] Determinar la fuente de verdad: Enum canónico; metadata tipada en `NotificationConfigService`/`NotificationTypeMetadataDTO` (código, label, descripción, categoría, severidad sugerida, obligatoriedad, disponibilidad). Sin duplicar catálogo en DB.
4. [x] Definir habilitación: `notification_configs` gobierna solo configuración legacy (BaseNotification/NotificationConfigService). NM Webex gobernado por `config/notifications.php` + `NotificationActivationPolicy`, sin acoplamiento.
5. [x] Evitar duplicación arbitraria en tabla.
6. [x] Implementar interfaz administrativa: `CoreModule\Livewire\Admin\NotificationAdmin` (`admin.notifications`), muestra alcance legacy vs NM.
7. [x] Permisos server-side `admin.system`.

#### Criterios de aceptación

- [x] Existe un catálogo completo de tipos.
- [x] Los tipos tienen etiquetas y descripciones.
- [x] Se puede consultar su configuración.
- [x] Se puede habilitar o deshabilitar cuando la política lo permita (legacy; obligatorios no deshabilitables).
- [~] Las notificaciones obligatorias respetan las restricciones definidas (mecanismo implementado; no hay tipos marcados obligatorios por defecto, decisión de producto pendiente).
- [x] La configuración se aplica efectivamente al flujo legacy; probado que no acopla/desacopla deliveries Webex NM.

### NTF-A03 — Administración de vinculaciones Webex
**Estado:** Implementado (validación operativa pendiente)
**Prioridad:** P1

#### Actividades

1. [x] Mantener el autoservicio actual de vinculación (`ManageWebexLink` / flujo NTF-015..018).
2. [x] Vista administrativa: `NotificationModule\Livewire\Admin\ManageChannelAccounts`, ruta `admin.notification-channel-accounts`.
3. [x] Consulta: usuario OPSIS, identidad externa (email + ID enmascarado), estado derivado, fechas vinculada/verificada/desvinculada. Filtros canal/estado/búsqueda, paginación, “sin vinculación activa”.
4. [x] Desvinculación administrativa lógica con `admin.system` server-side (`AdminUnlinkChannelAccountAction`, lockForUpdate, transacción).
5. [x] Auditoría: `AuditLog` en misma transacción (actor, usuario afectado, canal, account id, before/after, sin secretos).
6. [x] Documentado: deliveries pendientes procesadas sin cuenta activa/verificada terminan `skipped no-linked-account`; sin recuperación automática.
7. [x] No se exponen credenciales/tokens; IDs externos enmascarados en UI.

#### Criterios de aceptación

- [x] El usuario puede gestionar su propia vinculación.
- [x] El administrador puede consultar vinculaciones.
- [x] La desvinculación administrativa está protegida por permisos.
- [x] Las operaciones administrativas quedan auditadas.
- [x] Las entregas sin cuenta vinculada tienen un resultado controlado.

---

## ENTREGA 3 — Supervisión operativa

**Objetivo:** ofrecer herramientas para diagnosticar entregas, errores y comportamiento del sistema.

### NTF-A04 — Historial administrativo de entregas
**Estado:** Implementado (validación operativa pendiente)
**Prioridad:** P1

#### Actividades

1. [x] Reutilizar/compatibilizar con queries existentes; `GetNotificationLogsQuery`/`NotificationLogFiltersDTO` sin cambios de contrato.
2. [x] Vista `admin.notification-deliveries` (`ManageNotificationDeliveries`).
3. [x] Filtros: rango fechas, tipo, destinatario (nombre/email), canal, estado delivery, severidad.
4. [x] Indicadores sobre conjunto filtrado: notificaciones, entregas total, pendientes (incluye sending), entregadas, fallidas, omitidas/canceladas; agregación SQL.
5. [x] Paginación.
6. [x] `admin.system` server-side.
7. [x] Sin N+1 por diseño (with/withCount, selects acotados); sin duplicar logs por JOIN.

#### Criterios de aceptación

- [x] Se puede consultar el historial general.
- [x] Los filtros funcionan correctamente.
- [x] Los estados son consistentes con el Registry.
- [x] La vista permite localizar fallos.
- [x] El acceso está protegido.
- [x] Las consultas son eficientes (pendiente smoke con volumen real).

### NTF-A05 — Detalle de notificación y entregas
**Estado:** Implementado (read-only; acciones operativas pendientes)
**Prioridad:** P1

#### Actividades

1. [x] Vista detalle `admin.notification-deliveries/{notificationLog}` (`ShowNotificationDelivery`).
2. [x] Muestra tipo, ID, severidad, estado log, evento/origen, event_key/event_id, fechas reales (creada/ocurrida).
3. [x] Muestra destinatarios asociados.
4. [x] Muestra entregas por destinatario/canal, estado, intentos, fechas reales, external_message_id truncado.
5. [x] Muestra last_error seguro; diagnóstico contextual solo para códigos conocidos verificables. No expone `response`/`context`/payloads.
6. [ ] Acciones operativas (reintentar/reanudar/cancelar) — **no implementadas**, reservadas a bloque posterior.
7. [ ] Auditoría de acciones manuales — depende de acciones operativas.

#### Criterios de aceptación

- [x] Se puede inspeccionar una notificación completa.
- [x] Se pueden identificar los destinatarios.
- [x] Se pueden consultar los intentos y errores.
- [ ] Las acciones manuales respetan la máquina de estados (sin acciones aún).
- [ ] Las acciones administrativas quedan auditadas (sin acciones aún).
- [x] No se exponen secretos ni datos sensibles innecesarios.

---

## ENTREGA 4 — Experiencia del usuario

**Objetivo:** permitir que cada usuario consulte sus notificaciones y gestione sus preferencias dentro de las políticas del sistema.

### NTF-A06 — Preferencias de usuario
**Estado:** Pendiente
**Prioridad:** P1

#### Actividades

1. Definir el modelo de preferencias.
2. Determinar si las preferencias aplican por tipo, canal o ambos.
3. Definir notificaciones obligatorias que no pueden deshabilitarse.
4. Diseñar la interfaz de preferencias.
5. Implementar persistencia.
6. Integrar las preferencias con el flujo de registro y entrega.
7. Definir el comportamiento cuando una preferencia cambia con entregas pendientes.

#### Criterios de aceptación

- [ ] El usuario puede consultar sus preferencias.
- [ ] Puede modificar las preferencias permitidas.
- [ ] Las notificaciones obligatorias no pueden deshabilitarse.
- [ ] Los cambios tienen efecto en las nuevas entregas.
- [ ] Existe cobertura de pruebas.

### NTF-A07 — Historial personal
**Estado:** Pendiente
**Prioridad:** P1

#### Actividades

1. Diseñar la vista personal de notificaciones.
2. Consultar notificaciones asociadas al usuario autenticado.
3. Mostrar:
   - Tipo.
   - Título.
   - Fecha.
   - Severidad.
   - Estado.
4. Incorporar filtros básicos.
5. Permitir consultar el detalle.
6. Definir si el usuario puede marcar notificaciones como leídas.
7. Garantizar aislamiento entre usuarios.

#### Criterios de aceptación

- [ ] El usuario solo consulta sus propias notificaciones.
- [ ] Puede acceder al detalle autorizado.
- [ ] Los filtros funcionan.
- [ ] No existen fugas entre usuarios.
- [ ] Las acciones personales respetan las políticas de autorización.

---

## ENTREGA 5 — Estabilización y brechas funcionales

**Objetivo:** completar las validaciones necesarias y corregir los asuntos que impiden considerar el módulo preparado para producción.

### NTF-A08 — Pruebas de seguridad integrales
**Estado:** Pendiente
**Prioridad:** P0

#### Actividades

1. Auditar permisos de administración.
2. Verificar aislamiento del historial personal.
3. Revisar el mecanismo de vinculación Webex.
4. Revisar validación del webhook.
5. Verificar protección contra reutilización de códigos.
6. Revisar expiración y consumo atómico de desafíos.
7. Revisar rate limiting.
8. Verificar protección frente a eventos inbound duplicados.
9. Revisar información sensible en logs y payloads.
10. Revisar autorización de reintentos y cancelaciones manuales.

#### Criterios de aceptación

- [ ] Pruebas de autorización.
- [ ] Pruebas de aislamiento entre usuarios.
- [ ] Pruebas de abuso de webhook.
- [ ] Pruebas de expiración y reutilización de códigos.
- [ ] Pruebas de protección contra duplicados.
- [ ] Auditoría de información sensible.
- [ ] No existen vulnerabilidades críticas abiertas.

### NTF-A09 — Pruebas de resiliencia integrales
**Estado:** Parcial
**Prioridad:** P0

#### Actividades

1. Probar fallos de conexión con Webex.
2. Probar timeouts.
3. Probar respuestas HTTP no exitosas.
4. Probar límites y errores de API.
5. Probar reintentos y backoff.
6. Probar recuperación de entregas abandonadas en `sending`.
7. Probar concurrencia sobre una misma entrega.
8. Probar reinicio de workers.
9. Verificar compatibilidad entre driver de colas y Horizon.
10. Verificar comportamiento ante indisponibilidad sostenida.
11. Definir alertas operativas para fallos acumulados.

#### Criterios de aceptación

- [ ] Los errores transitorios se recuperan según política.
- [ ] Los errores permanentes no generan reintentos infinitos.
- [ ] No se producen entregas concurrentes duplicadas.
- [ ] Las entregas abandonadas se recuperan.
- [ ] Los workers pueden reiniciarse sin perder consistencia.
- [ ] La configuración de colas está reconciliada.
- [ ] Existe evidencia de pruebas de integración.

### NTF-B01 — Corrección del contrato `alert_events.employee_id`
**Estado:** Pendiente
**Prioridad:** P1

#### Actividades

1. Auditar la definición de la columna y su clave foránea.
2. Determinar si representa un `Employee` o un `User`.
3. Identificar todos los consumidores.
4. Definir el contrato canónico.
5. Preparar migración y backfill si corresponde.
6. Eliminar la resolución defensiva cuando el contrato sea consistente.
7. Agregar pruebas de integridad.

#### Criterios de aceptación

- [ ] La FK y el contrato representan la misma entidad.
- [ ] Los consumidores usan la misma semántica.
- [ ] Los registros históricos están conciliados.
- [ ] No se rompe la generación de alertas.

### NTF-B02 — Integrar `ShiftSwapRevoked`
**Estado:** Pendiente
**Prioridad:** P1

- [ ] Auditar el evento y su listener legacy.
- [ ] Definir destinatarios.
- [ ] Definir contenido y clave de idempotencia.
- [ ] Implementar listener adaptador.
- [ ] Agregar pruebas.
- [ ] Definir convivencia con el mecanismo legacy.

### NTF-B03 — Integrar `ScheduleAssignmentUpdated`
**Estado:** Pendiente
**Prioridad:** P1

- [ ] Auditar el evento y su contexto.
- [ ] Definir destinatarios afectados.
- [ ] Diferenciar cambios individuales de publicación semanal.
- [ ] Definir clave de idempotencia.
- [ ] Implementar listener adaptador.
- [ ] Agregar pruebas y revisar duplicidades.

### NTF-B04 — Escalamiento de alertas
**Estado:** Pendiente
**Prioridad:** P1

- [ ] Auditar el mecanismo actual de escalamiento.
- [ ] Definir un evento o contrato explícito.
- [ ] Definir destinatarios y niveles.
- [ ] Definir claves de idempotencia.
- [ ] Implementar integración sin confundir escalamiento con activación.
- [ ] Agregar pruebas de escalamiento y reactivación.

### NTF-B05 — Otros eventos ShiftSwap
**Estado:** Pendiente
**Prioridad:** P2

Evaluar individualmente:

- `ShiftSwapAccepted`.
- `ShiftSwapRejected`.
- `ShiftSwapCancelled`.
- `ShiftSwapRejectedByPeer`.

Para cada evento:

- [ ] Verificar existencia y uso real.
- [ ] Definir si necesita notificación.
- [ ] Definir destinatarios y contenido.
- [ ] Implementar únicamente cuando exista necesidad funcional.
- [ ] Probar idempotencia y coexistencia.

### NTF-B06 — `AdherenceAlertTriggered`
**Estado:** Pendiente
**Prioridad:** P2

- [ ] Auditar el evento y sus consumidores.
- [ ] Comparar su alcance con `AlertTriggered`.
- [ ] Determinar si requiere integración específica.
- [ ] Evitar duplicidad de notificaciones.
- [ ] Implementar si existe una diferencia funcional justificada.

---

## ENTREGA 6 — Producción

### NTF-A10 — Despliegue gradual y rollback operativo
**Estado:** Pendiente
**Prioridad:** P0

#### Actividades

1. Definir ambientes y configuración por ambiente.
2. Verificar credenciales y secretos Webex.
3. Configurar driver, colas y workers.
4. Configurar Horizon o el mecanismo de supervisión elegido.
5. Verificar ejecución del comando de despacho.
6. Preparar métricas de:
   - Notificaciones registradas.
   - Entregas pendientes.
   - Entregas exitosas.
   - Entregas fallidas.
   - Antigüedad de pendientes.
   - Tiempo de entrega.
7. Implementar logging y alertas.
8. Definir grupo piloto.
9. Activar progresivamente las integraciones.
10. Comparar resultados con los mecanismos legacy.
11. Ejecutar rollback controlado si aparecen fallos.
12. Retirar mecanismos legacy solo cuando exista paridad demostrada.

#### Criterios de aceptación

- [ ] Existe runbook de despliegue.
- [ ] Existe runbook de rollback.
- [ ] Las métricas están disponibles.
- [ ] Se ejecutó un piloto con usuarios reales.
- [ ] Se verificaron entregas reales por Webex.
- [ ] Se verificó ausencia de duplicidades.
- [ ] Existe evidencia de estabilidad.
- [ ] La retirada de legacy está aprobada y documentada.

## 6. Orden de ejecución recomendado

1. NTF-A02 — Política de activación.
2. NTF-B08 — Controles de activación reales.
3. NTF-B07 — Coexistencia y precedencia.
4. NTF-A01 — Administración de tipos.
5. NTF-A03 — Administración de vinculaciones.
6. NTF-A04 — Historial administrativo.
7. NTF-A05 — Detalle de entregas.
8. NTF-A08 — Seguridad integral.
9. NTF-A09 — Resiliencia integral.
10. NTF-B01..B04 — Brechas funcionales P1.
11. NTF-A06 — Preferencias.
12. NTF-A07 — Historial personal.
13. NTF-B05..B06 — Evaluaciones P2.
14. NTF-A10 — Rollout y rollback.

Las tareas de seguridad y resiliencia deben comenzar desde las primeras entregas, aunque su cierre formal ocurra antes del despliegue.

## 7. Condiciones para declarar el módulo listo para producción

- El control global y los controles por canal/tipo funcionan realmente.
- Las entregas pausadas, omitidas y fallidas tienen semánticas diferenciadas.
- Las cuentas Webex están verificadas en un entorno real.
- Existe paridad funcional acordada para las integraciones que se migrarán.
- No existen duplicidades involuntarias con listeners legacy.
- Los administradores pueden supervisar y diagnosticar entregas.
- Los usuarios solo acceden a sus propias notificaciones.
- Las pruebas de seguridad y resiliencia están aprobadas.
- El sistema dispone de métricas, alertas, runbook y rollback.
- La retirada de mecanismos legacy está respaldada por evidencia.
