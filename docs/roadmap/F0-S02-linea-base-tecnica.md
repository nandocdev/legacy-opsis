# F0-S02 — Línea base técnica (evidencia)

**Fecha:** 2026-12-28  
**Fase:** 0 — Preparación y línea base  
**Sprint:** 0.2 — Línea base técnica  
**Base:** `develop` @ `b3cf591`  
**Estado:** completado con hallazgos registrados (solo diagnóstico, sin cambios de código)

---

## Resumen ejecutivo

| Indicador | Valor |
|---|---|
| Módulos en `app/Modules` / habilitados en `config/modules.php` | 20 / 20 |
| Módulos listados en documentación (`docs/project-analysis.md`) | 18 (desactualizada) |
| Archivos PHP en `app/` (en `app/Modules`) | 2 044 (1 934) |
| Modelos / Policies / Livewire / Livewire Forms | 182 / 67 / 223 / 57 |
| Actions / DTOs / Observers | 398 / 157 / 25 |
| Clases de evento / Listeners / registros `Event::listen` | 91 (15 Shared + 76 módulos) / 36 / 49 |
| Rutas totales / con `Authenticate` / sin autenticación | 310 / 277 / 33 |
| Comandos Artisan totales / propios de módulos | 210 / 33 |
| Entradas en `schedule:list` | 20 |
| Migraciones aplicadas | 202 (93 en `database/migrations` + 109 en módulos), 0 pendientes |
| Tablas en base local `opsis_legacy` | 221 |
| Seeders / Factories | 36 / 15 |
| Configuraciones en `config/` | 25 archivos |
| Paquetes instalados (lock) | 187 (139 prod + 48 dev) |
| Casos de uso catalogados en docs | 36 (solo `InventoryModule`, `UC-INV-*`) |
| Suite `pest` (con `memory_limit=-1`) | 1 577 tests: 1 204 pass / 371 fail / 2 skipped (345 s) |
| `tests/Arch` ejecutado aparte | 307 pass (no incluido en `phpunit.xml`) |

## 1. Inventario de módulos

Fuente: `app/Modules`, `config/modules.php`, archivos `*.php` por módulo.

| Módulo | Models | Actions | Livewire | Policies | Obs | DTOs | Events | Listeners | Views | Rutas |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| AnalyticsModule | 16 | 11 | 0 | 0 | 0 | 3 | 0 | 1 | 0 | 0 |
| AuditModule | 1 | 1 | 1 | 1 | 0 | 1 | 0 | 5 | 1 | 2 |
| CommunicationsModule | 10 | 22 | 7 | 10 | 9 | 9 | 5 | 3 | 19 | 29 |
| ConnectModule | 12 | 35 | 9 | 5 | 0 | 9 | 0 | 1 | 12 | 16 |
| CoreModule | 7 | 10 | 2 | 3 | 1 | 4 | 0 | 2 | 28 | 8 |
| DirectoryModule | 3 | 2 | 2 | 1 | 0 | 1 | 0 | 0 | 3 | 3 |
| DocumentationModule | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 3 | 3 |
| FilesystemModule | 4 | 4 | 3 | 0 | 0 | 0 | 0 | 0 | 4 | 3 |
| GeoModule | 3 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 4 |
| HelpdeskModule | 3 | 4 | 3 | 1 | 0 | 0 | 0 | 0 | 3 | 3 |
| InventoryModule | 11 | 59 | 29 | 4 | 6 | 38 | 35 | 0 | 29 | 29 |
| KnowledgeModule | 5 | 2 | 4 | 3 | 0 | 1 | 0 | 0 | 4 | 5 |
| NotificationModule | 6 | 10 | 1 | 0 | 0 | 10 | 0 | 3 | 4 | 5 |
| OperationsModule | 6 | 12 | 26 | 3 | 0 | 6 | 0 | 2 | 54 | 27 |
| OrganizationModule | 5 | 18 | 14 | 5 | 3 | 9 | 14 | 0 | 14 | 14 |
| PersonnelModule | 24 | 34 | 14 | 3 | 3 | 12 | 11 | 0 | 19 | 19 |
| QualityModule | 36 | 24 | 31 | 14 | 1 | 25 | 8 | 9 | 35 | 32 |
| ReportingModule | 0 | 22 | 1 | 1 | 0 | 16 | 0 | 0 | 19 | 2 |
| WfmModule | 23 | 34 | 29 | 12 | 1 | 6 | 0 | 6 | 38 | 29 |
| WorkflowsModule | 3 | 4 | 1 | 1 | 0 | 1 | 3 | 0 | 1 | 1 |
| **Total módulos** | **182** | **398** | **223** | **67** | **25** | **157** | **76** | **36** | **291** | **234** |

Rutas de framework/aplicación fuera de módulos: 76 (`/`, auth Fortify, Livewire, Flux, Sanctum, Pulse, Horizon, broadcasting, storage, healthcheck, `_boost`). Total: 310.

**Hallazgo H-F0S02-01:** existen 20 módulos reales y habilitados, pero `docs/project-analysis.md`, `docs/architecture/organizational-integration-roadmap.md` y el roadmap hablan de 18. La lista documentada duplica `WfmModule` y omite `InventoryModule` y `NotificationModule`. Debe actualizarse la documentación en F0-S03.

## 2. Casos de uso y migraciones

### Casos de uso documentados
- Único catálogo real: `docs/InventoryModule.md` con **36 casos de uso** `UC-INV-001` a `UC-INV-073` (55 menciones en el documento).
  - Bienes: `UC-INV-001..006`.
  - Asignaciones/custodia: `UC-INV-010..013`.
  - Transferencias: `UC-INV-020..025`.
  - Incidencias/mantenimiento: `UC-INV-030..034`.
  - Jornadas de verificación: `UC-INV-040..044`.
  - Bajas: `UC-INV-050..053`.
  - Reportes/exportación: `UC-INV-060..061`.
  - Catálogos/config: `UC-INV-070..073`.
- Referencias `UC-*` en código: 10 coincidencias (`CoreModule` con `UC-INT-*` / `UC-ADM-*`, `InventoryModule` con `UC-INV-011/050`).
- **Hallazgo H-F0S02-06:** no existe catálogo global de casos de uso ni `docs/technical/ROADMAP.md`/`01_vision.md`…`08_ModuleModels.md` referidos por `AGENTS.md`. No hay trazabilidad UC → ruta/componente/Action/prueba fuera de `InventoryModule`.

### Migraciones
| Origen | Migraciones |
|---|---:|
| `database/migrations` | 93 |
| `app/Modules/AnalyticsModule/Database/Migrations` | 25 |
| `app/Modules/QualityModule/Database/Migrations` | 43 |
| `app/Modules/InventoryModule/Database/Migrations` | 11 |
| `app/Modules/ConnectModule/Database/Migrations` | 5 |
| `app/Modules/PersonnelModule/Database/Migrations` | 7 |
| `app/Modules/OperationsModule/Database/Migrations` | 3 |
| `app/Modules/OrganizationModule/Database/Migrations` | 5 |
| `app/Modules/NotificationModule/Database/Migrations` | 6 |
| `app/Modules/CoreModule/Database/Migrations` | 3 |
| `app/Modules/WorkflowsModule/Database/Migrations` | 1 |
| **Total** | **202** |

Estado local (`php artisan migrate:status` sobre `opsis_legacy`): **202 Ran / 0 Pending** (batches hasta 36). `db:show --counts`: 221 tablas, 286.62 MB. Seeders: 36; factories: 15.

## 3. Rutas, comandos, eventos y listeners

### Rutas (310)
- 277 rutas con middleware `Illuminate\Auth\Middleware\Authenticate`; 14 con `Authenticate:web`; 233 con `EnsureEmailIsVerified`.
- 33 rutas sin autenticación (incluye framework/estáticos). Rutas de aplicación relevantes sin auth:
  - `GET /` (closure).
  - `POST api/contact-center/calls/start`, `PUT api/contact-center/calls/{id}/close` (`CallRecordController`).
  - `GET|HEAD contact-center/calls/create/public` (`CreateCallRecordPublic`).
  - `GET|HEAD descargas` (`DownloadCenter`).
  - `GET|HEAD docs`, `docs/{slug}` (wiki público).
  - `POST webhooks/webex` (`WebexWebhookController`).
  - `GET|HEAD up`, `pulse`, `sanctum/csrf-cookie`, `broadcasting/auth`, assets Flux/Livewire, `_boost/browser-logs`, `storage/{path}`.
- Middleware de autorización/permisos detectado: `Authorize:*`, `PermissionMiddleware:*`, `ThrottleRequests:*`, `RequirePassword`, `RequirePasswordUnlessForced`, `ValidateSignature`.

### Comandos (210 totales; 33 propios de módulos)
Por módulo: Connect 10, Operations 6, Communications 4, Quality 4, Core 2, Wfm 2, Analytics 1, Audit 1, Notification 1, Organization 1, Personnel 1.

Comandos propios (clase): `AggregateAgentDailyMetricsCommand`, `AuditPruneCommand`, `AutoImportUccxCommand`, `BackfillIntervalMetricsCommand`, `BootstrapFormsCommand`, `CalculateDailyKpisCommand`, `CalculateDailyMetricsCommand`, `CalculateDailyReports`, `CiscoSyncCommand`, `CleanExpiredTemporalAssignments`, `CommunicationsAutoArchiveCommand`, `CommunicationsPublishScheduledCommand`, `CommunicationsSendExpiredPollRemindersCommand`, `CommunicationsSendNewsletterCommand`, `CuicBackfillCommand`, `CuicRealtimeSyncCommand`, `CuicSyncCommand`, `DispatchPendingDeliveriesCommand`, `EvaluateAlertsCommand`, `FinesseSyncCommand`, `FinesseSyncQueuesCommand`, `ImportCsvCriteriaCommand`, `ImportLegacyDatasetCommand`, `ImportUccxDataCommand`, `LoginTestCommand`, `NormalizeOrganizationalDataCommand`, `ReconcileAttendanceCommand`, `SeedAlertRules`, `SeedNotificationConfigs`, `SeedQualityData`, `TestCiscoConnection`, `TestCuicAgentDetailCommand`, `VerifyTeamMembershipCommand`.

Tareas programadas (`schedule:list`): 20 entradas (Communications x4, Connect/Cisco x1 + CUIC x1, Operations x2, Quality x2, Analytics x1, WFM x3, alerts, notifications, snapshots, `uccx:auto-import`, `reconcile-attendance`, `clean-temporal-assignments`).

### Eventos y listeners
- Clases de evento: 91 → 15 en `app/Shared/Events` (`LeaveRequestCreated`, `LeaveRequestDecision`, `ShiftSwap*`, `WeeklySchedulePublished`, `AttendanceIncidentRegistered`, `AdherenceAlertTriggered`, `AlertTriggered`, `ScheduleAssignmentUpdated`, `SyncFailed`) + 76 en `app/Modules/*/Events`.
- Listeners: 36 archivos; 49 registros `Event::listen` en providers (Analytics 3, Audit 5, Communications 3, Connect 1, Core 4, Notification 8, Operations 2, Quality 10, Wfm 13).
- **Hallazgo H-F0S02-02:** `php artisan event:list` falla con `class_implements(): Class App\Modules\AuditModule\Providers\AuditShiftSwapRevokedListener does not exist`. Causa: en `AuditModule/Providers/ModuleServiceProvider.php` falta `use App\Modules\AuditModule\Listeners\AuditShiftSwapRevokedListener;` (la clase existe en `Listeners/`), por lo que se resuelve como `AuditModule\Providers\AuditShiftSwapRevokedListener`. Se resuelve en Sprint 1.x/3.x, no en este sprint.

## 4. Dependencias Composer y configuración de servicios

- `composer.json` válido; 187 paquetes instalados desde lock (139 prod + 48 dev).
- Dependencias directas de producción: `barryvdh/laravel-dompdf ^3.1`, `laravel/fortify ^1.34`, `laravel/framework ^13.0`, `laravel/horizon ^5.45`, `laravel/pulse ^1.7`, `laravel/reverb ^1.10`, `laravel/sanctum ^4.3`, `laravel/tinker ^3.0`, `livewire/flux ^2.13`, `livewire/livewire ^4.1`, `predis/predis ^3.4`, `spatie/laravel-backup ^10.5`, `spatie/laravel-data ^4.22`, `spatie/laravel-medialibrary ^11.0`, `spatie/laravel-permission ^7.2`.
- Dev: `fakerphp/faker ^1.24`, `laravel/boost ^2.4`, `laravel/pail ^1.2.5`, `laravel/pint ^1.27`, `laravel/sail ^1.53`, `mockery/mockery ^1.6`, `nunomaduro/collision ^8.9`, `pestphp/pest ^4.4`, `pestphp/pest-plugin-laravel ^4.1`.
- `config/` (25 archivos): `app, auth, backup, broadcasting, cache, contact-center, core, database, dompdf, filesystems, fortify, horizon, livewire, logging, mail, modules, notifications, permission, pulse, quality, queue, reverb, sanctum, services, session`.
- Servicios externos configurados: `config/services.php` → `webex` (`bot_token`, `room_id`, `webhook_secret`), `uccx` (`url_base`, credenciales, timeouts, circuit breaker) y `postmark/resend/ses/slack`; `config/contact-center.php` → Cisco (`cisco`, `cisco_webhook_ips`, `finesse`, `cuic`, ventanas ETL/realtime, timeouts, reportes CUIC).
- Drivers locales activos: DB `pgsql` (host 127.0.0.1, db `opsis_legacy`), Cache `database`, Queue `database`, Session `database`, Broadcasting `log`, Mail `log`. Redis configurado (`REDIS_CLIENT=phpredis`) pero no es driver activo local.
- **Hallazgo H-F0S02-05:** la cola local (`failed_jobs`) tiene 2 trabajos fallidos del 2026-11-20 (`AuditShiftSwapApprovedListener`, `NotifyShiftSwapApproved`). No se alteraron datos.
- **Hallazgo H-F0S02-07 (heredado F0-S01):** `.env.example` usa `DB_CONNECTION=sqlite` frente a PostgreSQL en local/testing/CI esperado; lockfiles siguen ignorados.

## 5. Errores existentes antes de intervenir

### 5.1 Suite de pruebas (línea base)
Comando de referencia:

```bash
php -d memory_limit=-1 ./vendor/bin/pest --compact
```

Resultado: **371 failed, 2 skipped, 1204 passed (4356 assertions), duración 345.26s, exit=2**.

- **Hallazgo H-F0S02-03a:** con el `memory_limit` por defecto de PHP (128M), la suite aborta con `Fatal error: Allowed memory size ... exhausted` durante `PerformanceServiceTest`. Ejecutar con `-d memory_limit=-1` o configurar límite adecuado en CI/entorno.
- **Hallazgo H-F0S02-03b:** 371 fallos distribuidos en **81 archivos** de test. Agrupación por primera excepción del bloque `FAILED`:
  - `RoleDoesNotExist`: **258** (roles Spatie no existen en BD de testing; p.ej. `quality-evaluator`, `quality-admin`, `supervisor`, `agent`).
  - `PermissionDoesNotExist`: **76** (permisos Spatie no existen; `PoliciesConsistencyTest`, Personnel, Schedule, Reporting).
  - `AssertionFailure`: **31** (aserciones de vistas/HTML, Livewire, respuestas 500, etc.).
  - Otros/`Unknown`: **6** (incluye `QueryException` por `schedule_exceptions.start_at` NOT NULL, `UniqueConstraintViolationException` `directorates_name_unique`, `AttendanceRuleException`, etc.).
- Archivos con más fallos: `CalibrationEvaluationTest` (34), `PoliciesConsistencyTest` (27), `CalibrationClosureTest` (22), `CalibrationSessionTest` (14), `LeaveWithoutShiftTest` (9), `UpdateEmployeeNullifyTest` (9), `CoachingFlowTest` (8), `EvaluationPolicyScopeTest` (8), `QualityAccessHardeningTest` (8), `QualityUiDesignTest` (8), `SamplingStrategyExecutionTest` (8).
- Detalle completo: `docs/roadmap/evidence/F0-S02/tests-baseline-resumen.txt`.
- **Causa raíz dominante:** el entorno `testing` no dispone de roles/permisos sembrados (`RolesAndPermissionsSeeder` u equivalente) o los tests asumen un seeder que `RefreshDatabase` no ejecuta; además hay desalineaciones de esquema y aserciones. Queda para Sprint 3.1 (entorno de pruebas) sin ocultar los fallos.

### 5.2 `tests/Arch`
- Ejecutado aparte: `php -d memory_limit=-1 ./vendor/bin/pest tests/Arch --compact` → **307 passed (614 assertions)** en 8.37s.
- **Hallazgo H-F0S02-04:** `tests/Arch` no está registrado en `phpunit.xml` (testsuites solo `Unit` y `Feature`) ni en `Pest.php` (`extend(...)->in('Feature','Unit')`), por lo que la ejecución estándar (`php artisan test` / CI `./vendor/bin/pest`) no los incluye. Trabajo de Sprint 3.2.

### 5.3 Otros diagnósticos
- `composer dump-autoload` advierte PSR-4 en 2 clases fake de tests (heredado H-F0S01-02).
- `php artisan event:list` falla (ver H-F0S02-02).

## 6. Comandos de diagnóstico usados y evidencia

```bash
git status --short && git branch --show-current && git log --oneline -5
git fetch github --prune
ls app/Modules; cat config/modules.php
for m in app/Modules/*; do ... find Models/Actions/Livewire/Policies/Observers/Events/Listeners ...; done
find app/Modules -path '*/Database/Migrations/*.php' | wc -l
php artisan migrate:status
php artisan db:show --counts
php artisan route:list --json
php artisan list --raw
php artisan schedule:list
php artisan event:list --json   # falla: falta import (H-F0S02-02)
find app/Modules -path '*/Console/Commands/*.php'
grep -RIn "Event::listen" app/Modules/*/Providers/*.php app/Providers/*.php
php artisan queue:failed
composer validate --no-check-publish
composer install --dry-run --no-scripts
php -d memory_limit=-1 ./vendor/bin/pest --compact
php -d memory_limit=-1 ./vendor/bin/pest tests/Arch --compact
```

Resultados guardados en tabla de este documento y en:
- `docs/roadmap/evidence/F0-S02/tests-baseline-resumen.txt` (resumen de la suite, 371 fallos / 81 archivos).

## 7. Decisiones y pendientes para Sprint 0.3

| ID | Hallazgo | Acción propuesta | Sprint sugerido |
|---|---|---|---|
| H-F0S02-01 | 20 módulos reales vs 18 documentados; doc duplica Wfm y omite Inventory/Notification. | Actualizar inventario y documentación base. | F0-S03 |
| H-F0S02-02 | `event:list` roto por import faltante en `AuditModule` provider. | Corregir import y validar registro de eventos. | F1-S03 / F3-S01 |
| H-F0S02-03 | Suite: aborta con 128M; 371 fallos en 81 archivos, mayoría roles/permisos ausentes en testing. | Configurar entorno testing/seeders, fijar límite de memoria y repetir línea base. | F3-S01 |
| H-F0S02-04 | `tests/Arch` pasa 307 pero no se ejecuta en suite estándar. | Registrar testsuite Arch / descubrimiento Pest. | F3-S02 |
| H-F0S02-05 | 2 failed jobs locales (2026-11-20). | Investigar en sprint de colas/eventos, no borrar sin análisis. | F2-S03 / F3 |
| H-F0S02-06 | Sin catálogo global de casos de uso; `docs/technical/` no existe. | Reconstruir catálogo y matriz de trazabilidad. | F0-S03 / F6-S01 |
| H-F0S02-07 | `.env.example` sqlite vs pgsql; lockfiles ignorados. | Alinear entorno y versionar lockfiles. | F3-S01 / F0-S03 |
| H-F0S02-08 | 36 UC solo en `InventoryModule`; referencias UC en código limitadas. | Documentar el resto de módulos. | F6-S01 |
