# ADR-F0-03: Ubicación de eventos de dominio y pureza de Shared

- **Estado:** Aceptado (congelamiento legacy; migración en F4.4)
- **Fecha:** 2026-12-29
- **Área:** Arquitectura / Shared Kernel
- **Relacionado con:** ADR-F0-01, ADR-F0-02, `docs/architecture/shared-kernel-inventory.md`
- **Tarea:** Sprint 3.2 — Gate arquitectónico / revisión de Shared

## Contexto

`app/Shared` contiene 101 archivos PHP: 26 Contracts, 23 DTOs, 19 Support, 15 Events, 3 Services, 2 Console, 2 Helpers, 2 Concerns, 2 Notifications, 2 Http, 1 Enum/Exception/Infrastructure/Provider/Model. Los 15 eventos en `app/Shared/Events` son de dominio Wfm/Operations/Connect y tienen 77 imports desde módulos; además existen 16 imports directos `App\Shared\* → App\Modules\*` (Events, Services, Concerns, Contracts y Support). Esto convierte a Shared en dependencia implícita de módulos concretos.

## Decisión

1. **Congelar la deuda R8 en el gate:** no se permiten nuevos archivos en `app/Shared/Events` ni nuevos imports `App\Shared\* → App\Modules\*`. El baseline es 15 eventos y 16 imports.
2. **Regla para nuevos eventos:** los eventos de dominio nuevos viven en `App\Modules\{Modulo}\Events`. Si un evento debe cruzar módulos, se expone como contrato explícito en `App\Shared\Contracts` (o se evalúa `Contracts\Events` en F4.4) con ADR.
3. **Shared puro:** nuevos elementos compartidos deben ser genéricos (Contracts, DTOs, Support sin dependencia de Models/Actions de módulos); no se añaden servicios de dominio de un módulo a Shared.
4. **Migración F4.4:** reclasificar/trasladar los 15 eventos y eliminar los imports Shared→Modules junto con los consumidores; el ratchet debe bajar a 0.

## Consecuencias

- El gate impide que Shared siga convirtiéndose en un contenedor de dominio.
- La deuda R8 queda explícita en `docs/architecture/shared-kernel-inventory.md` y en el baseline; su reducción se valida en Fase 4.
- Cualquier nuevo evento compartido requiere decisión arquitectónica explícita.
