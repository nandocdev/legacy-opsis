# 05 — Relación estados ↔ llamadas

## Claves de unión disponibles
`agent_login_id` + `employee_id` + solape temporal (`transition_time` ∈ `[start_time,end_time]`). No hay FK ni call-id compartido entre `agent_state_transitions` y `agent_call_performance`. `agent_ext` solo existe en llamadas.

## Confiabilidad
- **Confiable:** pertenencia (mismo agente, llamada dentro de racha de sesión).
- **Aproximación:** atribución fina (qué segundos TALKING corresponden a qué llamada). Las diferencias de reloj entre Finesse-polling y UCCX no están medidas.
- El consumidor actual ya cruza ambas: `calculateStateDurations` (estados) + `calculateCallMetrics` (`performanceRepo->getCallRecordsInInterval`, `GenerateAgentIntervalMetricsAction.php:201-203`) por `employee_id` y ventana.

## Limitaciones documentadas (no verificables sin datos de llamadas)
Llamadas sin transición (gap de polling), transiciones TALKING sin llamada (o viceversa), solapes, mismo contacto multi-agente, duplicados por reingesta (los uniques los contienen: 0 dupes en estados).

## Regla
Toda métrica que mezcle ambas fuentes (ocupación vs AHT, KPI-007 vs KPI-024) debe declarar su fuente de referencia temporal y tolerar divergencia; no forzar igualdad `talk_estados = talk_llamadas`.
