# ADR-F4-02: Contratos de lectura/escritura entre módulos (Sprint 4.2)

- **Estado:** Aceptado (parcial — migración incremental)
- **Fecha:** 2026-12-30
- **Área:** Arquitectura modular — Fase 4
- **Relacionado con:** ADR-F0-01, ADR-F0-02, ADR-F0-03, docs/architecture/module-dependency-matrix.md

## Contexto

Sprint 4.1 identificó 726 imports cross-module (655 Models + 71 otros), 119 relaciones Eloquent cross-module, 88 JOINs directos y 9 ciclos. La superficie pública permitida (ADR-F0-02) es `App\Shared\Contracts` + `App\Shared\DTOs` + utilidades transversales. Ya existían 26 contratos y ~30 DTOs, pero faltaban contratos para los proveedores más consumidos que no tenían cobertura de lectura: Core (User) y Filesystem (File), además de un método de listado en Organization.

## Decisión

1. **Nuevo contrato `App\Shared\Contracts\Identity\UserLookupInterface`** con `exists()` y `find()` (retorna `UserInterface`), implementado por `CoreModule\Services\UserLookupService`, vinculado en `CoreModuleServiceProvider`.
2. **Nuevo método `listUnits(bool $onlyActive = true): array`** en `OrganizationalStructureQueryInterface`, implementado en `OrganizationalStructureQueryService` (retorna `OrganizationalUnitDTO[]`).
3. **Patrón de migración incremental:** los consumidores reemplazan accesos directos a Models/tables de otros módulos por llamadas a contratos resueltos vía `app(Interface::class)`, manteniendo la lógica de negocio. Ejemplo aplicado: `InventoryModule` (CreateAssetAction, AssignAssetAction, CreateAssetTransferAction, CreateAssetAuditAction, RegisterAssetAuditFindingAction, VerifyAssetAuditItemAction) ya no importan `OrganizationalUnit` ni acceden a `users`/`organizational_units` directamente para validación de existencia.
4. **Eloquent relations cross-module (`belongsTo` a modelos ajenos) se mantienen congeladas** (R3 baseline) hasta Sprint 4.3, donde se sustituirán por Read Models/DTOs agregados.
5. **Eventos de dominio e integración:** se mantienen los eventos existentes en `Shared/Events` (15) congelados; los nuevos eventos viven en el módulo propietario (ADR-F0-03). La migración de los 15 eventos congelados se difiere a Sprint 4.4 (Shared Kernel).
6. **Ownership de datos:** ratificado por `docs/architecture/data-ownership-matrix.md` (F2-S01); cada tabla tiene un dueño de módulo; los consumidores no deben mutar tablas ajenas.

## Consecuencias

- Nuevos desarrollos entre módulos deben pasar por contratos; el ratchet R1–R5 impide añadir nuevas huellas.
- La migración masiva de los 655 imports R1 y 119 relaciones R3 se realiza por grupos en Sprint 4.3, consumidores primero.
- Los contratos añadidos son aditivos: no rompen consumidores existentes.

## Pendientes para Sprint 4.3/4.4

- Migrar relaciones Eloquent cross-module a Read Models.
- Migrar dropdowns/listados que usan `DB::table` cross-module.
- Migrar los 15 eventos congelados de `Shared/Events` a sus módulos propietarios.
- Crear contratos para proveedores restantes sin cobertura: Analytics, Audit, Communications, Directory, Documentation, Filesystem, Geo, Knowledge, Workflows.
