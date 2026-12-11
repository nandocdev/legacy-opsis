# 01 — Inventario de persistencia (estados + agregados)

## 1. `fact_agent_interval` — hecho intradía por agente
- **Migración:** `..._000016_create_data_mart_fact_tables.php:96` (columnas) + `..._000010_..._dim_OU...:51` (unique).
- **Modelo:** ninguno (acceso vía `DB::table`, `RefreshDataMartJob.php:539`).
- **Grano:** 1 fila = agente × intervalo 15 min × día. `dim_date_id` int YYYYMMDD, `dim_interval_id` slot 1–96 (`slot=floor(min/15)+1`, `:511-513`).
- **Columnas:** talk/hold/ready/not_ready/wrap_seconds, calls_handled, aht/occupancy/utilization/adherence (heredados de `AgentIntervalMetric`, no recalculados aquí).
- **Origen:** `AgentIntervalMetric` (`whereBetween interval_start`, chunk 100, `:501-502`) con contexto histórico `resolveHistoricalContext` (`:516`, team+OU por fecha).
- **Upsert:** `upsert(uniqueBy=[dim_date_id,dim_interval_id,dim_employee_id])`, update solo `[dim_team_id, organizational_unit_id, talk_seconds, hold_seconds, calls_handled, occupancy]` (`:539-544`) — **incompleto**: ready/not_ready/wrap/aht/utilization/adherence no se actualizan en conflicto. Riesgo de divergencia si se reprocesa con métricas corregidas. Unique respaldado por índice `fact_agent_interval_date_interval_emp_unique`.
- **Cobertura actual:** 0 filas (pipeline nunca corrió con datos o fuente vacía). Reprocesable por rango `[start,end]` (constructor `:46-51`, default ayer→hoy).

## 2. `daily_kpis` — consolidado diario
- **Migración:** `..._000017_:13` + alters (`..._000018` productivity/conformance/acw, `..._000019` fcr/transfer) + OU (`..._000010_:55`).
- **Modelo:** `Models/DailyKpi.php:11` (BaseModel ULID).
- **Grano:** 1 fila = fecha × granularidad (employee/team/unit/global, comentario `:16` + OU extendida). Unique `(evaluation_date, granularity, dim_employee_id, dim_team_id, organizational_unit_id, dim_queue_id) NULLS NOT DISTINCT` (`..._000010_:55`).
- **Columnas:** occupancy/utilization/productivity/conformance/adherence, aht/acw/asa, service_level, shrinkage, forecast_accuracy, quality_score, fcr, transfer_rate (**siempre null**, `CalculateDailyKpisAction.php:422-425`), totales talk/hold/wrap/ready/not_ready/login/scheduled, metadata.
- **Escritor:** `CalculateDailyKpisAction::execute(date)` con `DB::transaction` (`:32`), 4 `updateOrCreate` (employee `:160`, team `:216`, unit `:261`, global `:322`). Lee `AgentIntervalMetric` + `AgentDailyMetric` + `CallRecord` + `Evaluation` + shrinkage/forecast.
- **Consumidores actuales:** `OperationsModule/Livewire/KpiDashboard.php:53-82` (global/employee del día), `TrendsDashboard.php:26` + blade `:37` (global), `ComparisonDashboard.php:200,321` (team). Lectura directa por fecha+granularidad — patrón que BI debe reutilizar.
- **Cobertura:** 0 filas. Comando `analytics:calculate-daily-kpis {--date,--from,--to}` + schedule diario 03:30 tras DataMart (`routes/console.php:76-81`).

## 3. Dimensiones
- `dim_employee/team/department/queue/shift/skill` (upsert por `*_id`, chunk 100, `refreshDimensions :82-242`). **SCD1**: foto actual (`currentOrganizationalAssignment`, `team`), sin historia — el contexto histórico vive en cada fact (`dim_team_id`, `organizational_unit_id` por fecha, `resolveHistoricalContext :553-580`) + `analytics_employee_snapshot` SCD2.
- `dim_organizational_unit` (árbol vía `OrganizationalStructureQueryInterface::getTree`, `:105`), `dim_date`/`dim_interval` (vistas sobre calendar/time_interval).
- `analytics_employee_snapshot`: 65 filas (44 vigentes); listener sincrónico transaccional (`SyncEmployeeSnapshotListener.php:22-29`, rollback conjunto). SCD2 por eventos de asignación.

## 4. Hechos relacionados (no estados, contexto)
- `fact_calls`: grano llamada (1 fila por `AgentCallPerformance.id`), `source_call_id` unique, `handle=talk+hold+wrap`, `is_handled=true/is_abandoned=false` fijos (`:263-291`) — **no modela abandonadas**; `dim_queue_id=null` siempre. Vacía.
- `fact_schedule`: 96 slots/día × asignación publicada (`:302-379`), delete+upsert por rango; `is_off` por solape. Requiere `WeeklySchedule published`.
- `fact_quality/absence`: por evaluación/excepción+leave; absence hace `delete` del rango + `insert` (`:424-426`) — **no idempotente ante fallos parciales** (ver 03).
- `fact_forecast/staffing`: migraciones existen pero `RefreshDataMartJob` **no los toca** (solo `CalculateStaffingRequirementsAction`/`GenerateForecastAction`).

## 5. Índices y claves
- Fuente: `agent_state_transitions`: idx login, transition_time, (employee,time); unique(login,time,state). `agent_call_performance`: idx login, start_time, (employee,start); unique(login,start). Suficientes para extracción por rango.
- Analítica: uniques citados + idx date/granularity/employee/team. Sin índices por `reason_code`/`agent_state` (filtros de estado harían seq scan en volumen; proponer en Fase 3 si se consulta la fuente en vivo — los dashboards deben leer facts, no la fuente).
