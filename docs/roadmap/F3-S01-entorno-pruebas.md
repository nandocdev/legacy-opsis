# F3-S01 — Entorno de pruebas (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 3 — Calidad y controles automatizados  
**Sprint:** 3.1 — Entorno de pruebas  
**Base:** `develop` @ `2f5ca81`  
**Estado:** completado

---

## 1. Tareas del sprint

- [x] **Configurar PostgreSQL como motor de pruebas.** PostgreSQL 18 local; servicio `postgres:16` en CI; `pdo_pgsql`/`pgsql` en setup-php.
- [x] **Alinear `phpunit.xml` con la base de datos de pruebas.** `pgsql` + `opsis_legacy_testing`, host/puerto, `APP_DEBUG=false`, `DB_SSLMODE=prefer`, cola `sync`, cache/session/mail/broadcast array/null.
- [x] **Configurar servicios y variables requeridos por CI.** Workflow `tests.yml` con service PostgreSQL, healthcheck, env `DB_*`, matrices PHP 8.3/8.4/8.5, extensiones y ejecución con `memory_limit=-1`. `.env.example` actualizado a PostgreSQL.
- [x] **Revisar la configuración de colas durante las pruebas.** `QUEUE_CONNECTION=sync`, `QUEUE_AFTER_COMMIT=true`, `CACHE_STORE=array`, `SESSION_DRIVER=array`; prueba `TestEnvironmentTest` lo valida.
- [x] **Ejecutar la suite completa y registrar resultados.** Ver sección 3 y `docs/roadmap/evidence/F3-S01/tests-full-suite-resumen.txt`.
- [x] **Separar errores preexistentes de errores introducidos.** Clasificación detallada en resumen de evidencia; 0 fallos introducidos por F3-S01.
- [x] **Crear pruebas de regresión para hallazgos críticos.** Mapa de trazabilidad en sección 4 + `TestEnvironmentTest`.

## 2. Cambios implementados

- `phpunit.xml`: entorno testing explícito con PostgreSQL de pruebas y configuración de colas/cache/session.
- `.github/workflows/tests.yml`: servicio `postgres:16`, env de testing, extensiones PHP, `coverage: none`, `php -d memory_limit=-1 ./vendor/bin/pest --compact`.
- `.env.example`: `DB_CONNECTION=pgsql`, host/puerto/base/usuario de PostgreSQL.
- `composer.json`: script `test` con `-d memory_limit=-1`.
- `tests/Feature/TestEnvironmentTest.php` (nuevo): verifica PostgreSQL real, base de pruebas, cola sync, cache/session array, roles/permisos sembrados y alineación phpunit/env.example/CI.
- Eliminado `RefreshDatabase` de 11 archivos de test (`Cssrh*`, `MyDashboardTest`, `CssrhComplianceTest`, `CssrhAttendanceRulesTest`): el trait ejecutaba `migrate:fresh` sin `RolesAndPermissionsSeeder` y borraba roles/permisos para el resto de la suite. Todos usan `Tests\TestCase` (migración + seed + transacción).

## 3. Resultado de la suite completa

Comando:

```bash
php -d memory_limit=-1 ./vendor/bin/pest --compact --log-junit /tmp/f3s01-junit.xml
```

| Métrica | Baseline F0-S02 (`b3cf591`) | Actual F3-S01 |
|---|---:|---:|
| Passed | 1 204 | **1 599** |
| Failed | 371 | **56** |
| Skipped | 2 | 2 |
| Assertions | 4 356 | **5 971** |
| Duración | 345.26 s | 409.11 s |
| Exit code | 2 | 2 |

- **Reducción:** -315 fallos, +395 pruebas passing.
- **Causa raíz corregida:** 11 tests con `RefreshDatabase` borraban roles/permisos sembrados; los cientos de `RoleDoesNotExist`/`PermissionDoesNotExist` desaparecieron.
- **Clasificación de los 56 fallos actuales:**
  - **54 fallos en 29 archivos presentes en la línea base F0-S02** → preexistentes.
  - **2 fallos en archivos no listados en baseline** (`NotifyLeaveRequestCreatedListenerTest` por regla RIP 480 min vs fixture 960 min; `RecentIncidentsWidgetTest` por autorización 403 en widget) → heredados de cambios previos, archivos no modificados en F3-S01; **0 fallos introducidos por este sprint**.
- Detalle completo por archivo: `docs/roadmap/evidence/F3-S01/tests-full-suite-resumen.txt`.
- `tests/Arch` continúa fuera de `phpunit.xml` (trabajo de Sprint 3.2; no se modificó).

## 4. Pruebas de regresión de hallazgos críticos

| Hallazgo | Pruebas de regresión |
|---|---|
| S-01/S-02/S-03 XSS | `Unit/Shared/Support/HtmlSanitizerTest`, `Feature/Security/ContentSanitizationTest` |
| S-04 endpoint público llamadas | `Feature/Security/PublicCallRecordSecurityTest` |
| S-05 webhooks Cisco/CUIC | `Feature/Security/CiscoWebhookSecurityTest`, `CiscoWebhookFlowTest`, `CiscoWebhookInteroperabilityTest` |
| S-06/S-07 RBAC/admin | `Feature/Security/RbacHardeningTest` |
| S-08/S-09 password/2FA middleware | `Feature/Auth/SecurityMiddlewareTest`, `Feature/Security/ConfigurationHardeningTest` |
| S-10/S-11 autorización/usuarios | `Feature/Security/LivewireWriteAuthorizationTest`, `Feature/Core/UsersCrudTest` |
| S-13/S-14 lazy loading/password | `Feature/Security/ConfigurationHardeningTest` |
| S-15/S-16 secretos/TLS/logs | `Feature/Security/ConfigurationHardeningTest` |
| D-01 FK alert_events | `Feature/Modules/OperationsModule/AlertEventEmployeeForeignKeyTest` |
| D-02/D-03 attendance | `Feature/Modules/Operations/AttendanceIncidentUniquenessTest`, `AttendanceReconciliationTest` |
| D-04/D-05 forecast | `Feature/Modules/AnalyticsModule/ForecastConcurrencyTest` |
| D-06 swap idempotencia | `Feature/Modules/WfmModule/FullShiftSwapFlowTest` |
| D-07/D-08/D-09 transacciones/afterCommit | `Feature/Modules/CoreModule/TransactionQueueHardeningTest`, `Feature/Security/CallRecordIdempotencyTest` |
| D-10 idempotencia imports/sync | `Feature/Security/CallRecordIdempotencyTest`, `Feature/Modules/ConnectModule/SyncCsqRealtimeStatsActionTest`, `PersonnelModule/PersonnelOrganizationalIntegrationTest` |
| Entorno de pruebas | `Feature/TestEnvironmentTest` |

## 5. Evidencia

- `docs/roadmap/evidence/F3-S01/tests-full-suite-resumen.txt`
- `docs/roadmap/F3-S01-entorno-pruebas.md`
- `docs/adr/ADR-F0-16-entorno-pruebas-ci.md`

## 6. Riesgos / pendientes

- Quedan 56 fallos históricos documentados (vistas/UX, reglas RIP/fixtures, aislamiento de datos); no se ocultaron ni desactivaron pruebas.
- `tests/Arch` se registra en Sprint 3.2.
- Lockfiles (`composer.lock`/`package-lock.json`) siguen ignorados (decisión H-F0S01-01/F3.3) sin cambio en este sprint.
- HMAC-02-09/10 siguen bloqueadas por acceso al SBC real.
