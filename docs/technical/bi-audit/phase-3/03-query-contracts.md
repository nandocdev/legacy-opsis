# 03 — Contratos de Queries (especificación, no implementación)

Ubicación objetivo: `app/Modules/AnalyticsModule/Queries/`. Solo lectura; sin Eloquent en Livewire; cálculos complejos delegan a `Shared/Support/Metrics/*` o Actions de Fase 4. Todo filtra por `BiFilterDTO` ya restringido por `BiPolicy::scopeFilters()` (06).

## Q1 — GetExecutiveDashboardQuery (BI-FUN-001)
Entradas: `BiFilterDTO` (sin employeeId; granularity global/team/unit). Salidas: `{kpis:{totalCalls,answeredCalls,ahtSeconds,occupancy,utilization,availability,activeAgents,loginSeconds}, byQueue[], byUnit[], evolution[], comparison:{previous,deltaPct}, dataQuality:{freshness,completeness}, blockedMetrics:[...]}`. Fuentes: `daily_kpis` (+`queue_daily_metrics` para volumen ofrecido). Reglas: comparación con período equivalente anterior de igual longitud; agregados ponderados (tasas por denominador, nunca `avg()` simple — corrige `CalculateDailyKpisAction.php:203-317`); vacíos → `null` + aviso, jamás 0; métricas bloqueadas (skill, transferencias) se listan, no se calculan. Rendimiento: 1 query agregada + caché ejecutivo; paginar `byQueue/byUnit`.
```php
final class GetExecutiveDashboardQuery { public function execute(BiFilterDTO $f): ExecutiveDashboardResult {} }
```
Pruebas: filtros combinados, delta correcto, scope por unidad, freshness visible.

## Q2 — GetAgentPerformanceQuery (BI-FUN-002)
Entradas: `BiFilterDTO` + `employeeId` requerido; exige `bi.agent.detail.view` y pertenencia al alcance (`allowedEmployeeIds`). Salidas: `{employee, orgContext:{team,unit,validFrom}, kpis, stateDistribution, sessions[] {loginId,start,end,duration,status:complete|incomplete,gaps}, evolution[], comparison:{vsTeam,vsGlobal,vsPrevious}}`. Fuentes: `daily_kpis(employee)` + `fact_agent_interval` + sesiones derivadas por rachas/gaps/LOGOUT (Fase 1 `03`; **login≠sesión**). Reglas: contexto org = asignación vigente a cada fecha (`activeAt`+`TeamMember`+snapshot, nunca actual); sesiones incompletas marcadas, no inventadas; PII fuera. Pruebas: cambio de coordinación a mitad de período, sesión incompleta, IDOR (agente fuera de alcance → 403).

## Q3 — GetQueuePerformanceQuery (BI-FUN-003)
Entradas: `BiFilterDTO` (+`queueId` opcional). Salidas: `{queues[]{csqName,totalCalls,answeredCalls,abandonedCalls,ahtSeconds,avgTalk/Hold/Work,participationPct}, unattributed:{noCsq}, blockedMetrics:[skill,transfers,abandonRate]}`. Fuentes: `fact_calls`/`AgentCallPerformance` + `queue_daily_metrics`. Reglas: AHT solo sobre atendidas elegibles; `AbandonRate` PRD `abd/(ans+abd)` con etiqueta explícita (corrige `ServiceQualityMetrics.php:69`); sin CSQ → `no clasificado`; **mientras la ingesta siga vacía la Query devuelve `dataAvailable:false`**, no ceros. Pruebas: CSQ nula, duplicados por unique, denominador 0.

## Q4 — GetStateDistributionQuery (BI-FUN-004)
Entradas: `BiFilterDTO` (+ estados, `reasonCode`). Salidas: `{buckets[]{state,seconds,pct}, byReason[]{reasonCode,seconds} (solo NOT_READY/LOGOUT), sessions, disconnections:{observed,unexpected:null+nota}, timeline[]{from,to,state,sourceId}, quality:{incompleteSessions,gaps}}`. Fuentes: `fact_agent_interval` (+ fuente cruda solo para timeline drill-down autorizado). Reglas: reconstrucción por deltas (ignora `duration`, siempre 0 realtime); RESERVED→ready, HOLD separado (hoy 0), default→not_ready con flag; LOGOUT = evento; desconexión inesperada **no computable** (requiere telemetría) → `null` + nota. Pruebas: mismo timestamp, fuera de orden, cruce medianoche (regla Fase 4), gap 144 s.

## Q5 — GetTemporalAnalysisQuery (BI-FUN-006)
Entradas: `BiFilterDTO` + `interval` (15|30|60|day|week|month). Salidas: `{series[]{bucket,volume,aht,occupancy,availability}, heatmap{rows:hour|dow, metric}, anomalies[]{rule,bucket,value,threshold}}`. Fuentes: `fact_agent_interval` (15 min base; 30/60 por agregación, **sin tabla nueva**). Reglas: comparaciones lunes-vs-lunes y franjas equivalentes; anomalías solo reglas explícitas con umbral configurable (sin ML); TZ America/Panama en buckets. Pruebas: agregación 15→60 exacta, semana parcial, buckets vacíos.
