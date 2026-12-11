# 02 — Matriz reutilizar / extender / crear / descartar

| Estructura | Decisión | Justificación | Condición |
|---|---|---|---|
| `fact_agent_interval` | **Reutilizar** (extender update-list) | Grano 15 min apto para BI-FUN-004/006; ya resuelve contexto histórico | Ampliar `upsert` update-fields a todas las métricas antes del motor (Fase 4), o documentar por qué el subconjunto es suficiente |
| `daily_kpis` (+employee/team/unit/global) | **Reutilizar** (extender columnas solo si se justifican) | Cubre KPI diarios por las 4 granularidades; consumidores `KpiDashboard/Trends/Comparison` lo validan como contrato de lectura | Corregir agregados `avg()`→ponderados en Fase 4; `transfer_rate` definir o eliminar |
| `dim_*` + `dim_organizational_unit` | **Reutilizar** | SCD1 + contexto histórico en facts es el diseño correcto | No agregar historia a dims; mantener snapshot como SCD2 |
| `analytics_employee_snapshot` | **Reutilizar** | Congela equipo/unidad del día; listener transaccional correcto | Verificar backfill histórico (65 filas vs 210 asignaciones) en Fase 3 |
| `fact_calls` | **No utilizar (lado llamadas) hasta ingesta** | Grano correcto pero `is_abandoned=false` fijo, `dim_queue_id=null`, fuente vacía | Revisar en Fase 4-llamadas; no bloquear estados |
| `fact_schedule` | **Reutilizar** (adherencia/conformance futura) | Única fuente de programado real vs `login_seconds` actual | Fase 4: `conformance` debe leerla |
| `fact_quality/absence` | **Reutilizar** como contexto | OK para calidad/ausentismo; absence delete+insert a revisar | Cambiar a upsert idempotente si BI la consume oficialmente |
| `fact_forecast/staffing` | **Descartar** (alcance BI v1) | Dimensionamiento, no BI operativo | Fuera de Fase 3–5 |
| `analytics_agent_intervals` (propuesta PRD) | **Descartar por ahora** | `fact_agent_interval` + fuente con deltas cubren sesiones/tiempos; LOGOUT/gaps se derivan | Reabrir solo si se demuestra gap (p.ej. reason_code por intervalo o rachas multi-día) |
| `analytics_*_daily/queue_daily` (PRD) | **Descartar** | Duplicarían `daily_kpis`+facts | No crear |
| `analytics_processing_runs` | **Crear** (Fase 4, diseño en Fase 3) | Inexistente (grep 0 en `app/`); necesaria para idempotencia/trazabilidad BI-FUN-007 | Diseño en 03; migración solo tras aprobación Fase 3 |
| `analytics_ranking_*` (4 tablas) | **Crear** (Fase 6, diseño en Fase 3) | Dominio nuevo, sin equivalente | Bloqueadas hasta KPIs conciliados |
