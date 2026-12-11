# 10 — Informe final Fase 3

## Resumen ejecutivo
Diseño completo del BI sobre infraestructura existente: ERD (existente + `processing_runs` propuesto), matriz (reutilizar todo salvo crear runs y reservar ranking), 5 Queries con contratos, `BiFilterDTO` (convención `ReportFilterDTO`), RBAC con roles reales, alternativas de llamadas sin decisión. Lado llamadas sigue bloqueado por falta de datos. **Veredicto: APTO CON BLOQUEOS.**

## Decisiones / persistencia / contratos / procesamiento / seguridad / llamadas
Ver `09` (ADR-0032–0036 + trazabilidad), `02` (matriz), `03`+`04` (Queries+DTO), `05` (runs: estados, idempotencia, ventana 48–72 h propuesta), `06` (5 permisos `bi.*`, export reutilizado, scope histórico por fecha), `07` (A/B/C sin elegir).

## Riesgos
- **Críticos:** ingesta de llamadas vacía (bloquea BI-FUN-003 y métricas §6.2); `fact_absence` delete+insert.
- **Altos:** agregados `avg()` simple heredados (Fase 4 los corrige); `duration` realtime=0 exige deltas (regla documentada).
- **Medios:** update parcial `fact_agent_interval`; `conformance` con login como programado; 1 día de datos.
- **Bajos:** `reason_code` con encoding mixto; sin rol analista.

## Pendientes (id, impacto, evidencia, responsable, fase)
- D-01 unidades duración (alto; cabecera UCCX; Connect; Fase 4) · D-02 catálogo `call_type` (alto; ingesta; Connect; 4) · D-03 transferencias/multi-agente (alto; traza real; Connect; 4) · D-04 corte medianoche (medio; regla negocio; BI; 4) · D-05 backfill histórico (alto; ventana UCCX; datos; 4) · D-06 ventana tardíos 48–72 h (medio; medir; BI; 4) · D-07 rol analista/auditor en BI (bajo; dirección; RBAC; 5) · D-08 alternativa llamadas A/B/C (alto; primera ingesta; arquitectura; 4).

## Recomendación Fase 4 (orden)
1. `analytics_processing_runs` (migración+integración en jobs) — desbloquea trazabilidad.
2. `ReconstructSessions`/`CalculateStateMetrics` como especificación de cálculo sobre facts (verifica HOLD/RESERVED, gaps, LOGOUT) + corrección agregados ponderados + `availability`/`notReadyRate` + `AbandonRate` etiquetado.
3. Q4+Q1 lado estados (único con datos). Fuera de alcance: hechos de llamadas, AHT/skill/abandono, ranking (Fase 6), cualquier cambio en `Shared/Metrics` sin análisis de impacto.
