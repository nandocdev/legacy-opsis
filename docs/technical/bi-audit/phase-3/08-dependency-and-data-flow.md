# 08 — Dependencias y flujo de datos

```mermaid
flowchart LR
    CISCO["Cisco UCCX / CUIC / Finesse"] --> CONN["ConnectModule<br/>fuentes inmutables"]
    CONN --> OPS["OperationsModule<br/>AggregateIntervalMetricsJob 15min<br/>calculate-daily-metrics 01:00"]
    OPS --> DM["AnalyticsModule<br/>RefreshDataMartJob horario<br/>wfm-heavy + advisory lock"]
    DM --> KPI["CalculateDailyKpisAction 03:30<br/>daily_kpis"]
    KPI --> Q["Queries BI (Fase 4)<br/>Executive/Agent/Queue/State/Temporal"]
    Q --> UI["Livewire /bi/* + Flux (Fase 5)"]
    Q --> REP["ReportingModule<br/>export con filtersSignature"]
    RUN["analytics_processing_runs (propuesto)"] -. trazabilidad .-> DM
    RUN -. trazabilidad .-> KPI
    QC["DetectDataQualityAction (Fase 4)<br/>10 controles §5.7.2"] -. calidad .-> DM
    REPRO["bi.reprocess → run hijo (Fase 4)"] -. reproceso .-> DM
```

Productores: realtime (1 min), `cuic:sync` (5 min), `uccx:auto-import` (horario). Programados: `console.php:60-107`. Reproceso: runs hijos idempotentes (05). Calidad: pendiente de implementar; hoy solo logs. Excepción conocida: `fact_absence` delete+insert (riesgo documentado en 05).
