# ADR-F0-01: Reglas arquitectónicas R1–R8 y ratchet

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Arquitectura / Calidad
- **Relacionado con:** `docs/roadmap/F0-S03-consolidacion-hallazgos.md` §3, `docs/roadmap/F3-S02-gate-arquitectonico.md`
- **Tarea:** Sprint 3.2 — Gate arquitectónico

## Contexto

El diagnóstico original de reglas R1–R8 no estaba en el repositorio; F0-S03 fijó una definición operativa y detectó deuda cross-module. Sin definiciones estables y un mecanismo de ratchet, las métricas de Fase 4 no son comparables y las regresiones pueden pasar desapercibidas.

## Decisión

1. **Definiciones operativas oficiales** (implementadas en `tests/Arch/Support/ArchitectureScanner.php`):
   - **R1 — Models cross-module:** cualquier `use App\Modules\{Otro}\Models\*` (incluye `Alerts\Models`) en archivos de un módulo distinto. Huella: `archivo|clase`.
   - **R2 — Otros símbolos cross-module:** cualquier otro `use App\Modules\{Otro}\*` (Actions, Services, Events, DTOs, Contracts, Enums, Exceptions, Concerns, Notifications, Reports, etc.). Huella: `archivo|clase`.
   - **R3 — Relaciones Eloquent cross-module:** llamadas `belongsTo/hasOne/hasMany/belongsToMany/has*Through/morph*` sobre `Clase::class` de otro módulo dentro de directorios `Models`/`Alerts/Models`. Huella: `archivo|método|clase`.
   - **R4 — Acceso directo a tablas cross-module:** `DB::table`, `->from`, `->join/leftJoin/rightJoin/crossJoin` con tabla cuyo propietario (matriz F2-S01 + migraciones/modelos del módulo) es otro módulo. Huella: `archivo|tipo|tabla`.
   - **R5 — Resolución por contenedor cross-module:** `app(Clase::class)`/`resolve(Clase::class)` de una clase concreta de otro módulo (no `Shared`). Huella: `archivo|clase`.
   - **R6 — Dependencias circulares:** pares de módulos con imports cruzados recíprocos en el grafo de `use` cross-module. Huella: `ModuloA<->ModuloB`.
   - **R7 — Acceso a `Internal/` ajeno:** cualquier import a `App\Modules\{Otro}\Internal\*`; debe permanecer en **0** (sin baseline).
   - **R8 — Pureza de `Shared`:** no añadir archivos a `app/Shared/Events` (baseline 15 eventos de dominio legacy) ni nuevos imports `App\Shared\* → App\Modules\*` (baseline 16 imports legacy). Huellas: ruta o `archivo|clase`.
   - **Capas:** `Models` no importan capas de presentación/aplicación de módulos (`Http`, `Livewire`, `Actions`, `Jobs`, `Console`, `Providers`); `Actions`/`Services` no importan `Http`/`Livewire` de módulos. Baseline actual **0**.
2. **Ratchet:** `tests/Arch/architecture-baseline.json` congela las huellas existentes (sin números de línea). `tests/Arch/ArchitectureGateTest.php` falla si aparece cualquier huella nueva en R1–R8/capas. Corregir/quitar huellas no requiere actualizar baseline; el baseline solo puede reducirse en PR deliberados.
3. **Criterio de deuda:** las infracciones baseline son deuda de Fase 4 (contratos/read models) y no deben crecer. Nuevos desarrollos deben consumir `App\Shared\Contracts`/DTOs o añadir contrato compartido justificado.
4. **Medición actual (base `8c30c93`):** R1=655, R2=71, R3=119, R4=88, R5=7, R6=9 pares, R7=0, R8=15 eventos + 16 imports, capas=0. Diferencias con el snapshot F0-S03 se deben a definiciones más estrictas/escaneo actual (p. ej. R4 solo referencias cross-module, R5 solo clases concretas cross-module, R3 solo métodos directos).

## Consecuencias

- `tests/Arch` forma parte de la suite estándar (`phpunit.xml`) y de CI.
- Cualquier regresión arquitectónica nueva rompe el gate; las mejoras pueden reflejarse actualizando el baseline hacia abajo.
- Quedan pendientes de Fase 4: reducir los 9 pares circulares, R1/R2/R3/R4/R5 y limpiar `Shared` (R8).
