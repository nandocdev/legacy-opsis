# 06 — Informe de cierre Fase 2 + recomendación Fase 3

## Qué se inventarió
`fact_agent_interval` (grano, upsert parcial, 0 filas), `daily_kpis` (4 granularidades, uniques NULLS NOT DISTINCT, consumidores Kpi/Trends/Comparison), dims SCD1 + contexto histórico en facts, snapshot SCD2 (65 filas), pipeline horario completo (`routes/console.php:60-81`), `processing_runs` inexistente.

## Decisiones de la matriz
Reutilizar facts/dims/snapshot/`daily_kpis`; descartar `analytics_*_daily` e intervals dedicados; crear solo `processing_runs` (Fase 4) y `ranking_*` (Fase 6); llamadas en diseño (alternativas A/B/C sin elegir).

## Riesgos que persisten
Update parcial de `fact_agent_interval`, `fact_absence` delete+insert, agregados `avg()` simple, `transfer_rate` null, `conformance` con login como programado, 1 día de datos, ingesta de llamadas vacía.

## Actualización de decisiones Fase 1
- Q3 (login≠sesión), Q7 (LOGOUT evento), Q11 (fuente org) se mantienen confirmadas; la Fase 2 confirma que el pipeline ya aplica Q11 (`resolveHistoricalContext`).
- Q13 (ventana tardíos): propuesta 48–72 h + reproceso hijo idempotente (a validar en Fase 3).
- Resto de pendientes (unidades, call_type, transferencias, medianoche, backfill) sin cambios: siguen bloqueando el motor de llamadas, no el diseño.

## Recomendación
**APTO para Fase 3 (diseño técnico):** ERD sobre estructuras existentes + contratos Queries/DTOs + `processing_runs` + RBAC `BiPolicy`, con agregaciones ponderadas y regla org por fecha. Sin migraciones hasta aprobar el diseño. Lado llamadas: solo contratos, sin hechos.
