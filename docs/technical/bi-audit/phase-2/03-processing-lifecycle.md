# 03 — Ciclo de vida, trazabilidad e idempotencia del procesamiento

## Pipeline actual (solo lectura de este informe; sin cambios)
`cuic:sync` (5 min) + `uccx:auto-import` (horario) + realtime Finesse (cada minuto, `EnsureRealtimeSyncChainsAction`) → fuentes → `AggregateIntervalMetricsJob` (15 min) → `operations:calculate-daily-metrics` (01:00) → `RefreshDataMartJob` (horario, `routes/console.php:71`) → `daily-kpis-calculation` (03:30, ayer) → `wfm:calculate-daily-reports` (06:00).

## Propiedades por job
| Job | Cola/locks | Rango | Idempotencia | Trazabilidad |
|---|---|---|---|---|
| `AggregateIntervalMetricsJob` | — (verificar) | ventana 15 min | `updateOrCreate(employee,interval_start)` ✅ | solo logs |
| `RefreshDataMartJob` | `wfm-heavy`, `WithoutOverlapping`, `pg_advisory_xact_lock`, tries 3/timeout 300 (`:37-68`) | `[startDate,endDate]`, default ayer→hoy | upsert por uniques ✅ excepto `fact_absence` (delete+insert del rango `:424` ❌ ante fallo parcial) y `fact_agent_interval` con update parcial (divergencia) | solo `Log::info` inicio/fin (`:64,79`) ❌ sin tabla |
| `CalculateDailyKpisAction` (vía schedule `03:30` + command `--date/--from/--to`) | `DB::transaction` (`:32`) | día o rango | `updateOrCreate` por unique ✅ | sin tabla ❌ |
| `SyncFinesseAgentStatesAction` | realtime chain | continuo | `firstOrCreate` trío unique ✅ | inmutable, sin update |

## `processing_runs`: inexistente, necesario
Grep `processing_runs|ProcessingRun` en `app/`: 0 resultados. Propuesta (diseño Fase 3, creación Fase 4): `analytics_processing_runs(id, process_type, period_start/end, started/finished_at, status, records_seen/processed/rejected, errors, warnings, initiated_by, parent_run_id, rules_version)` con unique `(process_type, period_start, period_end)` + estados `running/ok/partial/failed`. Cada job la abre/cierra en su transacción; reproceso = nueva fila hija, nunca UPDATE destructivo. Detección de incompletas: `running` con `started_at` antiguo + heartbeat.
