# 02 — Matriz de decisiones de persistencia

| Tabla/entidad | Estado actual | Granularidad | Productor | Consumidores | Decisión | Justificación |
|---|---|---|---|---|---|---|
| `agent_state_transitions` | Existe, con datos (4789) | evento poll | Finesse realtime / CUIC / CSV | `GenerateAgentIntervalMetricsAction` | REUTILIZAR | Fuente A inmutable; no agregar índices salvo que Fase 5 mida seq scan |
| `agent_call_performance` | Existe, vacía | llamada×agente | CUIC / CSV | `RefreshDataMartJob::refreshFactCalls` | REUTILIZAR | Fuente B; sin cambios hasta ingesta real |
| `call_records` | Existe, vacía | segmento IVR/cola | CCDR / manual | `QueueDailyMetric`, volumen | REUTILIZAR | No confundir con performance; volumen ofrecido |
| `fact_agent_interval` | Existe, vacía | agente×15 min | RefreshDataMartJob | BI-FUN-004/006 (diseño) | REUTILIZAR | Cubre estados/tiempos; EXTENDER solo update-fields si Fase 4 lo exige |
| `daily_kpis` | Existe, vacía, con Model+Action+Command+3 dashboards | día×granularidad | CalculateDailyKpisAction | Kpi/Trends/Comparison | REUTILIZAR | Contrato de lectura del BI; corregir agregados en Fase 4, no aquí |
| `fact_calls` | Existe, vacía | llamada | RefreshDataMartJob | BI-FUN-003 (diseño) | REUTILIZAR | Persistencia válida; `is_abandoned=false` fijo y `dim_queue_id=null` se corrigen al implementar llamadas, no en diseño |
| `fact_schedule` | Existe | agente×15 min programado | RefreshDataMartJob | adherencia/conformance futura | REUTILIZAR | Única fuente de programado real |
| `fact_quality` / `fact_absence` | Existen | evaluación / excepción | RefreshDataMartJob | contexto | REUTILIZAR | Absence delete+insert documentado como riesgo (05) |
| `dim_employee/team/department/queue/shift/skill` + `dim_organizational_unit` | Existen (upsert chunk 100) | catálogo SCD1 | RefreshDataMartJob | facts | REUTILIZAR | Sin historia; no tocar |
| `analytics_employee_snapshot` | Existe (65 filas), listener tx | SCD2 diaria | eventos Personnel | contexto histórico | REUTILIZAR | Verificar backfill en Fase 3→4 |
| `analytics_processing_runs` | Inexistente (grep 0 en `app/`) | ejecución | jobs Fase 4 | BI-FUN-007, auditoría | CREAR (diseño ahora, migración Fase 4) | Trazabilidad/idempotencia; ver `05-processing-runs-design.md` |
| `analytics_ranking_*` (4) | Inexistentes | modelo/métrica/resultado/snapshot | Fase 6 | BI-FUN-005 | CREAR (reservado Fase 6) | Sin diseño detallado en esta fase |
| `analytics_agent_intervals`, `analytics_*_daily` | Inexistentes | — | — | — | DESCARTAR | Duplicarían fact/daily_kpis; reabrir solo con carencia demostrada |
| `fact_forecast` / `fact_staffing` | Existen, fuera de pipeline | cola×intervalo | forecast actions | dimensionamiento | DESCARTAR (alcance BI v1) | No son BI operativo |

Qué queda en origen: eventos Cisco crudos + PII. Qué se materializa: hechos 15 min, diarios, dims, snapshots, runs. Qué va bajo demanda: comparaciones período-a-período y desgloses (sobre agregados, nunca sobre fuentes). Qué necesita historial inmutable: snapshots, ranking (Fase 6), runs.
