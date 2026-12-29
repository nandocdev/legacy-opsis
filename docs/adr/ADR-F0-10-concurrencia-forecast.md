# ADR-F0-10: Concurrencia e idempotencia en Forecast

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Integridad de datos / AnalyticsModule
- **Relacionado con:** D-04, D-05, D-08, `docs/roadmap/F2-S02-concurrencia-duplicidad.md`
- **Tarea:** Sprint 2.2 — Corregir concurrencia de `ForecastGroup` y `forecast_versions.version_number`

## Contexto

- `forecast_groups` no tenía restricción única por `(group_type, reference_id)`; dos ejecuciones concurrentes de `firstOrCreate` podían crear grupos duplicados.
- `GenerateForecastAction` e `ImportForecastAction` calculaban `version_number = max + 1` dentro de la transacción sin bloquear el grupo; dos procesos concurrentes chocaban contra `UNIQUE (forecast_group_id, version_number)` o fallaban.
- `reference_id` es nullable; un unique estándar permite múltiples `NULL`, por lo que no protegería `firstOrCreate` con `reference_id = null`.

## Decisión

1. **`UNIQUE (group_type, reference_id) NULLS NOT DISTINCT`** en `forecast_groups` (`forecast_groups_group_type_reference_id_unique`).
   - La migración `2026_12_29_130100_add_unique_group_type_reference_to_forecast_groups.php` consolida duplicados históricos: conserva el grupo más antiguo, reasigna sus versiones y renumera colisiones de `version_number` de forma determinista; no elimina versiones ni escenarios.
2. **Bloqueo pesimista del grupo:** en `GenerateForecastAction` e `ImportForecastAction`, tras `ForecastGroup::firstOrCreate(...)` se ejecuta `ForecastGroup::whereKey(...)->lockForUpdate()->firstOrFail()` antes de calcular `max(version_number) + 1` y crear la versión.
   - `firstOrCreate` queda respaldado por el unique (manejo de violación concurrente de Laravel) y la fila del grupo serializa la asignación de `version_number`.
3. **Última defensa:** se mantiene `UNIQUE (forecast_group_id, version_number)` en `forecast_versions`.

## Alternativas consideradas

- **Sequence PostgreSQL por grupo:** requiere objetos adicionales y mantenimiento; el lock sobre el grupo es suficiente para el volumen actual.
- **Reintentar ante `UniqueConstraintViolationException` sin lock:** puede provocar reintentos en bucle; el lock elimina la carrera en origen.
- **Unique parcial `WHERE reference_id IS NOT NULL`:** no protege el caso `reference_id = null`; se usa `NULLS NOT DISTINCT`.

## Consecuencias

- Dos ejecuciones concurrentes del mismo grupo generan un solo grupo y versiones secuenciales (`1`, `2`, …).
- La consolidación de duplicados históricos se ejecuta en migración; se recomienda revisar duplicados antes del despliegue.
- Pruebas: `ForecastConcurrencyTest` (unique con/sin `reference_id`, consolidación de duplicados, dos procesos concurrentes reales con `ImportForecastAction`).
