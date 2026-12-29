# ADR-F0-16: Entorno de pruebas PostgreSQL y CI

- **Estado:** Aceptado (alcance PostgreSQL/phpunit/CI/colas; lockfiles y gates completos en F3.2/F3.3 — ver ADR-F0-17)
- **Fecha:** 2026-12-29
- **Área:** Calidad / CI / Testing
- **Relacionado con:** H-F0S01-01, H-F0S01-03, H-F0S02-03, H-F0S02-04, `docs/roadmap/F3-S01-entorno-pruebas.md`
- **Tarea:** Sprint 3.1 — Entorno de pruebas

## Contexto

- `phpunit.xml` declaraba `DB_CONNECTION=pgsql` y `DB_DATABASE=opsis_legacy_testing`, pero el workflow de CI no levantaba PostgreSQL, `cp .env.example .env` dejaba SQLite y no se pasaban credenciales.
- La suite con `memory_limit=128M` abortaba por memoria; la línea base F0-S02 registró 371 fallos / 2 skipped / 1204 pass con `memory_limit=-1`.
- 11 archivos de test usaban `RefreshDatabase` mientras `Tests\TestCase` ya ejecuta `migrate:fresh --seeder=RolesAndPermissionsSeeder` y transacción por test. El trait ejecutaba `migrate:fresh` sin seeder y borraba roles/permisos para el resto de la suite, produciendo cientos de `RoleDoesNotExist`/`PermissionDoesNotExist`.
- `tests/Arch` no está registrado en `phpunit.xml` (corresponde a Sprint 3.2 por roadmap).

## Decisión

1. **PostgreSQL como motor único de pruebas:** base `opsis_legacy_testing` en PostgreSQL local y servicio `postgres:16` en GitHub Actions.
2. **`phpunit.xml` explícito:** `APP_ENV=testing`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=opsis_legacy_testing`, `DB_SSLMODE=prefer`, cola `sync`, `QUEUE_AFTER_COMMIT=true`, cache/session/mail/broadcast en memoria/array.
3. **CI (`tests.yml`):** servicio PostgreSQL con healthcheck, variables `DB_*`/cola/cache/session, extensiones PHP (`pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `bcmath`, `gd`), cobertura desactivada y ejecución con `php -d memory_limit=-1 ./vendor/bin/pest --compact`.
4. **`.env.example` y Composer:** `.env.example` pasa a PostgreSQL (`DB_CONNECTION=pgsql`, host/puerto/base/usuario) y el script `composer test` usa `memory_limit=-1`.
5. **Ciclo de vida de tests unificado:** se eliminó `RefreshDatabase` de los 11 archivos que lo usaban; todos usan `Tests\TestCase` (migración única + `RolesAndPermissionsSeeder` + transacción), evitando que se borren roles/permisos.
6. **Colas en pruebas:** `QUEUE_CONNECTION=sync` y `QUEUE_AFTER_COMMIT=true`; las pruebas de entorno verifican motor PostgreSQL real, base de testing y persistencia de roles/permisos.
7. **Lockfiles (`composer.lock`/`package-lock.json`):** no se cambia su política en este sprint; queda resuelto en F3.3 (ADR-F0-17: lockfiles versionados, `composer install`/`npm ci`, matriz PHP 8.4/8.5).

## Consecuencias

- La suite completa con `memory_limit=-1` sobre PostgreSQL pasó de 371 fallos a **56 fallos / 2 skipped / 1599 pass (5971 assertions)**.
- Los 56 fallos actuales se clasifican en `docs/roadmap/evidence/F3-S01/tests-full-suite-resumen.txt`: 54 corresponden a archivos ya fallidos en baseline F0-S02 y 2 a archivos heredados de cambios previos no tocados por F3-S01 (`NotifyLeaveRequestCreatedListenerTest`, `RecentIncidentsWidgetTest`); **0 fallos introducidos por F3-S01**.
- Los fallos restantes quedan como backlog explícito (vistas/UX, reglas RIP/fixtures, aislamiento de datos y `tests/Arch` en F3.2); no se desactiva ninguna prueba.
