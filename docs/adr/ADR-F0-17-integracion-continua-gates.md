# ADR-F0-17: Integración continua, matriz PHP y gates de calidad

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Calidad / CI / Dependencias
- **Relacionado con:** H-F0S01-01, ADR-F0-01, ADR-F0-16, `docs/roadmap/F3-S03-integracion-continua.md`
- **Tarea:** Sprint 3.3 — Integración continua

## Contexto

- `composer.json` declaraba PHP `^8.3`, pero el lock resuelto con PHP 8.5 contiene `spatie/laravel-backup 10.5` (requiere `^8.4`), `spatie/image`/`spatie/db-dumper` (`^8.4`) y Symfony 8.1 (`>=8.4.1`). La matriz CI `8.3/8.4/8.5` era inconsistente: el job 8.3 no podía instalar dependencias.
- `composer.lock` y `package-lock.json` estaban en `.gitignore` y no se versionaban (H-F0S01-01); CI resolvía versiones distintas a las locales.
- `lint.yml` ejecutaba `composer lint` (auto-fix) en lugar de validar formato; no había análisis estático ni gate de migraciones.
- La suite completa tiene **56 fallos históricos** y **2 skips** documentados desde F3-S01. Ejecutarla sin criterio dejaba CI en rojo permanente o empujaba a ocultar fallos.
- `tests/Arch` ya estaba registrado (Sprint 3.2), pero CI no tenía un job explícito de arquitectura ni condiciones mínimas de PR.

## Decisión

1. **Matriz PHP oficial:** `composer.json` exige `php: ^8.4`; la matriz CI ejecuta **PHP 8.4 y 8.5**. `phpstan.neon` fija `phpVersion: 80400` para que el análisis sea estable en toda la matriz. Verificado con `composer prohibits php 8.4.1` y `8.5.14` (sin paquetes incompatibles) y `composer install --dry-run` sobre el lock.
2. **Lockfiles versionados:** se eliminan `composer.lock` y `package-lock.json` de `.gitignore` y se versionan. CI usa `composer install` con lock y `npm ci` (no `npm install`/`npm i`). `composer.lock` incluye el analizador (`larastan/larastan 3.16`, `phpstan/phpstan 2.4`).
3. **Calidad estática y formato (workflow `linter / quality`, PHP 8.4):**
   - `composer validate --strict --no-check-publish`.
   - `composer lint:check` (Pint en modo verificación; se normalizó el formato existente de 17 archivos para que el gate sea verde).
   - `composer analyse` (Larastan/PHPStan nivel 1 sobre `app`). Se genera `phpstan-baseline.neon` con **128 errores históricos**; el baseline solo puede disminuir y cualquier error nuevo rompe CI. Se corrigió el import faltante `App\Shared\Events\AlertTriggered` en `BaseAlertEvaluator` (hallazgo que impedía ejecutar PHPStan; restaura el despacho previsto del evento).
4. **Pruebas (workflow `tests`):**
   - Job `architecture` (PHP 8.4): `composer test:arch` ejecuta `tests/Arch` (R1–R8 + capas con ratchet de F3-S02).
   - Job `ci` matriz **8.4/8.5** con PostgreSQL 16: instala lockfiles, compila assets, valida migraciones con `php artisan migrate:fresh --force` + `migrate:status` y ejecuta la suite completa con JUnit.
   - **Baseline de fallos históricos:** `tests/Support/test-failures-baseline.json` fija los 56 fallos y 2 skips de F3-S01 y un mínimo de testcases; `tests/Support/verify-test-baseline.php` + `TestFailureBaseline` fallan si aparece un fallo/skip nuevo o si la suite ejecuta menos pruebas de las esperadas (crash/ejecución parcial). No se desactiva ni oculta ninguna prueba: todas se ejecutan y las deudas históricas quedan explícitas y solo pueden disminuir.
   - Se publica el reporte JUnit como artefacto de CI.
5. **Condiciones mínimas de PR:** documentadas en `.github/pull_request_template.md` y exigidas como checks requeridos:
   - `linter / quality`
   - `tests / architecture`
   - `tests / ci (8.4)` y `tests / ci (8.5)`
   - PR sincronizado con `develop`, sin `TODO` nuevos ni secretos; excepciones de baseline/dependencias requieren ADR y actualización justificada.
   La protección de rama en GitHub debe configurarse para exigir estos checks antes del merge (configuración de repositorio, no versionable en el código).

## Consecuencias

- CI queda determinista y reproducible en PHP 8.4 y 8.5 con PostgreSQL 16; el job 8.3 se retira porque las dependencias bloqueadas ya no lo soportan.
- Cualquier regresión funcional, de formato, de análisis estático o arquitectónica rompe CI; las correcciones reducen baselines sin necesidad de ampliarlos.
- Deuda explícita que permanece: 56 fallos históricos de tests, 128 errores PHPStan en baseline y 105 avisos de `composer audit` en 23 paquetes (actualización de dependencias de seguridad fuera del alcance de este sprint; requiere análisis y aprobación propios).
- En un PR que resuelva fallos o errores del baseline, se actualizará el baseline hacia abajo en el mismo PR.
