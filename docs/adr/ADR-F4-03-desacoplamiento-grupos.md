# ADR-F4-03: Desacoplamiento por grupos de dependencias (Sprint 4.3)

- **Estado:** Aceptado (incremental — un grupo migrado parcialmente)
- **Fecha:** 2026-12-30
- **Área:** Arquitectura modular — Fase 4
- **Relacionado con:** ADR-F0-01/02/03, ADR-F4-02, docs/architecture/module-dependency-matrix.md

## Contexto

Sprint 4.1 identificó 48 pares de módulos con dependencias y 9 ciclos. Sprint 4.2 estableció el patrón de migración (contratos + `app(Interface::class)`). Sprint 4.3 aborda la migración por grupos, consumidores primero.

## Decisión

1. **Orden de migración (consumidores primero):** NotificationModule (hoja consumidora, 0 entrantes) → InventoryModule (ya iniciado en 4.2) → ReportingModule → AnalyticsModule → QualityModule → OperationsModule → WfmModule → Core/Organization.
2. **Primer grupo migrado (parcial): NotificationModule.** Se creó `App\Shared\Contracts\Audit\AuditWriterInterface` + `AuditWriterService` y se migró `AdminUnlinkChannelAccountAction` para no importar `AuditModule\Models\AuditLog` directamente. Los demás accesos de NotificationModule (User, Employee, Team, LeaveRequest, ShiftSwapRequest, WeeklySchedule, WorkflowRequest, WebexService) quedan pendientes.
3. **Las relaciones Eloquent cross-module (`belongsTo` a modelos ajenos) se mantienen congeladas** (R3 baseline) hasta que existan Read Models/DTOs agregados; su migración es el grueso de Sprint 4.3.
4. **Los ciclos (R6) se rompen migrando el lado consumidor a contratos**, no eliminando la dependencia del proveedor.

## Pendientes

- Migrar los accesos restantes de NotificationModule (User, Employee, Team, Wfm, Workflow, Connect).
- Migrar ReportingModule, AnalyticsModule, QualityModule, OperationsModule, WfmModule por grupos.
- Migrar relaciones Eloquent cross-module a Read Models.
- Romper los 9 ciclos R6.
