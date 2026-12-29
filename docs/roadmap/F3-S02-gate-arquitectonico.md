# F3-S02 — Gate arquitectónico (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 3 — Calidad y controles automatizados  
**Sprint:** 3.2 — Gate arquitectónico  
**Base:** `develop` @ `8c30c93`  
**Estado:** completado

---

## 1. Tareas del sprint

- [x] **Registrar `tests/Arch` en los testsuites.** Nuevo `<testsuite name="Arch"><directory>tests/Arch</directory></testsuite>` en `phpunit.xml`.
- [x] **Corregir su descubrimiento en Pest.** `tests/Arch` se ejecuta en `pest` estándar y en CI; `Pest.php` documenta que Arch es estático (sin boot de Laravel). `ModuleBoundariesTest` ampliado a los 20 módulos reales (incluye InventoryModule y NotificationModule).
- [x] **Implementar pruebas reales de las reglas R1–R8.** Escáner `tests/Arch/Support/ArchitectureScanner.php` + `tests/Arch/ArchitectureGateTest.php` con una prueba de ratchet por regla y validación de consistencia del baseline.
- [x] **Detectar imports cross-module no autorizados.** R1 (Models) y R2 (Actions/Services/Events/DTOs/Contracts/otros) con huellas `archivo|clase`.
- [x] **Detectar acceso directo a modelos internos de otros módulos.** R7 (`Internal/` cross-module) estricto en 0; `arch()` de `ModuleBoundariesTest` actualizado a 20 módulos.
- [x] **Detectar dependencias hacia capas incorrectas.** Regla `LAYER_wrong_direction`: Models no importan Http/Livewire/Actions/Jobs/Console/Providers de módulos; Actions/Services no importan Http/Livewire de módulos; baseline actual 0.
- [x] **Revisar el contenido real de `Shared`.** Inventario de 101 archivos PHP y deuda R8 en `docs/architecture/shared-kernel-inventory.md`.
- [x] **Establecer un baseline de infracciones.** `tests/Arch/architecture-baseline.json` con huellas estables (sin líneas) y conteos.
- [x] **Configurar un ratchet.** `ArchitectureGateTest` falla si aparece cualquier huella nueva; las correcciones pueden reducir sin romper (baseline solo puede decrecer en PR deliberados). Verificado con una infracción sintética temporal que el gate falla correctamente.

## 2. Definiciones y baseline actual

Definiciones ratificadas en ADR-F0-01/02/03. Baseline en `tests/Arch/architecture-baseline.json`:

| Regla | Descripción | Baseline actual |
|---|---|---:|
| R1 | Imports cross-module de Models | **655** |
| R2 | Imports cross-module de otros símbolos | **71** |
| R3 | Relaciones Eloquent cross-module | **119** |
| R4 | Accesos directos a tablas cross-module (`DB::table`/from/join) | **88** |
| R5 | Resoluciones de contenedor cross-module concretas | **7** |
| R6 | Pares de imports recíprocos (circulares) | **9** |
| R7 | Acceso a `Internal` ajeno | **0** (estricto) |
| R8 | Eventos de dominio en Shared / imports Shared→Modules | **15 / 16** |
| LAYER | Dependencias hacia capas incorrectas | **0** (estricto) |

- Pares circulares congelados (R6): Analytics↔Operations, Analytics↔Personnel, Communications↔Documentation, Connect↔Operations, Core↔Organization, Core↔Personnel, Directory↔Knowledge, Operations↔Personnel, Operations↔Wfm.
- Mayores acoplamientos R1: Quality→Core (84), Quality→Audit (59), Operations→Personnel (58), Wfm→Personnel (49), Quality→Connect (47).
- **Diferencia con snapshot F0-S03:** las definiciones del gate son reproducibles y más específicas (R4 solo referencias cross-module; R5 solo clases concretas de otro módulo; R3 solo métodos directos); los conteos actuales son la línea base oficial del ratchet.

## 3. Pruebas y validación

- `php -d memory_limit=-1 ./vendor/bin/pest tests/Arch --compact` → **391 passed (793 assertions)** (incluye `ModuleBoundariesTest` + `ArchitectureGateTest`).
- `php -d memory_limit=-1 ./vendor/bin/pest tests/Arch/ArchitectureGateTest.php --compact` → **10 passed (31 assertions)**.
- `php -d memory_limit=-1 ./vendor/bin/pest --filter=R1 --compact` → **1 passed** (descubrimiento desde suite estándar).
- Verificación negativa: al crear temporalmente un import `CoreModule\Models\User` en `AuditModule`, el gate falló listando la nueva huella; archivo temporal eliminado.
- Suite completa con Arch registrado: **1990 passed, 56 failed históricos, 2 skipped (6764 assertions)**; los mismos 56 fallos de F3-S01, Arch no añadió fallos.
- `vendor/bin/pint --dirty --format agent` → OK.
- `git diff --check` → sin errores.

## 4. Evidencia / ADRs

- `tests/Arch/Support/ArchitectureScanner.php`
- `tests/Arch/ArchitectureGateTest.php`
- `tests/Arch/architecture-baseline.json`
- `tests/Arch/ModuleBoundariesTest.php`
- `docs/adr/ADR-F0-01-reglas-arquitectonicas-ratchet.md`
- `docs/adr/ADR-F0-02-superficie-publica-modular.md`
- `docs/adr/ADR-F0-03-eventos-dominio-shared.md`
- `docs/architecture/shared-kernel-inventory.md`

## 5. Pendientes derivados (Fase 4)

- Reducir el baseline R1/R2/R3/R4/R5/R8 mediante contratos/read models en `App\Shared` (consumidores primero).
- Eliminar los 9 pares circulares R6 y trasladar los 15 eventos de dominio fuera de `Shared/Events` (F4.4).
- Reclasificar/eliminar los 16 imports `Shared → Modules`.
- Mantener el ratchet en CI; cualquier nuevo baseline solo con ADR y justificación.
