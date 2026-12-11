# 01 — ERD analítico (existente vs objetivo)

Leyenda: tablas `fact_*/dim_*/daily_kpis/snapshot` = EXISTENTES (ver Fase 2). `analytics_processing_runs` = PROPUESTA (solo diseño, sin migración).

## Modelo existente (Mermaid)

```mermaid
erDiagram
    AGENT_STATE_TRANSITIONS ||--o{ FACT_AGENT_INTERVAL : "alimenta vía AgentIntervalMetric"
    AGENT_CALL_PERFORMANCE ||--o{ FACT_CALLS : "alimenta directo"
    AGENT_STATE_TRANSITIONS {
        bigint id PK
        string agent_login_id "idx, unique(login,time,state)"
        bigint employee_id FK "nullable"
        timestamp transition_time "idx, sin tz"
        string agent_state
        string reason_code "nullable"
        uint duration "siempre 0 realtime"
    }
    AGENT_CALL_PERFORMANCE {
        bigint id PK
        string agent_login_id "unique(login,start)"
        bigint employee_id FK "nullable"
        timestamp start_time "idx"
        timestamp end_time "nullable"
        uint total_duration "unidad no confirmada"
        uint talk_time
        uint hold_time
        uint work_time
        string csq_name "nullable"
        string call_skill "nullable"
        string call_type "nullable"
    }
    FACT_AGENT_INTERVAL {
        bigint id PK
        int dim_date_id "YYYYMMDD, unique(date,interval,emp)"
        int dim_interval_id "slot 1-96, 15 min"
        bigint dim_employee_id
        bigint dim_team_id "nullable, histórico"
        bigint organizational_unit_id "nullable, histórico"
        int talk_seconds
        int hold_seconds
        int ready_seconds
        int not_ready_seconds
        int wrap_seconds
        int calls_handled
        decimal aht_seconds
        decimal occupancy
        decimal utilization
        decimal adherence
    }
    DAILY_KPIS {
        ulid id PK
        date evaluation_date "unique(date,gran,emp,team,ou,queue) NULLS NOT DISTINCT"
        string granularity "employee|team|unit|global + queue"
        bigint dim_employee_id "nullable"
        bigint dim_team_id "nullable"
        bigint organizational_unit_id "nullable"
        bigint dim_queue_id "nullable"
        decimal occupancy
        decimal utilization
        decimal aht_seconds
        int total_calls
    }
    FACT_CALLS {
        bigint id PK
        int dim_date_id
        int dim_interval_id
        bigint dim_employee_id
        bigint source_call_id "unique"
        int talk_seconds
        int hold_seconds
        int wrap_seconds
        int handle_seconds "talk+hold+wrap"
        bool is_handled "siempre true hoy"
        bool is_abandoned "siempre false hoy"
    }
    DIM_EMPLOYEE ||--o{ FACT_AGENT_INTERVAL : "SCD1 foto actual"
    DIM_TEAM ||--o{ FACT_AGENT_INTERVAL : "SCD1"
    DIM_ORGANIZATIONAL_UNIT ||--o{ FACT_AGENT_INTERVAL : "SCD1"
    ANALYTICS_EMPLOYEE_SNAPSHOT ||--o{ FACT_AGENT_INTERVAL : "SCD2 contexto del día"
    FACT_AGENT_INTERVAL ||--o{ DAILY_KPIS : "agrega por día"
    FACT_CALLS ||--o{ DAILY_KPIS : "aht/asa/service-level"
```

## Modelo objetivo (solo añade `analytics_processing_runs`)

```mermaid
erDiagram
    ANALYTICS_PROCESSING_RUNS ||--o{ FACT_AGENT_INTERVAL : "trazabilidad"
    ANALYTICS_PROCESSING_RUNS ||--o{ DAILY_KPIS : "trazabilidad"
    ANALYTICS_PROCESSING_RUNS ||--o{ FACT_CALLS : "trazabilidad"
    ANALYTICS_PROCESSING_RUNS {
        ulid id PK
        string process_type "datamart|daily-kpis|interval-metrics"
        string status "pending|running|completed|completed_with_warnings|failed|cancelled"
        date period_from
        date period_to
        timestamp started_at
        timestamp finished_at "nullable"
        bigint duration_ms "nullable"
        int records_read
        int records_created
        int records_updated
        int records_skipped
        int error_count
        text error_summary "nullable, sin PII"
        jsonb parameters "nullable"
        ulid parent_run_id_FK "nullable, reproceso"
        string triggered_by "scheduler|user:email|command"
        string rules_version "nullable"
    }
```

## Notas de granularidad y claves
- `fact_agent_interval`: 15 min, slot `floor(min/15)+1`, upsert con update parcial (`RefreshDataMartJob.php:539-544`) — Fase 4 debe ampliar update-fields o justificar.
- `daily_kpis`: 4 granularidades + queue; `NULLS NOT DISTINCT` (`2026_11_29…:55`); consumers `KpiDashboard.php:53`, `TrendsDashboard.php:26`, `ComparisonDashboard.php:200`.
- Dims SCD1 (foto actual vía `currentOrganizationalAssignment`); historia real en `dim_team_id`/`organizational_unit_id` del hecho (`resolveHistoricalContext :553-580`) + snapshot SCD2. Nunca reconstruir historia desde dims.
- Fechas de hecho (`dim_date_id`, `evaluation_date`, America/Panama) ≠ fechas de procesamiento (`created_at`, `started_at`).
- Fuentes Cisco conservan PII y detalle; el Data Mart solo guarda segundos/conteos (RNF-011).
