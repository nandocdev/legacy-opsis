# F0-S03 — Consolidación de hallazgos (evidencia)

**Fecha:** 2026-12-28  
**Fase:** 0 — Preparación y línea base  
**Sprint:** 0.3 — Consolidación de hallazgos  
**Base:** `develop` @ `5b65bb4`  
**Estado:** completado (diagnóstico estático/documental; sin cambios de código ni datos)

---

## Metodología y límites

- Se auditaron archivos de `app/Modules`, `app/Shared`, `app/Providers`, `config/`, `database/`, `routes/`, `tests/` y documentación de `docs/`.
- Los conteos arquitectónicos son **mediciones estáticas reproducibles** (grep/scripts sobre el árbol en `5b65bb4`); no sustituyen la matriz completa de la Fase 4.
- **R1–R8:** el informe original del diagnóstico no existe como archivo en el repositorio. Se formaliza aquí una definición operativa de 8 reglas a partir de `docs/tmp/Modules.md §3` y de las tareas de la Fase 4 del roadmap. Debe ratificarse en un ADR en F4.1.
- Los hallazgos de pruebas/diagnóstico de F0-S02 se mantienen como línea base y no se recontaron salvo donde aportan evidencia a un hallazgo.

## 1. Hallazgos de seguridad

| ID | Hallazgo | Severidad | Evidencia | Sprint objetivo |
|---|---|---|---|---|
| S-01 | **XSS almacenado en Wiki pública (DocumentationModule):** `docs/{slug}` renderiza `{!! $article->content !!}` sin sanitizar y `ManageWikiArticles` guarda `content` crudo sin Action/sanitizador. | **Crítica** | `DocumentationModule/Resources/Views/livewire/public/wiki-article-detail.blade.php:41`; `Livewire/Admin/ManageWikiArticles.php:79`; ruta pública `docs/{slug}` | F1-S01 |
| S-02 | **XSS almacenado en noticias (sanitización frágil en render):** se guarda contenido crudo y `Home::safeMarkdown()` sanea con regex + `strip_tags` en el render; no hay prueba de vectores ni sanitización en escritura. Un fallo de regex/allowlist expone XSS. | Alta | `CommunicationsModule/Livewire/Home.php:273-288`; `Resources/Views/livewire/home.blade.php:176` | F1-S01 |
| S-03 | **Sanitización HTML de Knowledge parcial:** `HtmlSanitizer` es blacklist (no allowlist de etiquetas/atributos), no re-sanea contenido heredado y el editor/preview renderiza `{!! $form->content !!}` sin sanitizar. Además convive con `safeMarkdown()` de noticias (dos sanitizadores distintos). | Alta | `app/Shared/Support/HtmlSanitizer.php`; `KnowledgeModule/Resources/Views/livewire/upsert-knowledge-article.blade.php:29`; `knowledge-article-detail.blade.php:40`; `CreateArticleAction.php:25`; `UpdateArticleAction.php:25` | F1-S01 |
| S-04 | **Endpoint público de registro de llamadas sin control:** `GET contact-center/calls/create/public` solo tiene middleware `web` (sin auth ni throttle); `CreateCallRecordPublic` acepta `username` por URL para atribuir el registro a cualquier empleado (`Employee::where(username...)`), sin validar cola/canal/teléfono; la acción se invoca desde Livewire. | **Crítica** | `ConnectModule/Routes/web.php` (ruta pública); `Livewire/CreateCallRecordPublic.php:32-89` | F1-S01 |
| S-05 | **Webhooks Cisco/CUIC públicos con autorización fail-open:** `CreateCallRequest` y `CloseCallRequest` autorizan con `empty($ciscoIps) || in_array(ip, $ciscoIps)`; si la lista está vacía se permite todo. No hay firma HMAC/validación criptográfica ni throttle en `calls/start` y `calls/{id}/close`; `verify_ssl` por defecto `false` en config Cisco/CUIC/Finesse. | Alta | `ConnectModule/Http/Requests/CreateCallRequest.php:12-16`; `CloseCallRequest.php:11-15`; `config/contact-center.php:14-18,55-81`; `Route::middleware(['web'])` sin throttle | F1-S03 — **cerrado** (F1-S03 + F1-H) |
| S-06 | **`admin.system` expuesto al rol operativo `wfm`:** `Gate::define('admin.system', fn(User $user) => $user->hasAnyRole(['admin','wfm']))` y el seeder sincroniza **todos** los permisos a `wfm` (`admin`, `wfm` = acceso total). | Alta | `CoreModule/Providers/ModuleServiceProvider.php:104-106`; `database/seeders/RolesAndPermissionsSeeder.php:355-356` | F1-S02 |
| S-07 | **`Gate::before` global para `admin`:** cualquier usuario con rol `admin` recibe `true` para toda ability, saltando `UserPolicy` (jerarquía), `admin.system` y cualquier policy de módulo. | Alta | `app/Providers/AppServiceProvider.php:40-42` | F1-S02 |
| S-08 | **Cambio obligatorio de contraseña evadible vía Livewire:** `EnsurePasswordChange` deja pasar peticiones con `X-Livewire` o `livewire/update`; un usuario con `force_password_change=true` puede seguir operando componentes Livewire sin cambiar clave. El alias `force.password` no se aplica en ninguna ruta (sí el middleware global en `web`). | Alta | `app/Http/Middleware/EnsurePasswordChange.php:20-30`; `bootstrap/app.php:26,32` | F1-S02 |
| S-09 | **Middleware 2FA registrado pero no aplicado:** `EnsureTwoFactor` está registrado como alias `ensure.2fa` en `bootstrap/app.php`, pero no aparece en rutas, grupos ni providers. 2FA no es obligatorio pese a existir el middleware. | Alta | `app/Shared/Http/Middleware/EnsureTwoFactor.php`; `bootstrap/app.php:33`; búsqueda global de `ensure.2fa` sin consumidores | F1-S02 |
| S-10 | **`ManageSchedules` sin autorización:** `create()`, `edit()`, `save()` y `delete(Schedule $schedule)` no llaman a `authorize`/policy; `delete()` borra directamente el modelo (sin Action ni policy); la ruta `/schedules/shifts` solo exige `auth`. Existen `SchedulePolicy`/`WeeklySchedulePolicy` sin uso en este componente. | Alta | `WfmModule/Livewire/ManageSchedules.php:21-47`; `WfmModule/Routes/web.php:65`; `WfmModule/Policies/SchedulePolicy.php` | F1-S02 |
| S-11 | **Escalada de privilegios en edición de usuarios:** `EditUser::save()` no reautoriza (`mount` sí); `UpdateUserAction` hace `syncRoles($requestedRoles)` con el array del formulario sin validar que el actor pueda asignar roles superiores; `UserPolicy` usa `min('hierarchy_level')` para jerarquía (ambiguo con múltiples roles) y `render` entrega `Role::all()`. | Alta | `CoreModule/Livewire/Users/EditUser.php:19-35`; `Actions/UpdateUserAction.php:36-58`; `Policies/UserPolicy.php:55-66` | F1-S02 |
| S-12 | **Auditoría de autorización Livewire incompleta:** solo se verificó un caso confirmado (`ManageSchedules`) y edición de usuarios; el resto de componentes/rutas requiere revisión sistemática (F1.2). No se declara la app como insegura por ello, se registra el alcance pendiente. | Media | Plan F1-S02 | F1-S02 |
| S-13 | **`Model::preventLazyLoading()` incondicional:** activado para todos los entornos; debe depender de entorno (`! app()->isProduction()` o equivalente) para evitar excepciones en producción y habilitar el control en tests/desarrollo. | Media | `app/Providers/AppServiceProvider.php:65` | F1-S03 — **cerrado** |
| S-14 | **Política de password por defecto débil:** `Password::defaults(fn() => Password::min(5))` global frente a `Password::min(8)` en `PasswordValidationRules`; cualquier flujo que use defaults (Fortify) puede aceptar claves de 5 caracteres. | Media | `app/Providers/AppServiceProvider.php:67`; `CoreModule/Concerns/PasswordValidationRules.php:28,45` | F1-S03 — **cerrado** |
| S-15 | **Configuración y secretos:** no se encontraron secretos hardcodeados en archivos versionados revisados; `.env` está ignorado. Sí hay IPs Cisco (3) y IDs de reportes CUIC hardcodeados en `config/contact-center.php`, `verify_ssl=false` por defecto y `LoginTestCommand` con correo nominal interno. | Media | `config/contact-center.php`; `CoreModule/Console/Commands/LoginTestCommand.php:25`; `.gitignore:8` | F1-S03 — **cerrado** (checklist pre-despliegue en F1-H) |
| S-16 | **Logs/excepciones:** revisión inicial no encontró tokens/passwords en `Log::*` (solo warnings "Token no configurado"); mantener `APP_DEBUG=false` en producción y revisar sanitización de excepciones/stack traces. | Baja | `ConnectModule/Services/WebexService.php:54,113`; `.env` local (`APP_DEBUG=true`) | F1-S03 — **cerrado** |

**Controles positivos verificados (no hallazgo):** webhook Webex (`/webhooks/webex`) es fail-closed con secreto/HMAC, límite de payload y `throttle:60,1` (`NotificationModule/Http/Controllers/WebexWebhookController.php`, `Routes/webhooks.php`); `.env` y lockfiles están fuera de Git salvo decisión pendiente; no hay credenciales en texto plano en archivos versionados revisados.

## 2. Hallazgos de integridad y consistencia de datos

| ID | Hallazgo | Severidad | Evidencia | Sprint objetivo |
|---|---|---|---|---|
| D-01 | **FK `alert_events.employee_id` apunta a `users(id)`:** el dominio y `AlertEvent::employee()` esperan `employees(id)`; el listener resuelve a mano probando `user_id` y luego `id`. Riesgo de referencias inválidas/atribución incorrecta entre ambos mundos. | Alta | `psql \d alert_events`: FK `REFERENCES users(id)`; `OperationsModule/Alerts/Models/AlertEvent.php:55`; `NotificationModule/Listeners/Operations/NotifyOperationalAlertListener.php:116-131` | F2-S01 — **cerrado** (migración + ADR-F0-08) |
| D-02 | **Inconsistencia de unicidad en `attendance_incidents`:** BD tiene `UNIQUE (employee_id, incident_date)` (solo 1 incidencia por empleado/día), pero `ReconcileEmployeeAttendanceAction` consulta por `(employee_id, incident_type_id, incident_date)` y puede insertar LATE/ABSENT distintas; el `create` puede violar el unique y no se captura. | Alta | `database/migrations/2026_05_13_140000_create_attendance_incidents_table.php:34`; `OperationsModule/Actions/ReconcileEmployeeAttendanceAction.php:94-128` | F2-S02 — **cerrado** (ADR-F0-09) |
| D-03 | **`ReconcileEmployeeAttendanceAction` sin transacción ni lock:** crea incidencia, notifica y dispara evento (`AttendanceIncidentRegistered`) fuera de `DB::transaction`; concurrencia puede duplicar o dejar estado parcial (incidente sin notificación o viceversa). | Alta | `OperationsModule/Actions/ReconcileEmployeeAttendanceAction.php` (sin `DB::transaction`/`lockForUpdate`; `notify` L151 y `dispatch` L154) | F2-S03 — **cerrado** |
| D-04 | **Carrera en creación de `ForecastGroup`:** `firstOrCreate(['group_type','reference_id'])` en dos Actions sin índice único sobre esa combinación (solo índices no únicos por separado); ejecuciones concurrentes pueden crear grupos duplicados. | Alta | `AnalyticsModule/Actions/GenerateForecastAction.php:34`; `ImportForecastAction.php:27`; `\d forecast_groups` sin unique en (`group_type`,`reference_id`) | F2-S02 — **cerrado** (ADR-F0-10) |
| D-05 | **Carrera en `forecast_versions.version_number`:** `max('version_number') + 1` dentro de `DB::transaction`, sin `lockForUpdate` sobre el grupo/última versión; dos procesos concurrentes calculan el mismo valor y chocan con `UNIQUE (forecast_group_id, version_number)`. | Alta | `AnalyticsModule/Actions/GenerateForecastAction.php:49-57`; `ImportForecastAction.php:42-48`; `\d forecast_versions` unique compuesto | F2-S02 — **cerrado** (ADR-F0-10) |
| D-06 | **`ProcessShiftSwapAction` requiere endurecer idempotencia:** sí usa `DB::transaction` y `lockForUpdate` (bueno), pero valida snapshot solo el primer día, ignora el parámetro `$approverUserId`, no marca la solicitud como procesada y el listener `ApplyShiftSwapToSchedule` es síncrono (posible reproceso si se redispara el evento). | Media | `WfmModule/Actions/ProcessShiftSwapAction.php:22-115`; `WfmModule/Listeners/ApplyShiftSwapToSchedule.php:18-31` | F2-S03 — **cerrado** |
| D-07 | **Actions con múltiples escrituras/efectos sin transacción:** 9 candidatos detectados además de reconciliación: `ImportEmployeesAction` (5 escrituras/efectos), `ReorderQueueCriteriaAction`, `ImportUccxInboundAction`, `SyncTeamsWithCiscoAction`, `SaveScheduleExceptionAction`, `EnsureRealtimeSyncChainsAction`, `DispatchPendingDeliveriesAction`, `ResetUserPassword`. En total 262/398 Actions referencian `DB::transaction` (65.8%); 136 no lo usan (no todas lo requieren; hay que auditar multi-escritura). | Alta | Escaneo estático de `app/Modules/*/Actions`; `PersonnelModule/Actions/ImportEmployeesAction.php` (batch + updates sin transacción) | F2-S03 — **cerrado** (auditadas y transaccionalizadas) |
| D-08 | **`firstOrCreate` sin respaldo de índice único:** 18 usos; confirmado `ForecastGroup` (sin unique) y `CallRecord` (firstOrCreate por `cisco_call_id`, pero el unique de BD es `(cisco_call_id, sequence_number)`, no `cisco_call_id` solo). Otros casos con unique (Tag, Quality Forms/Criteria) revisar igualmente. | Media | `ConnectModule/Actions/CreateCallRecordAction.php:20-25`; migración `2026_04_07_000003_create_call_records_table.php:53`; conteo 18 `firstOrCreate` | F2-S02 — **cerrado** (CallRecord F1-H, ForecastGroup/RedFlagCriteria F2-S02, ADR-F0-12) |
| D-09 | **Configuración `after_commit=false` en colas:** las conexiones `database`, `beanstalkd`, `sqs`, `redis` tienen `after_commit => false`, mientras 7 listeners de Notification/Quality declaran `public bool $afterCommit = true` y varias Actions usan `DB::afterCommit`. Riesgo de encolado antes de commit si no se unifica por entorno/colas. | Media | `config/queue.php:46,55,66,75`; 7 listeners con `afterCommit=true` | F2-S03 — **cerrado** (`QUEUE_AFTER_COMMIT=true` + 17 listeners) |
| D-10 | **Idempotencia de importaciones/sincronizaciones:** `agent_state_transitions` tiene unique `(agent_login_id, transition_time, agent_state)` y sync usa `firstOrCreate`/`updateOrCreate` (correcto con unique); `call_records` usa validación `unique:call_records,cisco_call_id` en app pero la BD no tiene unique simple; `CuicSyncCommand` usa checkpoint `updateOrCreate`; faltan pruebas de doble ejecución en importaciones masivas. | Media | `\d agent_state_transitions`; `CreateCallRequest.php:24`; `CuicSyncCommand.php:151` | F2-S03 — **cerrado** (CallRecord F1-H + pruebas doble ejecución) |
| D-11 | **Auditoría de FKs/UNIQUE/EXCLUDE entre módulos pendiente de completitud:** base local tiene 221 tablas y 202 migraciones; se validaron las invariantes citadas, pero la matriz completa de propiedad de tabla/FK/constraint queda para F2.1 (no se asume que no existan más desviaciones). | Media | Base local `opsis_legacy` (`db:show --counts`) | F2-S01 — **cerrado** (matriz en `docs/architecture/data-ownership-matrix.md` + `schema-audit.json`) |

## 3. Desviaciones arquitectónicas R1–R8 (definición operativa)

> **Nota:** los R1–R8 originales no están documentados en el repo; esta es la definición operativa adoptada para medir el baseline. Cualquier cambio de definición altera los ratchets de F3.2/F4.

| Regla | Definición operativa | Medición baseline | Evidencia / desviación | Severidad |
|---|---|---|---:|---|
| **R1** | Acceso directo a **Models** de otros módulos (`use App\Modules\{Otro}\Models\*`). | **656** sentencias `use` en 454 archivos; **64** pares módulo→módulo; 88 símbolos únicos importados en total (todos los tipos). | Pares con más sentencias `use`: Quality→Core 84, Operations→Personnel 59, Quality→Audit 59, Wfm→Personnel 49, Quality→Connect 47. | Alta |
| **R2** | Acceso directo a **Actions, Services, Events, DTOs y Contracts** de otros módulos sin interfaz/contrato explícito. | **17** imports a Actions, **5** a Services, **11** a Events, **2** Notifications, **2** Reports; además 16 Concerns, 13 Exceptions, 5 Enums. Total no-Model: **71** `use`. | `QualityModule`/`WfmModule` concentran Actions/Events; Contracts de `Shared` no siempre usados. | Media |
| **R3** | **Relaciones Eloquent** que apuntan a Models de otro módulo (`belongsTo/hasMany/...`). | **137** relaciones en **87** archivos de modelo, **35** pares. | Top: Quality→Core 32, Quality→Connect 11, Communications→Core 10, Wfm→Personnel 8, Quality→Personnel 8. | Alta |
| **R4** | **JOINs/consultas directas** entre tablas de módulos distintos (SQL/Eloquent query builder). | **62** llamadas `->join(` (34 en ReportingModule) y **155** usos de `DB::table(` en módulos. | ReportingModule usa joins directos contra `attendance_incidents`, `employees`, etc. (ver `EloquentReportDataRepository.php`); Ownership de tablas se formaliza en F4.1. | Media |
| **R5** | Resolución de dependencias entre módulos vía contenedor (`app()/resolve()`) sin contrato explícito. | **251** llamadas `app(...::class)`/`resolve(...)`. | Mezcla Contracts de `Shared` (aceptable) y clases concretas/acciones de otros módulos; requiere clasificación por origen en F4.1. | Media |
| **R6** | **Dependencias circulares** entre módulos (A→B y B→A). | **9** pares circulares. | Analytics↔Personnel, Analytics↔Operations, Core↔Organization, Core↔Personnel, Operations↔Personnel, Operations↔Wfm, Communications↔Documentation, Directory↔Knowledge, Connect↔Operations. | Alta |
| **R7** | Acceso a `Internal/` de otro módulo (regla `docs/tmp/Modules.md §3`). | **0** imports; 18 directorios `Internal/` existen solo con `.gitkeep`; `tests/Arch` pasa 307 assertions (pero excluido de la suite estándar, H-F0S02-04). | Conforme por ahora; el test debe ejecutarse en CI antes de declarar la regla protegida. | --- |
| **R8** | **Pureza del Shared Kernel:** `Shared` no debe contener eventos/dominio de un módulo concreto ni convertirse en dependencia implícita. | `app/Shared` tiene **100** archivos PHP (26 Contracts, 23 DTOs, 18 Support, 15 Events, 3 Services, etc.); **77** imports de `App\Shared\Events\*` desde módulos. Los 15 eventos son de dominio Wfm/Operations/Connect (p. ej. `ShiftSwap*`, `LeaveRequest*`, `WeeklySchedulePublished`, `AttendanceIncidentRegistered`, `AlertTriggered`, `SyncFailed`). | Requiere clasificación y traslado al módulo propietario/contrato público en F4.4. | Media |

**Comparación con el roadmap:** el roadmap estimaba ~404 imports cross-module en 48 pares; la medición actual sobre `5b65bb4` da **727 sentencias `use`** en **64 pares** (454 archivos; 88 símbolos únicos). La diferencia se explica por el método de conteo (incluye `use` repetidos en cada archivo y todos los tipos) y por el estado actual del árbol; el ratchet debe fijar la definición exacta (R1/R2) antes de Fase 4.

## 4. Duplicidades y componentes sin uso (detección estática)

| ID | Hallazgo | Severidad | Evidencia | Acción |
|---|---|---|---|---|
| U-01 | **47 Actions sin referencia textual** en `app/`, `resources/`, `routes/`, `config/`, `database/` (excluyendo su propio archivo). Pueden ser API pública no consumida o código huérfano; no se eliminan sin revisión. | Media | Escaneo en `docs/roadmap/evidence/F0-S03/metricas-iniciales.json` (lista completa); ejemplos: `AnalyticsModule/Actions/ImportForecastAction.php`, `CalculateForecastAccuracyAction.php`, `QualityModule/Actions/StoreEvaluationAction.php`, `PersonnelModule/Actions/ImportEmployeesAction.php`, `WorkflowsModule/Actions/SubmitWorkflowAction.php`, `ConnectModule/Actions/SyncAgentRealtimeStateAction.php`. | F6-S01 / F4.3 |
| U-02 | **Widgets Livewire con basename duplicado:** `TimelineWidget`, `HeaderWidget`, `StateDistributionWidget` existen en `OperationsModule/Livewire/ControlTower` y `WfmModule/Livewire/MyDay`; responsabilidades distintas pero misma nomenclatura y renderizado similar (riesgo de duplicación/confusión de ownership). | Baja | Listado de duplicados | F6-S02 |
| U-03 | **Modelos con basename duplicado:** `Tag` en `KnowledgeModule` y `CommunicationsModule` (tablas distintas `knowledge_tags` vs `tags`); no es duplicado funcional necesariamente, pero colisiona nombres/contratos futuros. | Baja | `KnowledgeModule/Models/Tag.php`; `CommunicationsModule/Models/Tag.php` | F4.2 |
| U-04 | **Documentación duplicada:** `docs/modules/connect.md` = `connect-module.md`, `personnel.md` = `personnel-module.md`, `wfm.md` = `wfm-module.md` (idénticos por hash); `core.md` y `core-module.md` (563 líneas, contenido divergente). | Baja | `md5sum docs/modules/*.md`; diff de `core*` | F0-S03 / F6 |
| U-05 | **Dos sanitizadores distintos:** `Home::safeMarkdown()` (regex + `strip_tags`) y `App\Shared\Support\HtmlSanitizer` (DOM blacklist). | Media | S-02/S-03 | F1-S01 |
| U-06 | **Livewire sin referencia textual:** 0 de 223 componentes. | Conforme | Escaneo de nombres de clase en `app/` + `resources/` | Cerrar con revisión de rutas/registro en F3.2 |

## 5. Clasificación consolidada por severidad e impacto

| Severidad | Seguridad | Integridad | Arquitectura | Duplicidad | Total |
|---|---:|---:|---:|---:|---:|
| **Crítica** | 2 (S-01, S-04) | 0 | 0 | 0 | **2** |
| **Alta** | 9 | 6 | 3 (R1, R3, R6) | 0 | **18** |
| **Media** | 4 | 5 | 4 (R2, R4, R5, R8) | 2 (U-01, U-05) | **15** |
| **Baja** | 1 | 0 | 0 | 3 (U-02, U-03, U-04) | **4** |

Nota: el conteo por severidad es orientativo; los IDs y sprint objetivo de cada item son la fuente de verdad del backlog (`docs/roadmap/F0-S03-decisiones-pendientes.md` y roadmap).

## 6. Métricas iniciales (baseline para ratchet)

Snapshot en `develop @ 5b65bb4` (2026-12-28). Ver JSON completo en `docs/roadmap/evidence/F0-S03/metricas-iniciales.json`.

| Métrica | Baseline | Objetivo / regla |
|---|---:|---|
| Módulos reales / documentados | 20 / 18 | Igualar documentación (20) y mantener registro |
| Rutas totales / públicas sin auth | 310 / 33 | Reducir superficie pública; throttle + firma en writes |
| Modelos / Policies / Livewire / Forms | 182 / 67 / 223 / 57 | Sin crecimiento de huérfanos |
| Actions / DTOs / Observers | 398 / 157 / 25 | Acciones sin duplicados; cada UC con trazabilidad |
| Migraciones aplicadas / tablas | 202 / 221 | Sin huecos de integridad; constraints en BD |
| `use` cross-module (R1+R2) | **727** (454 archivos; 64 pares; 88 símbolos) | Decreciente por ratchet |
| `use` cross-module de Models (R1) | **656** | Decreciente |
| Relaciones cross-module (R3) | **137** (87 archivos; 35 pares) | Decreciente |
| Pares circulares (R6) | **9** | 0 |
| Accesos a `Internal` (R7) | **0** | 0 |
| Eventos de dominio en `Shared` (R8) | **15** (77 imports) | Reclasificar/mover |
| Actions con `DB::transaction` | **262/398 (65.8%)** | 100% de multi-escritura |
| `firstOrCreate` sin verificación de unique | 18 usos (≥2 confirmados sin índice) | Todos con índice único o lock |
| `after_commit=false` en colas | 4 conexiones | Unificar política |
| Suite `pest` (memory libre) | 1 204 pass / **371 fail** / 2 skipped | 0 fail (F3.1) |
| `tests/Arch` | 307 pass (fuera de suite) | Registrado en CI (F3.2) |
| Hallazgos de seguridad abiertos | 16 (2 críticos, 9 altos) | 0 críticos/altos al cerrar F1 |
| Hallazgos de integridad abiertos | 11 (6 altos) | 0 altos al cerrar F2 |

## 7. Evidencias y comandos ejecutados

```bash
# Seguridad (lecturas)
grep -RIn "admin.system" app config database tests
grep -RIn "preventLazyLoading\|Gate::before\|RequirePassword\|two-factor" app config routes bootstrap
grep -RIn "ensure.2fa\|force.password\|EnsureTwoFactor" app routes bootstrap config
sed -n '...' docs/...  # revisión de Home.php, HtmlSanitizer, WikiArticleDetail, CreateCallRecordPublic, Request/Controller, ManageSchedules, EditUser, UserPolicy, AppServiceProvider, config/contact-center.php

# Integridad
psql -h 127.0.0.1 -U dev-user -d opsis_legacy -c '\d alert_events'   # FK a users
psql ... -c '\d attendance_incidents'                                  # unique employee_id+incident_date
psql ... -c '\d forecast_versions'                                     # unique group_id+version_number
psql ... -c '\d forecast_groups'                                       # sin unique group_type+reference_id
psql ... -c '\d call_records' / '\d agent_state_transitions'
grep -RIn "firstOrCreate\|updateOrCreate" app/Modules --include='*.php'
grep -RIn "DB::transaction\|lockForUpdate\|afterCommit\|after_commit" app config

# Arquitectura / duplicados (scripts estáticos)
php /tmp/opencode/scan_cross.php        # 727 use, 64 pares, tipos
php /tmp/opencode/scan_relations.php    # 137 relaciones cross-module
php /tmp/opencode/scan_arch2.php        # 9 pares circulares
php /tmp/opencode/scan_dupes.php        # Tag + 3 widgets duplicados
php /tmp/opencode/scan_unused.php       # 0 Livewire sin referencia
php /tmp/opencode/scan_unused_actions.php # 47 Actions sin referencia
php /tmp/opencode/scan_multiwrite.php   # 9 Actions multi-escritura sin transacción
```

Resultados guardados en `docs/roadmap/evidence/F0-S03/metricas-iniciales.json` y `docs/roadmap/F0-S03-decisiones-pendientes.md`.
