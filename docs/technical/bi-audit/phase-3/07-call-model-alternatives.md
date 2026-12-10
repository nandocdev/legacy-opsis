# 07 — Alternativas del modelo de llamadas (sin decisión)

Fuentes: B `AgentCallPerformance` (llamada×agente, vacía) vs `CallRecord` (segmento IVR/cola, vacía, con `contact_disposition`/`queue_time`). No confundir: AHT por agente sale de B; volumen ofrecido/SLA sale de `CallRecord`→`QueueDailyMetric`.

| Dimensión | A: extender `fact_calls` | B: nuevo `analytics_call_daily` | C: lectura en vivo |
|---|---|---|---|
| Granularidad | llamada (corrige `is_abandoned`, `dim_queue_id`, skill, disposition) | día×cola×skill×tipo | ninguna persistida |
| Ventajas | sin tabla nueva; trazable por `source_call_id` | agregación BI pura; no toca facts | cero migración |
| Desventajas | migra semántica existente; requiere backfill | otra tabla que conciliar | viola "dashboards leen agregados"; N+1/tiempos |
| Transferencias / multi-agente | parcial (necesita call-id común inexistente) | parcial (regla de atribución documentada) | no resuelve |
| Medianoche | por `start_time`, regla pendiente | idem | idem |
| Reproceso | upsert existente | upsert propio | n/a |

**Decisión: ninguna.** Falta evidencia: primera ingesta con volumen, catálogo `call_type`, traza de transferencia real, unidad de duraciones. Métricas bloqueadas (AHT/ATT/abandono/skill/calls-per-hour) no se diseñan como hechos hasta entonces.
