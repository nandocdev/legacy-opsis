# F0-S01 — Control del repositorio (evidencia)

**Fecha:** 2026-12-28  
**Fase:** 0 — Preparación y línea base  
**Sprint:** 0.1 — Control del repositorio  
**Responsable:** nandocdev  
**Estado:** completado con hallazgos pendientes registrados

---

## 1. Estado inicial del repositorio

| Elemento | Valor verificado |
|---|---|
| ¿Repositorio Git? | Sí (resuelve la discrepancia de `estado.md`: el entorno actual **sí** es un repo Git). |
| Rama activa | `develop` |
| Commit base | `09838eb919883631ad50f809fae80494b67a58bc` |
| Fecha commit base | 2026-12-17 15:57:41 -0500 |
| Archivos modificados | Ninguno. |
| Archivos no versionados | `docs/RoadmapEstabilizaciónAuditoría.md` (versionado durante este sprint en `39501d2`). |
| Remotos | `github` → `https://github.com/nandocdev/legacy-opsis.git`; `gitlab` → `git@10.19.15.240:ferncastillo/legacy-opsis.git` |
| Remotos accesibles | `github` OK. `gitlab` no accesible: fallo de autenticación SSH (`Permission denied (publickey,password)`). |
| Sincronización | `develop` local == `github/develop` == `gitlab/develop` == `09838eb` (esta última referencia tracking local, no verificable en remoto). |
| Integridad del repo | `git fsck --no-progress` sin errores. |
| Tags previos | Ninguno. |

> Nota: durante la ejecución apareció en `develop` el commit `39501d2 feat(docs): agregar roadmap de estabilización, auditoría y evolución de OPSIS` con el documento rector. La rama de trabajo se creó a partir de ese punto.

## 2. Punto de restauración y respaldo

- **Tag anotado:** `baseline/f0-s01` → `09838eb` (estado previo a cualquier cambio del sprint).
- **Respaldo completo fuera del repo:** `/tmp/opencode/opsis-backup-F0-S01-20261228/legacy-opsis-all.bundle` (`git bundle --all`, 21 MB).
- **Copias de manifiestos ignorados:** mismo directorio, `composer.lock` y `package-lock.json`.
- **Verificación del bundle:** `git bundle verify` *(ver evidencias)*.

Procedimiento de restauración:

```bash
# Restaurar historia local
git checkout develop
git reset --hard baseline/f0-s01

# O clonar desde el bundle a un directorio limpio
git clone /tmp/opencode/opsis-backup-F0-S01-20261228/legacy-opsis-all.bundle opsis-restore
```

## 3. `.gitignore` y archivos críticos excluidos

Confirmado en `.gitignore`:

- Correctamente ignorados: `/vendor`, `/node_modules`, `.env`, `.env.*` (con excepción de `.env.example`), `/storage/*` (con excepción de `storage/.gitignore`), `/public/build`, `/bootstrap/cache/*.php`, `.phpunit.cache`, `.pest`, logs, IDE, `/scratch/`, `/database/data/*.sql`.
- Correctamente versionados: `.env.example`, `.gitignore`, `composer.json`, `phpunit.xml`.
- **Hallazgo H-F0S01-01:** `composer.lock` y `package-lock.json` están ignorados y presentes solo en el entorno local. Riesgo de builds no reproducibles y divergencia de versiones entre entornos/CI (`composer install` y `npm` en CI resuelven sin lock versionado). `composer install --dry-run` con el lock local reporta sincronía con `composer.json`.

## 4. Composer, lock y autoload PSR-4

- `composer validate --no-check-publish` → `./composer.json is valid`.
- `composer.lock` local: 139 paquetes, 48 dev. Incluye `spatie/laravel-backup` (requerido en `composer.json`).
- Autoload PSR-4:
  - `App\` → `app/`
  - `Database\Factories\` → `database/factories/`
  - `Database\Seeders\` → `database/seeders/`
  - `Tests\` → `tests/`
  - `files`: `app/Helpers/toast.php` (existe y está versionado).
- **Hallazgo H-F0S01-02:** `composer dump-autoload` emite advertencias PSR-4 en pruebas, por clases auxiliares definidas dentro de archivos de test:
  - `A09FakeWebexChannel` en `tests/Feature/Modules/NotificationModule/NotificationDispatcherResilienceTest.php`.
  - `A093FakeChannel` en `tests/Feature/Modules/NotificationModule/NotificationAdvanceParentsConsistencyTest.php`.

## 5. Versiones registradas (línea base)

| Componente | Versión verificada | Notas |
|---|---|---|
| PHP | 8.5.14 | `composer.json` exige `^8.3`; CI prueba 8.3, 8.4 y 8.5. |
| Composer | 2.11.4 | — |
| Laravel Framework | 13.43.0 | AGENTS.md menciona Laravel 12 (desalineado). |
| Livewire | 4.4.8 | AGENTS.md menciona Livewire 3 (desalineado). |
| Livewire Flux | 2.22.0 | — |
| Pest | 4.7.8 | — |
| PHPUnit | 12.5.33 | — |
| Pint | 1.32.3 | — |
| PostgreSQL (servidor) | 18.7 | `opsis_legacy`, 221 tablas, 286.62 MB. AGENTS.md menciona PG 16 (desalineado). |
| Node / npm | v26.15.1 / 12.2.3 | — |
| Entorno local | `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=pgsql` | — |

**Hallazgo H-F0S01-03:** `.env.example` define `DB_CONNECTION=sqlite` y `APP_NAME=Laravel`, mientras el entorno local usa PostgreSQL 18 (`opsis_legacy`) y `APP_NAME=LOCAL-WFM-Horarios`. El workflow CI copia `.env.example` sin configurar PostgreSQL.

## 6. Estrategia de ramas y commits

- **Ramas permanentes:** `main` (estable) y `develop` (integración).
- **Ramas de trabajo:** `feat/<fase-sprint>-<descripcion>`, `fix/<fase-sprint>-<descripcion>`, `refactor/<fase-sprint>-<descripcion>` (ej. `feat/f0-s01-control-repositorio`).
- **Base:** siempre desde `develop` sincronizado.
- **Integración:** `--no-ff` hacia `develop`, con sincronización previa y pruebas pasando.
- **Commits:** Conventional Commits (`feat`, `fix`, `refactor`, `docs`, `test`, `chore`), alcance de módulo/sprint, descripción en español, unidades atómicas y reversibles.
- **Prohibido:** commits directos a `develop`/`main`, force-push sobre ramas compartidas, push con validaciones fallidas.
- **Puntos de restauración:** tags anotados `baseline/<fase-sprint>` al inicio de cada fase/sprint relevante.
- **Remotos:** preferir `github` (verificado accesible). `gitlab` queda fuera de uso hasta resolver autenticación SSH.

## 7. Decisiones pendientes / hallazgos para el backlog

| ID | Hallazgo | Acción propuesta | Sprint sugerido |
|---|---|---|---|
| H-F0S01-01 | Lockfiles de Composer/npm ignorados. | Versionar `composer.lock` y `package-lock.json` tras actualizar/verificar sincronía. | F0-S02 / F0-S03 |
| H-F0S01-02 | Clases auxiliares de test violan PSR-4. | Mover a clases propias en namespace `Tests\...` o a fakes dedicados. | F3-S01 |
| H-F0S01-03 | `.env.example` desalineado (sqlite vs pgsql) y CI sin PostgreSQL. | Alinear `.env.example` y configuración de CI. | F3-S01 / F3-S03 |
| H-F0S01-04 | Remoto `gitlab` inaccesible por SSH. | Resolver credenciales o retirar el remoto del flujo activo. | F0-S01 (decisión del equipo) |
| H-F0S01-05 | Documentación del proyecto (AGENTS.md, versiones) desalineada con el stack real. | Actualizar referencia de versiones y docs técnicos reales. | F0-S03 / F6 |

## 8. Evidencias de ejecución

```text
git rev-parse HEAD                          -> 09838eb919883631ad50f809fae80494b67a58bc
git branch --show-current                   -> develop
git status --porcelain                      -> ?? docs/RoadmapEstabilizaciónAuditoría.md
git fetch --all --prune                     -> github OK / gitlab: Permission denied (publickey,password)
git fsck                                    -> sin errores
composer validate --no-check-publish        -> ./composer.json is valid
composer install --dry-run                  -> Nothing to install, update or remove
php artisan --version                       -> Laravel Framework 13.43.0
php -r 'echo PHP_VERSION;'                  -> 8.5.14
php artisan db:show --counts                -> PostgreSQL 18.7 / opsis_legacy / 221 tablas
php artisan about --only=environment        -> Environment: local, Debug: ENABLED
```
