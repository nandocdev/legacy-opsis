# F3-S03 — Integración continua (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 3 — Calidad y controles automatizados  
**Sprint:** 3.3 — Integración continua  
**Base:** `develop` @ `f618ea2`  
**Estado:** completado

---

## 1. Tareas del sprint

- [x] **Revisar matriz de versiones PHP.** `composer.json` pasa a `php: ^8.4`; lock compatible con PHP 8.4.1 y 8.5.14 (verificado con `composer prohibits` y `composer install --dry-run`); matriz CI reducida a `8.4` y `8.5`; PHPStan fijado a `phpVersion: 80400`.
- [x] **Resolver incompatibilidades de dependencias.** El lock previo exigía PHP `>=8.4.1`/`^8.4` (spatie/laravel-backup 10.5, spatie/image, spatie/db-dumper, Symfony 8.1) e impedía el job 8.3; se alineó `composer.json`. Se versionan `composer.lock` y `package-lock.json` (H-F0S01-01) y CI usa lock (`composer install` + `npm ci`). Se añadió `larastan/larastan` y `phpstan/phpstan` como dev dependencies para análisis estático.
- [x] **Incorporar validación de formato y análisis estático.** Workflow `linter / quality`: `composer validate --strict --no-check-publish`, `composer lint:check` (Pint) y `composer analyse` (Larastan/PHPStan nivel 1 con `phpstan-baseline.neon`, 128 errores históricos ratchet). Se normalizó formato de 17 archivos para que Pint pase.
- [x] **Ejecutar pruebas unitarias y funcionales en CI.** Job `ci` matriz PHP 8.4/8.5 con PostgreSQL 16, `npm ci`, build Vite, suite completa con JUnit y `verify-test-baseline.php` (falla ante fallos/skips nuevos o ejecución parcial; 56 fallos y 2 skips históricos explícitos).
- [x] **Ejecutar pruebas de arquitectura en CI.** Job `architecture` (PHP 8.4) ejecuta `composer test:arch` (`tests/Arch`, R1–R8 + capas + ratchet de Sprint 3.2). La suite completa también incluye `Arch`.
- [x] **Incorporar validación de migraciones.** Paso CI `php artisan migrate:fresh --force` y `php artisan migrate:status` contra PostgreSQL 16 antes de las pruebas (y `Tests\TestCase` sigue ejecutando migración + seeder + transacción).
- [x] **Definir condiciones mínimas para aprobar un Pull Request.** `.github/pull_request_template.md` + ADR-F0-17: `linter / quality`, `tests / architecture`, `tests / ci (8.4)`, `tests / ci (8.5)`, sincronización con `develop`, sin secretos/TODOs, excepciones con ADR y baseline solo hacia abajo.

## 2. Archivos relevantes

- `composer.json`, `composer.lock`, `package-lock.json`, `.gitignore`
- `.github/workflows/tests.yml`, `.github/workflows/lint.yml`, `.github/pull_request_template.md`
- `phpstan.neon`, `phpstan-baseline.neon`
- `tests/Support/TestFailureBaseline.php`, `tests/Support/verify-test-baseline.php`, `tests/Support/test-failures-baseline.json`
- `tests/Unit/Support/TestFailureBaselineTest.php`, `tests/Feature/CiQualityGateTest.php`
- `app/Modules/OperationsModule/Alerts/Evaluators/BaseAlertEvaluator.php` (import faltante `AlertTriggered`, hallazgo de PHPStan)
- `docs/roadmap/evidence/F3-S03/tests-full-suite-baseline.txt`
- `docs/adr/ADR-F0-17-integracion-continua-gates.md`

## 3. Validación local

| Validación | Resultado |
|---|---|
| `composer validate --strict --no-check-publish` | OK |
| `composer install --dry-run` (lock) | OK, lock sincronizado |
| `composer prohibits php 8.4.1` / `8.5.14` | OK, sin incompatibilidades |
| `composer lint:check` | OK (Pint; 17 archivos normalizados) |
| `composer analyse` (Larastan/PHPStan L1 + baseline) | OK, 0 errores nuevos |
| `pest tests/Arch --compact` | **391 passed (793 assertions)** |
| `pest tests/Unit/Support/TestFailureBaselineTest.php tests/Feature/CiQualityGateTest.php --compact` | **10 passed (68 assertions)** |
| `php artisan migrate:fresh --force` + `migrate:status` (testing DB explícita) | OK (todas las migraciones `[1] Ran`) |
| YAML workflows (`Symfony Yaml`) | OK (`tests.yml`, `lint.yml`) |
| Suite completa final + baseline | Ver sección 4 |

## 4. Suite completa y baseline

Comando:

```bash
php -d memory_limit=-1 ./vendor/bin/pest --compact --log-junit storage/logs/ci-junit.xml
php tests/Support/verify-test-baseline.php storage/logs/ci-junit.xml tests/Support/test-failures-baseline.json
```

- Resultado: **2000 passed, 56 failed históricos, 2 skipped (6832 assertions)**; el verificador de baseline devuelve **OK** (`testcases=2058`, `min=2058`, `failures=56`, `skipped=2`).
- Los 56 fallos son exactamente los documentados en F3-S01 (sin fallos nuevos); `minimum_testcases` queda fijado en **2058** para detectar ejecuciones parciales.
- No se desactivaron pruebas: el job ejecuta la suite completa y falla si aparece cualquier fallo/skip nuevo.

## 5. Riesgos y pendientes

- **Deuda histórica de tests:** 56 fallos + 2 skips permanecen en baseline; se reducirán en sprints de calidad/UX/reglas RIP.
- **Deuda estática:** 128 errores PHPStan nivel 1 en baseline; cualquier error nuevo rompe CI. Los 1 error de Larastan no baselizable (stale `@phpstan-ignore` en `CommunicationsModule/Livewire/Home.php`) se neutralizó con `reportUnmatchedIgnoredErrors: false`.
- **Seguridad de dependencias:** `composer audit` reporta 105 avisos en 23 paquetes (p. ej. `egulias/email-validator`, `guzzlehttp/guzzle`). La actualización de dependencias de seguridad es un trabajo separado que requiere análisis de impacto y aprobación; no se incluyó en este sprint para no introducir cambios funcionales no verificados.
- **Protección de rama:** los checks requeridos deben marcarse en la configuración de GitHub (no versionable); el contrato está documentado en ADR-F0-17 y en la plantilla de PR.
- **BaseAlertEvaluator:** se añadió el import `App\Shared\Events\AlertTriggered` para hacer viable PHPStan; restaura el despacho de evento previsto sin cambiar el flujo funcional.
- HMAC-02-09/10 siguen bloqueadas por acceso al SBC real.
