# 05 — Diseño `analytics_processing_runs`

## Campos (propuesta; migración en Fase 4)
`id` ulid PK · `process_type` enum lógico (interval-metrics|datamart|daily-kpis) · `status` (abajo) · `period_from/period_to` date · `started_at/finished_at` timestamps · `duration_ms` bigint nullable · `records_read/created/updated/skipped` int default 0 · `error_count` int · `error_summary` text nullable (sin PII) · `parameters` jsonb (rango, flags) · `parent_run_id` ulid nullable FK propia (reproceso apunta a la original) · `triggered_by` string (scheduler|command|user:email) · `rules_version` string nullable. Unique `(process_type, period_from, period_to)` + unique parcial en `running` para detectar duplicados: `CREATE UNIQUE INDEX … WHERE status='running'`.

## Ciclo de vida
`pending → running → completed | completed_with_warnings | failed`; `cancelled` solo por operador con `bi.reprocess`. Transiciones unidireccionales; `failed` conserva `error_summary`. Incompletas: `running` con `started_at < now()-timeout` + sin heartbeat ⇒ el guardián las marca `failed(stalled)`.

## Idempotencia y concurrencia
Equivalencia = mismo `(process_type, período, rules_version)`. Concurrentes: `WithoutOverlapping` + `pg_advisory_xact_lock` existentes (`RefreshDataMartJob.php:54-68`) + unique parcial (la segunda falla limpio y reutiliza la fila `running`). Reintentos Horizon: el job reanuda sobre su propia fila (no crea otra). Reintento manual = nueva fila hija `parent_run_id` (distingue reproceso intencional de duplicado). Regla: los escritores son upsert/delete+insert deterministas por período, por lo que re-ejecutar nunca duplica (ver §5.5).

## Riesgo `fact_absence` delete+insert
`refreshFactAbsence` borra el rango y reinsert (`:424-426`): un fallo entre delete e insert deja el rango vacío hasta el reintento, y dos ejecuciones concurrentes (si el lock fallara) se pisan. Estrategia: envolver en la transacción del run (ya existe `:66`), registrar `records` antes del delete para rollback lógico, y en Fase 4 migrar a upsert por `(dim_date_id, dim_employee_id, source_exception_id/source_leave_id)`; mientras tanto, el run marca `completed_with_warnings` si el conteo post-insert difiere del pre-delete más allá de tolerancia documentada.

## Ventana de tardíos (propuesta, pendiente de validación)
48–72 h: cada ejecución nocturna reprocesa `[hoy-3, hoy]` solo para fuentes con ingesta tardía (CUIC 5 min, CSV). Detección: `MAX(transition_time/start_time)` por fuente vs último período cerrado; si hay filas nuevas en período cerrado ⇒ run hijo de conciliación. Sin evidencia de volumen tardío no se amplía la ventana.
