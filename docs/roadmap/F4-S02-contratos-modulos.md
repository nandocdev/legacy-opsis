# F4-S02 — Contratos entre módulos (evidencia)

**Fecha:** 2026-12-30
**Fase:** 4 — Desacoplamiento modular
**Sprint:** 4.2 — Contratos entre módulos
**Base:** develop @ 4f8f79d (rama feat/4.2-contratos-modulos)
**Estado:** parcial — tareas 5, 6, 7 y 8 completadas; tareas 1–4 avanzadas (contratos nuevos + migración parcial de InventoryModule)

## 1. Tareas del sprint

- [ ] **Definir contratos de lectura y escritura.** Avance: nuevo `App\Shared\Contracts\Identity\UserLookupInterface` (exists/find) + método `listUnits()` en `OrganizationalStructureQueryInterface`. Contratos restantes pendientes para Analytics, Audit, Communications, Directory, Documentation, Filesystem, Geo, Knowledge, Workflows (Sprint 4.3).
- [ ] **Crear DTOs de intercambio.** Avance: se reutilizan `UserInterface` y `OrganizationalUnitDTO`; DTOs específicos para los proveedores restantes pendientes.
- [ ] **Crear Queries o Read Models para consultas externas.** Avance: `UserLookupService` (Core) y `listUnits()` (Organization). Read Models para relaciones Eloquent cross-module pendientes (Sprint 4.3).
- [ ] **Sustituir accesos directos a Models de otros módulos.** Avance: `InventoryModule` — 6 Actions (CreateAsset, AssignAsset, CreateAssetTransfer, CreateAssetAudit, RegisterAssetAuditFinding, VerifyAssetAuditItem) dejaron de importar `OrganizationalUnit` y de consultar `users`/`organizational_units` directamente para validación de existencia, usando contratos. Relaciones Eloquent y dropdowns (`DB::table` en Livewire) pendientes.
- [x] **Definir eventos de dominio e integración.** Eventos existentes en `Shared/Events` (15) y `Events/` por módulo; política ADR-F0-03 ratificada. Migración de los 15 congelados a Sprint 4.4.
- [x] **Revisar ownership de datos y reglas de borrado.** Ratificado por `docs/architecture/data-ownership-matrix.md` (F2-S01): 393 FKs, 209 cross-module, 35 pares; cada tabla tiene dueño de módulo.
- [x] **Documentar contratos y decisiones mediante ADR.** `docs/adr/ADR-F4-02-contratos-lectura-escritura.md`.
- [x] **Crear pruebas de integración entre consumidores y proveedores.** `tests/Feature/Modules/InventoryModule/ContractIntegrationTest.php` (2 tests).

## 2. Cambios de código

- Nuevos: `app/Shared/Contracts/Identity/UserLookupInterface.php`, `app/Modules/CoreModule/Services/UserLookupService.php`.
- Modificados: `OrganizationalStructureQueryInterface` (+`listUnits`), `OrganizationalStructureQueryService` (+implementación), `CoreModuleServiceProvider` (binding), 6 Actions de InventoryModule, `CreateAssetAction`/`CreateAsset`/`ListAssets` callers (app()).
- Nueva prueba: `ContractIntegrationTest.php`.

## 3. Pruebas y validación

- `vendor/bin/pest tests/Feature/Modules/InventoryModule` → 114 passed (522 assertions).
- `vendor/bin/pest tests/Arch/ArchitectureGateTest` → 10 passed (ratchet sin nuevas huellas).
- `vendor/bin/pint --dirty` → passed.
- `git diff --check` → OK.

## 4. Evidencia

- `docs/adr/ADR-F4-02-contratos-lectura-escritura.md`
- `docs/architecture/module-dependency-matrix.md`
- `tests/Feature/Modules/InventoryModule/ContractIntegrationTest.php`

## 5. Pendientes para completar Sprint 4.2 / Fase 4

- Crear contratos para proveedores restantes (Analytics, Audit, Communications, Directory, Documentation, Filesystem, Geo, Knowledge, Workflows).
- Migrar relaciones Eloquent cross-module (`belongsTo` a modelos ajenos) a Read Models/DTOs (Sprint 4.3).
- Migrar dropdowns/listados cross-module (`DB::table` en Livewire) a contratos.
- Migrar los 15 eventos congelados de `Shared/Events` (Sprint 4.4).
