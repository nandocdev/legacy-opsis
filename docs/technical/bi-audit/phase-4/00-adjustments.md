# Fase 4 — Addendum 00: ajustes obligatorios al plan

Aprobados antes de generar código. Resuelven las 4 observaciones sin alterar Fases 1–3 (cerradas).

## A1 — Restricciones de `analytics_processing_runs` (corrige §05)
- **Sin unique total** en `(process_type, period_from, period_to)`: el historial se conserva (múltiples runs por período).
- Índice **normal** `(process_type, period_from, period_to)` para consulta de historial.
- Índice **único parcial** `(process_type, period_from, period_to) WHERE status='running'`: impide dos ejecuciones simultáneas del mismo proceso y período.
- `id` (ULID) = identificador independiente de ejecución; `parent_run_id` FK propia → reproceso.
- Migración usa `DB::statement` para el parcial (patrón `2026_11_29_000010_…:48-55`).

## A2 — Propiedad del ciclo de vida
- `RefreshDataMartJob`: propietario del run principal (`process_type=datamart`).
- `CalculateDailyKpisAction::execute(date, ?AnalyticsProcessingRun $run = null)`: con run recibido registra su resultado secundario en él (contadores/etapas); sin run crea el propio (`process_type=daily-kpis`, `triggered_by` scheduler|command|user).
- Comando standalone: crea su propio run. Prohibidas ejecuciones anidadas con estados contradictorios.

## A3 — Ocupación: procedencia y publicación
- T/H/W provienen de **estados** (`AgentIntervalMetric`/`fact_agent_interval`), no de llamadas (vacías). Documentar en cada resultado: numerador, denominador, población.
- Sin ceros artificiales: `ready_seconds = 0` o componentes ausentes ⇒ `null` + flag de calidad, no 0.
- Diferenciadas: Occupancy `(T+H+W)/Ready`, CallOccupancy `(T+H)/Ready`, Utilization `Productive/Login`. Solo Occupancy con componentes verificados se publica como oficial.

## A4 — `fact_absence`: de delete+insert a sincronización controlada
- Upsert por `(dim_date_id, dim_employee_id, source_exception_id, source_leave_id)` + borrado controlado de obsoletos (en rango y con source ausente del batch), todo en la transacción del run.
- Pre-count/post-count con tolerancia documentada → `completed_with_warnings` si difiere.
- Tests obligatorios: obsoletos eliminados, fallo intermedio sin pérdida, reproceso concurrente (segundo `running` rechazado por unique parcial).

## Fe de erratas — inventario Etapa 0
Son **10** archivos nuevos de producción (1 migración, 1 modelo, 3 Actions, 3 DTOs, 2 Queries), no 9.
