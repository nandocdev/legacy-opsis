# 09 — Decisiones técnicas + trazabilidad

## ADR-0032 — Queries de lectura sobre agregados (aceptada)
Las 5 Queries leen `fact_*`/`daily_kpis`; nunca fuentes crudas en dashboards (rendimiento <3 s, RBAC centralizado). Timeline drill-down a fuente solo con permiso de detalle.

## ADR-0033 — Sin segunda tabla de intervalos (aceptada)
`fact_agent_interval` 15 min + agregación a 30/60 es suficiente; `analytics_agent_intervals` descartada salvo carencia demostrada.

## ADR-0034 — Agregados ponderados (aceptada, implementa Fase 4)
Tasas por denominador, promedios ponderados por volumen; prohíbe `avg()` simple de `CalculateDailyKpisAction.php:203-317`.

## ADR-0035 — `processing_runs` con fila hija por reproceso (aceptada diseño)
Unique `(process_type,periodo)` + unique parcial `running`; `fact_absence` migra a upsert en Fase 4.

## ADR-0036 — Permisos BI propios salvo export (aceptada diseño)
Crear `bi.*` (5) salvo export que reutiliza `reports.export`; sin rol "analista" (usar `wfm`).

## Matriz de trazabilidad
| Requisito | Fuente | Persistencia | Query | DTO/Filtros | Permiso | Prueba aceptación | Estado |
|---|---|---|---|---|---|---|---|
| BI-FUN-001 Executive | transitions+performance+CallRecord | `daily_kpis`, `queue_daily_metrics` | Q1 | BiFilterDTO global/team/unit | `bi.view`+`bi.executive.view` | deltas vs período equivalente, freshness | DISEÑADO |
| BI-FUN-002 Agents | transitions | `daily_kpis(emp)`, facts | Q2 | +employeeId, scope servidor | `bi.view`+`bi.agent.detail.view` | sesión completa/incompleta, cambio coordinación, IDOR | DISEÑADO |
| BI-FUN-003 Queues | performance + CallRecord | facts, `daily_kpis(queue)` | Q3 | +queueId/skillId | `bi.view` | AHT solo atendidas, sin-CSQ, `dataAvailable:false` si vacío | PARCIAL (datos vacíos) |
| BI-FUN-004 States | transitions | `fact_agent_interval` | Q4 | +estado/motivo | `bi.view` | deltas, LOGOUT, gaps, misma-hora | DISEÑADO |
| BI-FUN-005 Ranking | `daily_kpis` | `ranking_*` Fase 6 | — | — | `bi.ranking.config.manage` | — | PENDIENTE DE DECISIÓN (Fase 6) |
| BI-FUN-006 Temporal | facts 15 min | agregación 30/60 | Q5 | +interval | `bi.view` | lunes-vs-lunes, heatmap, reglas | DISEÑADO |
| BI-FUN-007 Processing | jobs/schedule | `processing_runs` (propuesto) | admin Q | rango+tipo | `bi.reprocess` | idempotencia, hijos, stalled | DISEÑADO (sin migrar) |
| Exportaciones | misma que dashboard | misma | misma + firma | mismos+scope | `reports.export` | preview==export | DISEÑADO |

## Contradicciones revisadas
Ninguna entre fases: Fase 2 descartó `analytics_*_daily` y Fase 3 lo mantiene; Q2 usa login≠sesión (Fase 1); `conformance` con programado real usa `fact_schedule` (resuelve hallazgo Fase 1); `reports.export` reutilizado evita duplicado.
