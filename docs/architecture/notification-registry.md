# Notification Registry — Diseño técnico (NTF-005)

> Alcance: especificación del modelo de datos. **No crea migraciones, modelos ni toca la BD.**
> Base para implementar NTF-006 sin decisiones estructurales pendientes, salvo las marcadas en §14.

## 1. Objetivo y alcance

Definir las tablas, relaciones, restricciones, estados, índices e idempotencia del registro de
notificaciones del `NotificationModule`: qué ocurrió (notificación lógica), a quién (destinatarios)
y qué pasó en cada canal (entregas), más la vinculación OPSIS ↔ identidades externas.

## 2. Hallazgos de auditoría

### 2.1 Módulo y config (NTF-003/004)

- `app/Modules/NotificationModule/` existe con `Providers/`, `Routes/`, `Resources/Views/`.
- `config/notifications.php`: `enabled`, `queue.{connection,name}`, `channels.webex.enabled`.
- Provider sin `mergeConfigFrom` (canon verificado: ningún módulo lo usa).

### 2.2 Configuración existente — reutilizar

- Migración `CoreModule/Database/Migrations/2026_07_30_000001_create_notification_configs_table.php`:
  `bigIncrements id`, `event_type unique`, `label`, `description?`, `is_enabled default true`,
  `jsonb channels` (NOT NULL), `recipient_type?`, `jsonb recipient_config?`, `timestamps()`.
- Modelo `CoreModule/Models/NotificationConfig.php` extiende `BaseModel` (ULID) mientras la
  migración crea `bigIncrements` → **inconsistencia preexistente, no tocar en NTF-005/006**.
- `NotificationConfigService`: `getChannels()` default `['database','broadcast']` si no hay fila.
- `NotificationType` (19 casos). Deuda: `defaultLabel/defaultDescription` no cubren
  `shift_swap.revoked` → `UnhandledMatchError` potencial en `getAllConfigs()` (documentado en NTF-004).

### 2.3 Identidad

- `users`: `$table->id()` = **bigint**, `SoftDeletes`, `timestamps()`, `email unique`, `is_active`.
  Decisión institucional vigente (`2026_08_24_align_actor_fks_to_users`): **actor = `users.id`**;
  las FKs de actor (`supervisor_id`, `requester_id`, `approver_id`, `created_by`) apuntan a `users`
  con `ON DELETE SET NULL`. Destinatario del registry = `users.id` (bigint, `foreignId`).
- `User` usa `Notifiable`; sin `routeNotificationForWebex` (deuda M016, NTF-016/019).

### 2.4 Convenciones de persistencia (muestra verificada)

| Ámbito | PK propia | FK | JSON | Soft deletes | onDelete | Timestamps |
|---|---|---|---|---|---|---|
| `users`, `employees`, `skills` | `id()` bigint | `foreignId` | `jsonb` (`employees.metadata`) | sí (`users`, `employees`) | `cascade` propio / `restrict` catálogos / `set null` nullable | `timestamps()` |
| Wfm (`shift_swap_*`, catálogos) | `id()` bigint | `foreignId → employees` | `jsonb` snapshots | no | `cascade` | `timestampsTz()` |
| Operations (`attendance`, `alerts_*`) | `id()`/`bigIncrements` bigint (excepción: `agent_interval_metrics` ULID) | `foreignId` (`→users` si es actor) | `jsonb` | no | `cascadeOnDelete` propio / `nullOnDelete` nullable | `timestamps()` |
| Directory/Geo | `id()` bigint | `foreignId` jerárquico | — | no | `cascade` | `timestamps()` |
| `notification_configs` | `bigIncrements` | — | `jsonb` | no | — | `timestamps()` |
| `notifications` (nativa) | `uuid` | `foreignId user_id?` + `morphs` | `json` (no `jsonb`) | no | `cascade` | `timestamps()` |

- `foreignUlid` solo existe en Analytics/Quality entre tablas ULID nuevas; **cero usos** en los
  módulos auditados. Conclusión: registry nuevo → PKs `id()` bigint, FKs `foreignId`, `jsonb`,
  `timestamps()` (mayoría Core/Personnel/Operations/Directory; Wfm usa `Tz` pero la zona se
  gestiona a nivel app `America/Panama`).

### 2.5 Colisión con la tabla estándar Laravel `notifications` — CONFIRMADA

- `database/migrations/2026_03_26_100951_create_notifications_table.php` recrea `notifications`
  compatible con el driver `database`: PK `uuid`, `type`, `morphs('notifiable')`, `json data`,
  `read_at?`, más columnas proyecto (`user_id?`, `title?`, `message?`, `is_read`, `expires_at?`).
- **Está en uso productivo**: 46 call sites `$user->notify(...)` / `Notification::send(...)` con
  canal `database` (vía `BaseNotification::via()` y `NotificationConfigService`), y la UI lee
  `read_at`/`is_read`. Es el store vivo de notificaciones in-app.

## 3. Decisiones arquitectónicas

### 3.1 DEC-001 — No compartir la tabla `notifications`

| Alternativa | Veredicto |
|---|---|
| A. Reutilizar `notifications` para el registry | **Rechazada.** Forma morph (`notifiable_type/id`, `data`, `read_at`) propiedad del framework (`DatabaseNotification`); forzar la granularidad evento→destinatarios→entregas ahí acopla el registry a internals de Laravel y a su historial de migraciones. |
| B. Renombrar/prefijar todo (`ntf_*`) | **Rechazada.** Prefijo inédito en el repo; ruido sin beneficio. |
| C. Familia `notification_log_*` + `notification_channel_accounts` | **Recomendada.** Solo `notifications` colisiona; `notification_recipients/deliveries/channel_accounts` no, pero se renombra la familia completa por simetría. `notification_channel_accounts` conserva el nombre del plan (sin colisión). |

Tablas resultantes: `notification_logs`, `notification_log_recipients`,
`notification_log_deliveries`, `notification_channel_accounts`. Reutilización de
`notification_configs` intacta.

### 3.2 DEC-002 — Granularidad: una fila lógica por (evento, tipo)

`notification_logs` es independiente de destinatarios: un evento genera **una** fila lógica con su
contexto; `notification_log_recipients` la expande por usuario; `notification_log_deliveries`
expande cada destinatario por canal. Lectura (`read_at`/`is_read`) **no** se duplica: vive en la
tabla nativa `notifications`.

### 3.3 DEC-003 — Una fila por (destinatario, canal), con contador de intentos

Alternativas: (a) fila por intento (`delivery_attempts`) — trazabilidad total, complejidad y
volumen innecesarios en MVP; (b) fila por (destinatario, canal) con `attempts`, `last_error`,
`next_retry_at` — **elegida**. El trace fino de jobs lo cubre `failed_jobs` de Laravel.

### 3.4 DEC-004 — PKs bigint, FKs `foreignId`, `jsonb`, `timestamps()`

Según §2.4. Desviación consciente de la regla ideal `BaseModel`/ULID de AGENTS.md: todos los
objetivos de join (`users`, `employees`) son bigint y la mayoría del repo usa `id()`. ULID no
aporta nada aquí y `foreignUlid` es ajeno a estos módulos.

## 4. Diagrama entidad-relación

```mermaid
erDiagram
    notification_logs ||--o{ notification_log_recipients : "1:N"
    notification_log_recipients ||--o{ notification_log_deliveries : "1:N"
    users ||--o{ notification_log_recipients : "1:N recibe"
    users ||--o{ notification_channel_accounts : "1:N vincula"
    notification_configs ||..o{ notification_logs : "gobierna tipo (lógico)"

    notification_logs {
        bigint id PK
        varchar type
        varchar source_module
        varchar event_type
        varchar event_key
        varchar event_id
        jsonb context
        varchar severity
        timestamptz occurred_at
        varchar status
    }
    notification_log_recipients {
        bigint id PK
        bigint notification_log_id FK
        bigint user_id FK
        varchar status
        timestamptz processed_at
    }
    notification_log_deliveries {
        bigint id PK
        bigint notification_log_recipient_id FK
        varchar channel
        varchar status
        int attempts
        timestamptz next_retry_at
    }
    notification_channel_accounts {
        bigint id PK
        bigint user_id FK
        varchar channel
        varchar external_user_id
        varchar external_email
    }
```

Cardinalidades: un log tiene N destinatarios; un destinatario pertenece a un log; un
destinatario tiene N entregas (una por canal en MVP); una entrega pertenece a un destinatario;
un usuario tiene N cuentas (una activa por canal); una cuenta pertenece a un usuario.
`notification_configs` no tiene FK física hacia el registry: lo gobierna por `event_type`/`type`
a nivel aplicación (evita acoplar configuración a historia).

## 5. Diccionario de datos

Tipos PostgreSQL con su constructor Laravel entre paréntesis. `timestamps()` = `created_at` /
`updated_at` sin TZ (mayoría del repo).

### 5.1 `notification_logs` — notificación lógica

| Campo | Tipo | Nullable | Default | Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | bigint (`$table->id()`) | no | — | PK | Identificador |
| `type` | varchar(120) (`string`) | no | — | — | Valor de `NotificationType` (p. ej. `leave_request.created`) |
| `source_module` | varchar(80) | no | — | — | Módulo origen (`wfm`, `operations`, …) |
| `event_type` | varchar(120) | no | — | — | Clase/evento origen (p. ej. `LeaveRequestCreated`) |
| `event_key` | varchar(160) | no | — | UK §6 | Clave estable del hecho (siempre NOT NULL) |
| `event_id` | varchar(160) | sí | `null` | — | ID origen en bruto cuando existe (auditoría) |
| `context` | jsonb | no | `{}` | — | Snapshot del evento para construir mensajes |
| `severity` | varchar(20) | no | `'info'` | CHECK `info/warning/critical` | Severidad operativa |
| `occurred_at` | timestamptz (`timestampTz`) | sí | `null` | — | Cuándo ocurrió el hecho (difiere de `created_at`) |
| `status` | varchar(20) | no | `'pending'` | CHECK `pending/processed/cancelled` | Estado §7 |
| `created_at` / `updated_at` | timestamps | no | — | — | Registro |

UK: `(event_type, event_key, type)`. Índices: `(type)`, `(event_type, created_at)`.

### 5.2 `notification_log_recipients` — destinatarios

| Campo | Tipo | Nullable | Default | Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | bigint (`id()`) | no | — | PK | Identificador |
| `notification_log_id` | bigint (`foreignId`) | no | — | FK → `notification_logs.id` **cascade** | Notificación |
| `user_id` | bigint (`foreignId`) | no | — | FK → `users.id` **restrict** | Usuario OPSIS (actor = `users.id` §2.3) |
| `status` | varchar(20) | no | `'pending'` | CHECK `pending/processed/cancelled` | Estado §7 (no es lectura; la lectura vive en `notifications`) |
| `processed_at` | timestamptz (`timestampTz`) | sí | `null` | — | Fin de procesamiento (todas las entregas terminales) |
| `created_at` / `updated_at` | timestamps | no | — | — | Registro |

UK: `(notification_log_id, user_id)`. Índice: `(user_id, created_at DESC)` (historial por usuario).

### 5.3 `notification_log_deliveries` — entregas por canal

| Campo | Tipo | Nullable | Default | Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | bigint (`id()`) | no | — | PK | Identificador |
| `notification_log_recipient_id` | bigint (`foreignId`) | no | — | FK → `notification_log_recipients.id` **cascade** | Destinatario |
| `channel` | varchar(30) | no | — | — | Canal (`webex` en MVP) |
| `status` | varchar(20) | no | `'pending'` | CHECK §7 | Estado §7 |
| `attempts` | integer | no | `0` | CHECK `>= 0` | Intentos ejecutados |
| `next_retry_at` | timestamptz (`timestampTz`) | sí | `null` | — | Próximo reintento programado |
| `sent_at` | timestamptz | sí | `null` | — | Aceptación por el canal |
| `delivered_at` | timestamptz | sí | `null` | — | Confirmación (si el canal la ofrece) |
| `failed_at` | timestamptz | sí | `null` | — | Fallo permanente (intentos agotados) |
| `external_message_id` | varchar(160) | sí | `null` | — | ID devuelto por el canal |
| `last_error` | text | sí | `null` | — | Último error (sin secretos ni PII innecesaria) |
| `response` | jsonb | sí | `null` | — | Respuesta relevante del canal, acotada |
| `created_at` / `updated_at` | timestamps | no | — | — | Registro |

UK: `(notification_log_recipient_id, channel)`. Índices: `(status, next_retry_at)`
para el sondeo de pendientes; `(status, updated_at)` para vistas de fallidas.

### 5.4 `notification_channel_accounts` — vinculación OPSIS ↔ canal

| Campo | Tipo | Nullable | Default | Restricción | Descripción |
|---|---|---|---|---|---|
| `id` | bigint (`id()`) | no | — | PK | Identificador |
| `user_id` | bigint (`foreignId`) | no | — | FK → `users.id` **restrict** (NTF-006 §4.4; diverge de la propuesta inicial en cascada: la fila es historial de vinculación y no debe desaparecer con el usuario) | Usuario OPSIS |
| `channel` | varchar(30) | no | — | — | Canal (`webex`) |
| `external_user_id` | varchar(160) | no | — | UK parcial §8 | Person ID verificado (direccionamiento principal) |
| `external_email` | varchar(190) | sí | `null` | — | Email externo (búsqueda, nunca sustituto del ID verificado) |
| `is_verified` | boolean | no | `false` | — | Asociación validada |
| `is_active` | boolean | no | `true` | — | Vigente (`false` = desvinculada, se conserva) |
| `linked_at` | timestamptz | sí | `null` | — | Vinculación |
| `verified_at` | timestamptz | sí | `null` | — | Auditoría de verificación |
| `unlinked_at` | timestamptz | sí | `null` | — | Desvinculación (sin borrado físico) |
| `created_at` / `updated_at` | timestamps | no | — | — | Registro |

UK parciales (PostgreSQL): `(user_id, channel) WHERE is_active` — una cuenta activa por
usuario+canal, con historial de anteriores; `(channel, external_user_id) WHERE is_active` —
una identidad externa no sirve a dos usuarios a la vez. Índice: `(channel, external_email)`.

## 6. Estrategia de idempotencia

Clave acordada: `(event_type, event_id, recipient_id, type)`. Problema: `event_id` puede ser
nulo o inestable según el evento, y `UNIQUE` con `NULL` en PostgreSQL permite duplicados.
Solución: columna **`event_key` NOT NULL** con regla de generación —responsabilidad de
`CreateNotificationAction` (NTF-012), no de esta fase—:

1. Si el evento expone ID estable (los 8 pilotos lo tienen: `leave_request.id`,
   `shift_swap.id`, `weekly_schedule.id`, `attendance_incident.id`, `alert_events.id`,
   `workflow_requests.id`), `event_key = (string) id` y `event_id` lo conserva en bruto.
2. Si no hay ID, `event_key = 'sha256:' . hash(canonical_json(contexto ordenado))`.
3. Restricciones: `UNIQUE(event_type, event_key, type)` en logs (cubre evento+tipo) y
   `UNIQUE(notification_log_id, user_id)` en destinatarios (cubre recipient) y
   `UNIQUE(notification_log_recipient_id, channel)` en entregas (cubre reintento del mismo canal).
4. Concurrencia: doble procesamiento simultáneo → una transacción gana, la otra viola la UK y el
   dispatcher la trata como no-op (registra `skipped-duplicate`, sin reintento).
5. Reintentos de entrega **no** crean filas: incrementan `attempts` sobre la misma entrega
   (DEC-003), por lo que son idempotentes por construcción.

## 7. Estados y ciclo de vida

### 7.1 `notification_logs.status`

`pending` (registrada, fan-out incompleto) → `processed` (todos sus destinatarios terminales) ;
`pending` → `cancelled` (tipo deshabilitado a mitad de vuelo o evento superseded). Sin estado
"enviada": el envío vive en entregas.

### 7.2 `notification_log_recipients.status`

`pending` → `processed` (todas sus entregas terminales: `delivered|failed|skipped|cancelled`) ;
`pending` → `cancelled`. Sin estado de lectura: `read_at`/`is_read` pertenecen a la tabla
nativa `notifications`.

### 7.3 `notification_log_deliveries.status`

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> sending : dispatch job
    pending --> cancelled : tipo/canal deshabilitado
    pending --> skipped : sin cuenta vinculada
    sending --> delivered : ack del canal
    sending --> failed : intentos agotados
    sending --> pending : reintento (attempts++, next_retry_at)
    sending --> skipped : cuenta desvinculada a mitad de vuelo
    failed --> [*]
    delivered --> [*]
    skipped --> [*]
    cancelled --> [*]
```

- `delivered` = aceptación del canal (`sent_at`; `delivered_at` solo si el canal confirma;
  Webex confirma recepción, no lectura — **nunca confundir con lectura del usuario**).
- `failed` = terminal con `failed_at`; `skipped` = no-op determinista (sin reintento, con motivo
  en `last_error`, p. ej. `unlinked-account`); `cancelled` = intervención administrativa.

## 8. Integridad y restricciones

- FKs: `recipients.notification_log_id → logs` **cascade** (purga de subárbol);
  `deliveries.notification_log_recipient_id → recipients` **cascade** (ídem);
  `recipients.user_id → users` **restrict** (trazabilidad: bloquea hard-delete con historia;
  los soft-deletes no disparan FKs); `channel_accounts.user_id → users` **restrict** (NTF-006
  §4.4; corrección sobre la propuesta inicial en cascada: sin borrado físico de cuentas,
  la fila es historial de vinculación).
- CHECKs: `severity`, los tres `status`, `attempts >= 0` (vía `$table->check()` o
  `DB::statement`, a decidir en NTF-006).
- UKs: §5 + parciales de §5.4. Sin `ON DELETE CASCADE` hacia `users` desde recipients
  (conservar historia); sin borrado físico de `channel_accounts` (unlink lógico).
- Eliminación de usuario (soft): sin efecto (filas huérfanas imposibles por `restrict` en
  hard-delete). Desvinculación Webex: `is_active=false + unlinked_at`; entregas `pending` de
  ese usuario+canal pasan a `skipped`. Fallo permanente: `failed + failed_at`, conserva
  `last_error`/`response` para auditoría.

## 9. Índices y consultas

| Tabla | Índice | Optimiza | Justificación |
|---|---|---|---|
| logs | UK `(event_type, event_key, type)` | verificación idempotencia | escritura concurrente §6 |
| logs | `(type)` | tipos habilitados / conteos admin | filtros del centro |
| logs | `(event_type, created_at)` | trazabilidad por evento | diagnóstico |
| recipients | UK `(notification_log_id, user_id)` | dedup destinatario | §6 |
| recipients | `(user_id, created_at DESC)` | historial personal | consulta principal usuario |
| deliveries | UK `(recipient_id, channel)` | dedup canal | §6 |
| deliveries | `(status, next_retry_at)` | sondeo pendientes worker | polling sin full-scan |
| deliveries | `(status, updated_at)` | vistas fallidas/recientes | admin + reintentos |
| accounts | UK parcial ×2 §5.4 | vinculación/reversión | regla negocio n.º 3 |
| accounts | `(channel, external_email)` | resolución por email | linking entrante |

Sin GIN sobre `jsonb` en MVP (nada consulta dentro del JSON por índice; evolución documentada).

## 10. JSON y metadata

- `logs.context` (`jsonb`, NOT NULL, default `{}`): snapshot inmutable del evento (IDs, nombres
  operativos, fechas, enlaces). Fuente para construir mensajes por canal. **Nunca secretos.**
- `deliveries.response` (`jsonb?`): respuesta acotada del canal (IDs, códigos). **Sin cuerpos
  completos ni PII.**
- `deliveries.last_error` (`text?`): mensaje de error sanitizado (sin tokens).
- Todo lo consultable/filtrable es columna (`status`, `channel`, `user_id`, claves). El JSON
  nunca sustituye relaciones.

## 11. Multiusuario y seguridad

- Tenencia por `recipients.user_id`; el historial personal filtra por usuario autenticado
  (policies en NTF posterior, no aquí).
- `external_user_id`/`external_email` son PII operativa: no en logs de aplicación, no en
  `last_error`, no en vistas salvo administración autorizada.
- Sin sistema de tenants (inexistente en OPSIS).

## 12. Retención y volumen (propuesta inicial)

- `notification_log_deliveries` terminales (`delivered|failed|skipped`): 180 días.
- `notification_logs` + recipients: 365 días (auditoría).
- `notification_channel_accounts`: se conservan (activas e históricas) mientras exista el usuario.
- Limpieza vía comando programado **post-MVP** (no en NTF-006); la purga usa los cascades §8.

## 13. Consideraciones PostgreSQL

- `jsonb` (no `json`), parciales `WHERE is_active`, `timestamptz` para fechas de dominio,
  `timestamps()` para auditoría de filas (mayoría del repo), CHECKs de dominio, UK compuestas.
- Nombres de constraints/índices explícitos y cortos (límite identificador 63 chars).

## 14. Riesgos y decisiones pendientes antes de NTF-006

1. **Nombre de tablas** (DEC-001): diverge del plan Fase 2 (`notifications`, …). Actualizar
   `docs/DomainEventsNotify.md` al implementar.
2. **Bug `NotificationType::ShiftSwapRevoked` sin etiqueta** (§2.2): NTF-006 no debe depender
   de `getAllConfigs()` sin parche previo o bypass (seed solo de tipos piloto).
3. **`event_key` de `AlertTriggered`**: usar `alert_events.id` (disponible en `trigger()`).
4. **CHECKs**: `$table->check()` vs `DB::statement` según versión del grammar (verificar en NTF-006).
5. Retención §12 sujeta a confirmación de negocio (valores propuestos, no normativos).

## 15. Especificación para NTF-006

Orden: `notification_logs` → `notification_log_recipients` → `notification_log_deliveries` →
`notification_channel_accounts` (una migración por tabla,Reuse `loadMigrationsFrom` del
provider). Modelos planos (`extends Model`, `$fillable`, casts `array/boolean/datetime`,
relaciones `HasMany/BelongsTo` + `scopeActive` donde aplique), **sin** observers ni eventos en
NTF-006. Tests: UKs (duplicado concurrente simulado), FKs (`restrict` vs `cascade`), CHECKs,
parciales (doble vínculo activo rechazado, histórico permitido), índices vía `explain` en
consultas §9.
