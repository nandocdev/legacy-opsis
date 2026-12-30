# F4-S04 — Shared Kernel y Providers (evidencia)

**Fecha:** 2026-12-30
**Fase:** 4 — Desacoplamiento modular
**Sprint:** 4.4 — Shared Kernel y Providers
**Base:** develop @ e205176 (rama feat/4.4-shared-kernel-providers)
**Estado:** parcial — 1 evento trasladado, guard class_exists eliminado, contratos normalizados; homogeneización de providers y migración de 14 eventos pendientes

## 1. Tareas del sprint

- [x] Clasificar los elementos existentes en `App\Shared`. (`docs/architecture/shared-kernel-inventory.md`)
- [x] Identificar eventos que pertenecen realmente a módulos concretos. (15 identificados; propietarios documentados)
- [ ] Trasladar responsabilidades al módulo propietario. (parcial — AdherenceAlertTriggered trasladado; 14 pendientes)
- [ ] Eliminar elementos muertos o duplicados. (ninguno nuevo detectado)
- [ ] Normalizar contratos compartidos legítimos. (parcial — AuditWriterInterface, UserLookupInterface, listUnits)
- [ ] Revisar `AbstractModuleServiceProvider`. (revisado; homogeneización pendiente)
- [ ] Homogeneizar los providers de módulos. (pendiente — 18 no usan el base)
- [x] Eliminar registros que oculten errores mediante `class_exists()`. (`AppServiceProvider` module registration)
- [x] Verificar bindings y resolución del contenedor. (contract integration tests)

## 2. Cambios de código

- Movido: `App\Shared\Events\AdherenceAlertTriggered` → `App\Modules\OperationsModule\Events\AdherenceAlertTriggered` (2 referencias actualizadas).
- `AppServiceProvider`: eliminado guard `class_exists` en registro de providers de módulos.
- Baseline R8_shared_domain_events: 15 → 14.
- ADR-F4-04.

## 3. Pruebas y validación

- `vendor/bin/pest tests/Arch/ArchitectureGateTest` → 10 passed (ratchet: R8 reducido a 14).
- `vendor/bin/pest tests/Feature/Modules/NotificationModule` → 156 passed.
- `php artisan route:list` → 310 rutas (app bootea).
- `vendor/bin/pint --dirty` → passed; `git diff --check` → OK.

## 4. Evidencia

- `docs/adr/ADR-F4-04-shared-kernel-providers.md`
- `docs/architecture/shared-kernel-inventory.md`
- `tests/Arch/architecture-baseline.json`

## 5. Pendientes

- Trasladar los 14 eventos restantes de `Shared/Events`.
- Eliminar los 16 imports `Shared → Modules`.
- Homogeneizar providers a `AbstractModuleServiceProvider`.
- Eliminar elementos muertos/duplicados de `Shared`.
