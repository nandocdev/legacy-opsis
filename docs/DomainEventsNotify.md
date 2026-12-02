# Plan de implementación — NotificationModule (OPSIS / WFM Alerts)

> **Actualizado**: 2026-12-02 — contrastado con código y documentación de arquitectura.
> **Fuentes de verdad**: código en `app/Modules/NotificationModule/`, `config/notifications.php`, `app/Shared/Enums/NotificationType.php`, `docs/architecture/notification-coexistence.md`, git log e informes de trabajo.

Objetivo: implementar un sistema centralizado de notificaciones, basado en eventos, desacoplado de los módulos de OPSIS y con Webex como primer canal de entrega.

El plan está diseñado para ejecutarse sobre la arquitectura modular existente de OPSIS, aprovechando los eventos ya identificados en este documento, sin reconstruir los mecanismos existentes ni introducir abstracciones prematuras.

## Estado real contrastado con código

### Resumen ejecutivo

El núcleo de NotificationModule está construido: persistencia, resolución de destinatarios, registro, despacho, entregas asíncronas, canal Webex e integraciones de negocio NTF-020..027. **Lo que falta no es principalmente el motor**; faltan administración, experiencia de usuario, validación integral y rollout controlado.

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
| `notifications.enabled` existe pero no actúa como kill switch global | `config/notifications.php` define `enabled`; no hay consumo en `app/Modules/NotificationModule/`                                                                                                                                                       | No declararlo como control operativo efectivo hasta conectarlo al flujo.    |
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
| `[~]`  | NTF-A01 | Administración de tipos   | `[ ]`      | Catálogo/enum/seed legacy cubiertos históricamente (NTF-028 histórico). Falta UI/gestión funcional NM y definir fuente de verdad operativa. |
| `[ ]`  | NTF-A02 | Administración de canales | `[ ]`      | Pendiente. Debe contemplar disponibilidad, configuración, estado y semántica de habilitar/deshabilitar (skipped vs paused).                 |
| `[~]`  | NTF-A03 | Vinculaciones Webex       | `[ ]`      | Existe autoservicio. Falta definir supervisión/desvinculación administrativa y auditoría.                                                   |
| `[ ]`  | NTF-A04 | Historial de entregas     | `[ ]`      | Persistencia y queries existen; falta UI administrativa con filtros.                                                                        |
| `[ ]`  | NTF-A05 | Detalle de entregas       | `[ ]`      | Falta vista de detalle con destinatarios, canales, intentos, errores, respuesta externa y acciones permitidas.                              |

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

| Status | ID      | Tarea                                    | Fase | Validación | Nota                                                                                                                           |
| ------ | ------- | ---------------------------------------- | ---: | ---------- | ------------------------------------------------------------------------------------------------------------------------------ |
| [x]    | NTF-001 | Auditoría de integración existente       |    0 | `[~]`      | Diagnóstico realizado.                                                                                                         |
| [x]    | NTF-002 | Definir arquitectura y contratos         |    0 | `[~]`      | Decisiones documentadas.                                                                                                       |
| [x]    | NTF-003 | Crear NotificationModule                 |    1 | `[x]`      | Estructura/provider creados.                                                                                                   |
| [x]    | NTF-004 | Registrar Provider y configuración       |    1 | `[~]`      | `notifications.enabled` no es kill switch efectivo.                                                                            |
| [x]    | NTF-005 | Migración notifications/logs             |    2 | `[x]`      | Implementado como `notification_logs`.                                                                                         |
| [x]    | NTF-006 | Migración recipients                     |    2 | `[x]`      | Implementado.                                                                                                                  |
| [x]    | NTF-007 | Migración deliveries                     |    2 | `[x]`      | Implementado.                                                                                                                  |
| [x]    | NTF-008 | Migración channel accounts               |    2 | `[x]`      | Implementado.                                                                                                                  |
| [~]    | NTF-009 | Tipos de notificación / catálogo         |    2 | `[~]`      | No hay tabla `notification_types`; tipos via `App\Shared\Enums\NotificationType`. Cubierto de forma distinta al plan original. |
| [x]    | NTF-010 | Models y persistencia                    |    2 | `[x]`      | Implementado con Actions/Queries Eloquent, no Repository pattern.                                                              |
| [x]    | NTF-011 | DTOs y Contracts                         |    3 | `[x]`      | Implementado.                                                                                                                  |
| [x]    | NTF-012 | Registro/orquestación                    |    3 | `[x]`      | Nombre real: `RegisterNotificationAction`.                                                                                     |
| [x]    | NTF-013 | RecipientResolver                        |    3 | `[x]`      | User/Employee/Team.                                                                                                            |
| [x]    | NTF-014 | Notification Dispatcher                  |    3 | `[x]`      | Dispatch asíncrono implementado.                                                                                               |
| [x]    | NTF-015 | DeliverNotificationJob                   |    3 | `[x]`      | Nombre real: `ProcessNotificationDeliveryJob`.                                                                                 |
| [~]    | NTF-016 | WebexApiClient/adapter técnico           |    4 | `[ ]`      | Falta validación real Webex.                                                                                                   |
| [~]    | NTF-017 | Webex Notification Channel               |    4 | `[ ]`      | Falta entrega real E2E.                                                                                                        |
| [x]    | NTF-018 | Webex Formatter                          |    4 | `[~]`      | Mantener pruebas de contenido/límites.                                                                                         |
| [~]    | NTF-019 | Identity linking                         |    5 | `[ ]`      | Falta validación E2E Webex real.                                                                                               |
| [x]    | NTF-020 | Integración LeaveRequestCreated          |    6 | `[~]`      | Paridad legacy pendiente.                                                                                                      |
| [x]    | NTF-021 | Integración LeaveRequestDecision         |    6 | `[~]`      | Paridad legacy pendiente.                                                                                                      |
| [x]    | NTF-022 | Integración ShiftSwapRequested           |    6 | `[~]`      | Paridad legacy pendiente.                                                                                                      |
| [x]    | NTF-023 | Integración ShiftSwapApproved            |    6 | `[~]`      | Duplicidad/destinatarios/canales por resolver.                                                                                 |
| [x]    | NTF-024 | Integración WeeklySchedulePublished      |    6 | `[~]`      | Paridad legacy pendiente.                                                                                                      |
| [x]    | NTF-025 | Integración AttendanceIncidentRegistered |    6 | `[~]`      | Paridad legacy pendiente.                                                                                                      |
| [x]    | NTF-026 | Integración AlertTriggered               |    6 | `[~]`      | Falta reactivaciones/escalamiento.                                                                                             |
| [x]    | NTF-027 | Integración WorkflowSubmitted            |    6 | `[~]`      | Paridad/expectativa de canal interno por confirmar.                                                                            |

### 4.2. Trabajo pendiente (IDs nuevos para evitar colisión)

| Status | ID      | Tarea                                              | Fase | Prioridad | Validación | Dependencias                                                                 |
| ------ | ------- | -------------------------------------------------- | ---: | --------: | ---------- | ---------------------------------------------------------------------------- |
| [~]    | NTF-A01 | Administración de tipos                            |    7 |        P1 | `[ ]`      | Definir fuente de verdad (enum Shared vs config legacy).                     |
| [ ]    | NTF-A02 | Administración de canales y política de activación |    7 |        P0 | `[ ]`      | Definir semántica de `notifications.enabled`, canal enabled, skipped/paused. |
| [~]    | NTF-A03 | Vinculaciones Webex: autoservicio + administración |    7 |        P1 | `[ ]`      | NTF-019 E2E; permisos admin.                                                 |
| [ ]    | NTF-A04 | Historial de entregas (UI admin)                   |    7 |        P1 | `[ ]`      | Queries existentes; NTF-A02.                                                 |
| [ ]    | NTF-A05 | Detalle de entregas (UI admin)                     |    7 |        P1 | `[ ]`      | NTF-A04.                                                                     |
| [ ]    | NTF-A06 | Preferencias de usuario                            |    8 |        P1 | `[ ]`      | NTF-A01/A02; política de obligatorias.                                       |
| [ ]    | NTF-A07 | Historial personal                                 |    8 |        P1 | `[ ]`      | Modelo de autorización/privacidad.                                           |
| [ ]    | NTF-A08 | Pruebas de seguridad integrales                    |    9 |        P0 | `[ ]`      | Antes de rollout.                                                            |
| [~]    | NTF-A09 | Pruebas de resiliencia integrales                  |    9 |        P0 | `[ ]`      | Completar escenarios reales.                                                 |
| [ ]    | NTF-A10 | Despliegue gradual y rollback operativo            |   10 |        P0 | `[ ]`      | NTF-A02/A08/A09 + coexistencia.                                              |

### 4.3. Backlog adicional (fuera de la tabla original, requerido para producción)

| Status | ID      | Trabajo                               | Prioridad | Observación                                                                                                                                     |
| ------ | ------- | ------------------------------------- | --------: | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| [ ]    | NTF-B01 | Corrección `alert_events.employee_id` |        P1 | Inconsistencia preexistente: FK/contrato vs uso como Employee. NM mitiga defensivamente; requiere contrato canónico/migración/backfill.         |
| [ ]    | NTF-B02 | Integrar `ShiftSwapRevoked`           |        P1 | Evento legacy sin integración NM.                                                                                                               |
| [ ]    | NTF-B03 | Integrar `ScheduleAssignmentUpdated`  |        P1 | Cubrir cambios individuales, no solo publicación semanal.                                                                                       |
| [ ]    | NTF-B04 | Escalamiento de alertas               |        P1 | Definir evento/contrato/idempotencia; no mapear escalación como activación simple.                                                              |
| [ ]    | NTF-B05 | Otros eventos ShiftSwap               |        P2 | Evaluar Accepted, Rejected, Cancelled, RejectedByPeer según paridad funcional.                                                                  |
| [ ]    | NTF-B06 | `AdherenceAlertTriggered`             |        P2 | Evaluar ruta específica vs cobertura por `AlertTriggered`.                                                                                      |
| [ ]    | NTF-B07 | Política de coexistencia/precedencia  |        P0 | Definir qué canales/listeners legacy permanecen activos durante y después del rollout; evitar doble entrega por mismo canal/hecho/destinatario. |
| [ ]    | NTF-B08 | Controles de activación reales        |        P0 | Conectar o retirar `notifications.enabled` y definir rol operativo de `notification_configs.is_enabled` frente a NM.                            |

## 5. Recomendación de orden de trabajo

No comenzar por vistas administrativas sin cerrar decisiones que condicionan comportamiento.

1. **Cerrar NTF-A02 / NTF-B08**: política de activación por canal/tipo y semántica de `skipped/paused/disabled`.
2. **Completar NTF-A01**: fuente de verdad de tipos, estados, etiquetas y controles administrativos.
3. **Completar NTF-A03**: autoservicio vs supervisión administrativa de vinculaciones Webex.
4. **Implementar NTF-A04 y NTF-A05**: supervisión operativa de entregas.
5. **Implementar NTF-A06 y NTF-A07**: experiencia de usuario.
6. **Cerrar NTF-A08 y NTF-A09**: seguridad y resiliencia antes de producción.
7. **Ejecutar NTF-A10 + NTF-B07**: rollout gradual con evidencia y rollback; retirar legacy solo con paridad demostrada.

## 6. Definition of Done — cada tarea

- [ ] Cumple el alcance.
- [ ] Respeta la arquitectura modular.
- [ ] No introduce dependencias indebidas.
- [ ] Tiene pruebas apropiadas.
- [ ] Las pruebas pasan.
- [ ] Se revisa la seguridad cuando aplica.
- [ ] No deja código muerto.
- [ ] No introduce duplicación innecesaria.
- [ ] Documenta decisiones relevantes.
- [ ] Tiene validación explícita (implementación vs. validación operativa).

## 7. Plan de entregas (actualizado)

### ENTREGA 1 — Notification Core
Fases 0–3. **Estado**: completada a nivel implementación; validación operativa parcial.

### ENTREGA 2 — Webex Integration
Fases 4–5. **Estado**: implementada técnicamente; pendiente E2E Webex real.

### ENTREGA 3 — WFM/Operations/Workflows Notifications
Fase 6. **Estado**: implementada; pendiente paridad/coexistencia legacy.

### ENTREGA 4 — Notification Administration
Fases 7–8. **Estado**: pendiente.

### ENTREGA 5 — Production Ready
Fases 9–10. **Estado**: pendiente.

## 8. Conclusión

El NotificationModule tiene el motor construido. Para considerarlo listo para producción faltan tres dimensiones:

1. **Administración**: configurable y supervisable.
2. **Experiencia**: preferencias e historial para el usuario.
3. **Producción**: seguridad, resiliencia, coexistencia legacy y rollout controlado verificados.

No avanzar con retiro de legacy ni declarar equivalencia funcional hasta cerrar la política de coexistencia y la validación E2E de Webex.
