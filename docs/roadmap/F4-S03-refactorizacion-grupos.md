# F4-S03 — Refactorización por grupos de dependencias (evidencia)

**Fecha:** 2026-12-30
**Fase:** 4 — Desacoplamiento modular
**Sprint:** 4.3 — Refactorización por grupos de dependencias
**Base:** develop @ 129251a (rama feat/4.3-refactorizacion-grupos)
**Estado:** parcial — 1 acceso migrado (AuditLog en NotificationModule) + contrato AuditWriterInterface; grupos restantes pendientes

## 1. Tareas del sprint

- [ ] Desacoplar ReportingModule de sus fuentes de datos. (pendiente)
- [ ] Desacoplar AnalyticsModule de ConnectModule y PersonnelModule. (pendiente)
- [ ] Desacoplar QualityModule de AuditModule y ConnectModule. (pendiente — Audit migrado parcialmente vía contrato)
- [ ] Desacoplar OperationsModule de WfmModule. (pendiente)
- [ ] Desacoplar NotificationModule de los modelos de otros módulos. (parcial — AuditLog migrado; User/Employee/Team/Wfm/Workflow pendientes)
- [ ] Revisar dependencias de WfmModule con PersonnelModule. (pendiente)
- [ ] Revisar dependencias de CoreModule con OrganizationModule. (pendiente)
- [ ] Revisar dependencias restantes identificadas en la matriz. (pendiente)
- [ ] Ejecutar pruebas después de cada par o grupo de módulos. (ejecutadas para los cambios realizados)

## 2. Cambios de código

- Nuevo: `App\Shared\Contracts\Audit\AuditWriterInterface`, `AuditModule\Services\AuditWriterService`.
- Binding en `AuditModuleServiceProvider`.
- `NotificationModule\Actions\AdminUnlinkChannelAccountAction` usa el contrato en lugar de `AuditLog::create`.
- ADR-F4-03.

## 3. Pruebas y validación

- `vendor/bin/pest tests/Feature/Modules/NotificationModule` → 156 passed.
- `vendor/bin/pest tests/Feature/Modules/AuditModule` → 65 passed.
- `vendor/bin/pest tests/Arch/ArchitectureGateTest` → 10 passed (ratchet intacto).
- `vendor/bin/pint --dirty` → passed; `git diff --check` → OK.

## 4. Evidencia

- `docs/adr/ADR-F4-03-desacoplamiento-grupos.md`
- `docs/architecture/module-dependency-matrix.md`

## 5. Pendientes

- Migrar accesos restantes de NotificationModule (User, Employee, Team, Wfm, Workflow, Connect).
- Migrar ReportingModule, AnalyticsModule, QualityModule, OperationsModule, WfmModule por grupos.
- Migrar relaciones Eloquent cross-module (R3, 119) a Read Models.
- Romper los 9 ciclos R6.
