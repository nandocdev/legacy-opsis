# 08 — Reporte de calidad de datos (solo lectura, 2026-12-10)

## Cobertura
| Fuente | Filas | Rango | Observación |
|---|---|---|---|
| `agent_state_transitions` | 4789 | 2026-09-29→2026-12-01 (4773 el 12-01, 86 logins) | única fuente con datos |
| `agent_call_performance` | 0 | — | **vacía** |
| `call_records` | 0 | — | vacía |
| `agent_interval_metrics` / `agent_daily_metrics` / `daily_kpis` / `queue_daily_metrics` | 0 | — | vacías (sin pipeline corrido) |

## Fuente A (4789 eventos)
- Nulos: `employee_id` 0, `agent_login_id` 0, `transition_time` 0, `duration` NULL 0 / negativos 0. `reason_code` NULL 4440 (esperable: solo NOT_READY/LOGOUT lo traen).
- Duplicados clave natural: 0. Estados: 6 distintos (TALKING 2316, READY 1959, NOT_READY 247, WORK 130, LOGOUT 109, RESERVED 28). **HOLD: 0 filas.**
- `duration`: 100% = 0 (min=max=avg=0) — no es medida, es placeholder del poller.
- Polling: deltas modales 5–6 s; 1 gap de 144 s (`vimoran` 21:15:05→21:17:29) = hueco de ingesta.
- Sesiones: cierres LOGOUT 109 vs 102 logins; varios logins terminan en READY/NOT_READY (incompletas).
- PII: sin teléfonos en esta tabla. `reason_code` con tildes y mayúsculas mixtas (`RETROALIMENTACIóN`, `GESTIóN…`) — normalizar en Fase 2.

## Lado llamadas / agregados
Sin filas no hay métricas de nulidad, duplicidad ni atípicos. Calidad pendiente a la primera ingesta.
