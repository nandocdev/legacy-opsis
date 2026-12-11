# 04 — Diseño preliminar de llamadas (sin decisión, sin implementar)

## Fuentes y grano potencial
- `agent_call_performance`: grano llamada×agente (unique login+start). Campos listos para AHT/ATT/desglose, `csq_name`/`call_skill`, `call_type`, PII (`phone_number`, `ani`). Vacía.
- `call_records`: grano segmento IVR/cola (`cisco_call_id`+`sequence_number`), `contact_disposition`, `queue_time`, `status` workflow. Vacía. Sirve a `QueueDailyMetric` (volumen ofrecido/atendido/abandonado, SLA) — granularidad distinta, no sustituye a performance.

## Alternativas (Fase 3 elegirá con datos)
- **A.** Reutilizar `fact_calls` extendido (abandonadas, `dim_queue_id`, skill, disposition). Pro: sin tabla nueva. Contra: migra hechos con semántica fija (`is_handled=true`).
- **B.** Nuevo `analytics_call_daily` por (fecha, cola, skill, tipo). Pro: agregación BI pura sin tocar facts. Contra: otra tabla que conciliar.
- **C.** Leer `agent_call_performance` en vivo en Queries. Pro: cero persistencia. Contra: viola regla "dashboards consultan agregaciones" y rendimiento.

## Limitaciones registradas
Sin filas no se valida `total=talk+hold+work`, transferencias, multi-agente, `call_type`, nulos CSQ/skill. **Prohibido en este alcance:** calcular AHT/ATT/abandono/transferencias/calls-per-hour.
