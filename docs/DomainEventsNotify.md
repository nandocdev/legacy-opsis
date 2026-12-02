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

| Status | ID | Tarea | Fase | Validación | Nota |
|---|---|---|---:|---|---|
| [x] | NTF-001 | Auditoría de integración existente | 0 | `[~]` | Diagnóstico realizado. |
| [x] | NTF-002 | Definir arquitectura y contratos | 0 | `[~]` | Decisiones documentadas. |
| [x] | NTF-003 | Crear NotificationModule | 1 | `[x]` | Estructura/provider creados. |
| [x] | NTF-004 | Registrar Provider y configuración | 1 | `[~]` | `notifications.enabled` no es kill switch efectivo. |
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
| [~] | NTF-A01 | Administración de tipos de notificación | 7 | P1 | `[ ]` |
| [ ] | NTF-A02 | Administración de canales y política de activación | 7 | P0 | `[ ]` |
| [~] | NTF-A03 | Administración de vinculaciones Webex | 7 | P1 | `[ ]` |
| [ ] | NTF-A04 | Historial administrativo de entregas | 7 | P1 | `[ ]` |
| [ ] | NTF-A05 | Detalle de notificación y entregas | 7 | P1 | `[ ]` |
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
| [ ] | NTF-B07 | Política de coexistencia y precedencia | 10 | P0 | `[ ]` |
| [ ] | NTF-B08 | Controles de activación reales | 1 | P0 | `[ ]` |

## 5. Plan de trabajo detallado

## ENTREGA 1 — Control operativo y políticas

**Objetivo:** establecer cómo se habilitan, deshabilitan y controlan las notificaciones antes de construir la administración.

### NTF-A02 — Administración de canales y política de activación
**Estado:** Pendiente  
**Prioridad:** P0

#### Actividades

1. Definir los niveles de activación:
   - Sistema completo.
   - Canal de entrega.
   - Tipo de notificación.
   - Preferencias individuales del usuario.
2. Definir el comportamiento de cada estado:
   - `enabled`: permite procesar nuevas entregas.
   - `disabled`: impide nuevas entregas por decisión administrativa.
   - `paused`: conserva entregas pendientes para reanudarlas posteriormente.
   - `skipped`: entrega descartada por una condición que impide su ejecución.
   - `failed`: entrega que agotó los intentos o terminó con un error no recuperable.
   - `cancelled`: entrega cancelada explícitamente.
3. Resolver el comportamiento de `notifications.enabled`.
4. Definir el alcance real de `channels.webex.enabled`.
5. Determinar si `notification_configs.is_enabled` seguirá siendo una configuración legacy o si tendrá alguna responsabilidad en el nuevo módulo.
6. Implementar los controles en los puntos correspondientes del flujo:
   - Registro.
   - Despacho.
   - Procesamiento del Job.
7. Garantizar que una desactivación no convierta automáticamente entregas recuperables en estados terminales.
8. Incorporar pruebas de cada transición.

#### Criterios de aceptación

- [ ] Existe una política documentada de activación.
- [ ] El control global tiene efecto real.
- [ ] Los canales pueden habilitarse y deshabilitarse.
- [ ] Las entregas pausadas pueden reanudarse.
- [ ] Las entregas `skipped` conservan una causa identificable.
- [ ] Los cambios administrativos no producen envíos duplicados.
- [ ] Existen pruebas para las transiciones de estado.

### NTF-B07 — Política de coexistencia y precedencia
**Estado:** Pendiente  
**Prioridad:** P0

#### Actividades

1. Revisar los listeners legacy que generan notificaciones para los eventos NTF-020..027.
2. Clasificar cada mecanismo existente:
   - Notificación Webex.
   - Notificación database.
   - Broadcast.
   - Correo electrónico.
   - Registro de auditoría.
   - Operación de negocio.
3. Definir qué mecanismos permanecen activos durante la transición.
4. Identificar duplicidades por evento, destinatario y canal.
5. Establecer una estrategia de transición por integración.
6. Documentar qué listeners pueden retirarse y cuáles deben permanecer.
7. Preservar operaciones de negocio y listeners de auditoría.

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

- [ ] Existe una matriz de coexistencia por evento.
- [ ] Cada mecanismo legacy tiene una decisión documentada.
- [ ] No existen duplicidades involuntarias.
- [ ] Se preservan las operaciones de negocio.
- [ ] Se preservan los registros de auditoría.
- [ ] Existe una estrategia de retirada gradual.

### NTF-B08 — Controles de activación reales
**Estado:** Pendiente  
**Prioridad:** P0

#### Actividades

1. Revisar todos los controles de configuración existentes.
2. Conectar los controles que correspondan al nuevo flujo.
3. Retirar o marcar como legacy los controles que no tengan efecto.
4. Evitar que existan dos fuentes de verdad para habilitar una misma notificación.
5. Documentar precedencia entre configuración global, canal y tipo.

#### Criterios de aceptación

- [ ] No existen controles de activación engañosos.
- [ ] Cada configuración tiene un consumidor identificable.
- [ ] La precedencia está documentada.
- [ ] Los cambios tienen cobertura de pruebas.

---

## ENTREGA 2 — Administración

**Objetivo:** permitir que los administradores configuren y supervisen el comportamiento del NotificationModule.

### NTF-A01 — Administración de tipos de notificación
**Estado:** Parcial  
**Prioridad:** P1

#### Actividades

1. Auditar el catálogo `App\Shared\Enums\NotificationType`.
2. Revisar las etiquetas y descripciones existentes.
3. Determinar la fuente de verdad para:
   - Código del tipo.
   - Nombre visible.
   - Descripción.
   - Categoría.
   - Severidad.
   - Disponibilidad.
   - Obligatoriedad.
4. Definir cómo se administra la habilitación de cada tipo.
5. Evitar duplicar el catálogo del Enum en una tabla sin necesidad funcional.
6. Implementar la interfaz administrativa.
7. Incorporar permisos para consultar y modificar configuraciones.

#### Criterios de aceptación

- [ ] Existe un catálogo completo de tipos.
- [ ] Los tipos tienen etiquetas y descripciones.
- [ ] Se puede consultar su configuración.
- [ ] Se puede habilitar o deshabilitar cuando la política lo permita.
- [ ] Las notificaciones obligatorias respetan las restricciones definidas.
- [ ] La configuración se aplica efectivamente al flujo.

### NTF-A03 — Administración de vinculaciones Webex
**Estado:** Parcial  
**Prioridad:** P1

#### Actividades

1. Mantener el autoservicio actual de vinculación.
2. Diseñar una vista administrativa de cuentas vinculadas.
3. Permitir consultar:
   - Usuario OPSIS.
   - Identificador Webex.
   - Estado de vinculación.
   - Fecha de vinculación.
   - Fecha de última verificación, si está disponible.
4. Permitir desvinculación administrativa con autorización.
5. Registrar auditoría de las operaciones administrativas.
6. Definir qué ocurre con las entregas pendientes cuando se desvincula una cuenta.
7. Evitar exponer identificadores sensibles o credenciales innecesarias.

#### Criterios de aceptación

- [ ] El usuario puede gestionar su propia vinculación.
- [ ] El administrador puede consultar vinculaciones.
- [ ] La desvinculación administrativa está protegida por permisos.
- [ ] Las operaciones administrativas quedan auditadas.
- [ ] Las entregas sin cuenta vinculada tienen un resultado controlado.

---

## ENTREGA 3 — Supervisión operativa

**Objetivo:** ofrecer herramientas para diagnosticar entregas, errores y comportamiento del sistema.

### NTF-A04 — Historial administrativo de entregas
**Estado:** Pendiente  
**Prioridad:** P1

#### Actividades

1. Revisar las Queries existentes para reutilizar las consultas disponibles.
2. Diseñar una vista de historial general.
3. Implementar filtros por:
   - Rango de fechas.
   - Tipo de notificación.
   - Destinatario.
   - Canal.
   - Estado.
   - Severidad.
4. Incorporar indicadores:
   - Total de notificaciones.
   - Entregas pendientes.
   - Entregas exitosas.
   - Entregas fallidas.
   - Entregas omitidas.
5. Incorporar paginación.
6. Aplicar autorización por rol y permisos.
7. Evitar consultas N+1 y cargas innecesarias.

#### Criterios de aceptación

- [ ] Se puede consultar el historial general.
- [ ] Los filtros funcionan correctamente.
- [ ] Los estados son consistentes con el Registry.
- [ ] La vista permite localizar fallos.
- [ ] El acceso está protegido.
- [ ] Las consultas son eficientes.

### NTF-A05 — Detalle de notificación y entregas
**Estado:** Pendiente  
**Prioridad:** P1

#### Actividades

1. Crear una vista de detalle de la notificación.
2. Mostrar:
   - Tipo.
   - Título y contenido.
   - Fecha de registro.
   - Evento de origen.
   - Clave de idempotencia.
   - Severidad.
3. Mostrar destinatarios.
4. Mostrar entregas por destinatario y canal.
5. Mostrar intentos, fechas y errores.
6. Mostrar respuesta externa cuando exista y sea seguro hacerlo.
7. Definir acciones operativas permitidas:
   - Reintentar entregas recuperables.
   - Reanudar entregas pausadas.
   - Cancelar entregas pendientes.
8. Registrar auditoría de las acciones manuales.

#### Criterios de aceptación

- [ ] Se puede inspeccionar una notificación completa.
- [ ] Se pueden identificar los destinatarios.
- [ ] Se pueden consultar los intentos y errores.
- [ ] Las acciones manuales respetan la máquina de estados.
- [ ] Las acciones administrativas quedan auditadas.
- [ ] No se exponen secretos ni datos sensibles innecesarios.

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
