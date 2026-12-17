# 05 — Mapa de dependencias

```text
Cisco UCCX/CUIC/Finesse
  ├─ realtime poll (1 min, EnsureRealtimeSyncChainsAction) → agent_state_transitions (duration=0)
  ├─ cuic:sync (5 min, SyncCuicDataAction) → transitions + agent_call_performance
  └─ uccx:auto-import (horario, CSV) → transitions + performance
        │
        ▼
OperationsModule: AggregateIntervalMetricsJob (15 min)
  lee transitions (+preceding) + performance → AgentIntervalMetric / AgentDailyMetric
        │
        ▼
AnalyticsModule: RefreshDataMartJob (horario, wfm-heavy, advisory lock)
  dims (SCD1) + fact_schedule/quality/absence/agent_interval/calls (upsert; absence delete+insert)
  contexto histórico resolveHistoricalContext (assignment.activeAt + TeamMember)
        │
        ▼
AnalyticsModule: CalculateDailyKpisAction (03:30, transaction)
  daily_kpis (employee/team/unit/global)
        │
        ▼
Consumo: KpiDashboard / TrendsDashboard / ComparisonDashboard / DataExplorer (OperationsModule)
  (BI Fase 5 reutilizará este patrón con Queries + BiPolicy scopeFilters)
        ╳
Faltante: analytics_processing_runs (trazabilidad) · ranking_* (Fase 6) · ingesta llamadas (0 filas)
```
Toda lectura histórica cruza `dim_team_id`/`organizational_unit_id` del hecho (fecha del evento), nunca la asignación actual.
