# ADR-F4-04: Shared Kernel y providers (Sprint 4.4)

- **Estado:** Aceptado (incremental)
- **Fecha:** 2026-12-30
- **Área:** Arquitectura modular — Fase 4
- **Relacionado con:** ADR-F0-01/02/03, docs/architecture/shared-kernel-inventory.md

## Contexto

`App\Shared` contiene 101 archivos PHP. El gate R8 congela 15 eventos de dominio en `Shared/Events` y 16 imports `Shared → Modules`. El sprint aborda su clasificación y normalización.

## Decisión

1. **Clasificación ratificada** por `docs/architecture/shared-kernel-inventory.md` (F3-S02): Contracts (26), DTOs (23), Support (19), Events (15→14), Services (3), etc.
2. **Primer evento trasladado:** `AdherenceAlertTriggered` movido de `App\Shared\Events` a `App\Modules\OperationsModule\Events` (2 referencias actualizadas). Los 14 restantes quedan congelados en baseline (R8 reducido a 14).
3. **Nuevo contrato `AuditWriterInterface`** (Sprint 4.3) ratifica el patrón de normalización.
4. **Eliminado el guard `class_exists($provider)`** en `AppServiceProvider::register()` para los providers de módulos: un provider inexistente ahora falla explícitamente en lugar de silenciarse.
5. **AbstractModuleServiceProvider** revisado: solo AnalyticsModule y GeoModule lo usan actualmente; los demás extienden `ServiceProvider`/`AuthServiceProvider`. La homogeneización completa se difiere (riesgo alto, mecánico).
6. **Bindings verificados:** los contratos nuevos (UserLookupInterface, AuditWriterInterface, listUnits) resuelven correctamente desde el contenedor (tests de integración).

## Pendientes

- Trasladar los 14 eventos restantes de `Shared/Events` a sus módulos propietarios.
- Eliminar los 16 imports `Shared → Modules`.
- Homogeneizar los 18 providers restantes a `AbstractModuleServiceProvider`.
- Eliminar elementos muertos/duplicados de `Shared`.
