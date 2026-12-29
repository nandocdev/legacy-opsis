# ADR-F0-02: Superficie pública entre módulos y estrategia consumidores primero

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Arquitectura modular
- **Relacionado con:** ADR-F0-01, `docs/roadmap/F3-S02-gate-arquitectonico.md`
- **Tarea:** Sprint 3.2 — Gate arquitectónico

## Contexto

Los módulos importan directamente Models/Actions/Services/Events/DTOs de otros módulos (R1=655, R2=71), lo que crea acoplamiento y 9 pares circulares. Sin una superficie pública definida, el gate no puede distinguir deuda existente de nuevas violaciones.

## Decisión

1. **Superficie compartida permitida:** `App\Shared\Contracts\*` (interfaces), DTOs de `App\Shared\DTOs\*` y utilidades transversales de `App\Shared` (documentadas en `docs/architecture/shared-kernel-inventory.md`). Los módulos consumidores deben depender de contratos/DTOs compartidos, no de clases concretas de otros módulos.
2. **Frontera actual congelada:** no se permiten nuevos `use App\Modules\{Otro}\*` cross-module (R1/R2) ni nuevas relaciones R3, accesos a tablas R4, resoluciones concretas R5, ciclos R6, `Internal` R7 o degradaciones R8/capas. Las infracciones existentes permanecen en baseline y solo pueden disminuir.
3. **Estrategia "consumidores primero":** en Fase 4 se sustituyen primero los consumidores de mayor acoplamiento (`Analytics`, `Inventory`, `Quality`, `Wfm`, `Operations`, `Reporting`) por contratos/read models, y después se ajustan proveedores. Toda migración debe reducir el baseline o mantenerlo, nunca incrementarlo.
4. **Excepciones:** cualquier excepción temporal debe justificarse en ADR y no puede ampliar el baseline sin aprobación explícita.

## Consecuencias

- Nuevos desarrollos entre módulos deben pasar por `App\Shared\Contracts` / DTOs.
- El baseline arquitectónico es el contrato medible para Fase 4; su reducción es el KPI de desacoplamiento.
- Los módulos hoja y proveedores se refactorizan en orden consumidor→proveedor para evitar romper contratos antes de migrar llamadores.
