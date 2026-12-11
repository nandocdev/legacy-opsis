# 02 — Catálogo de estados del agente

Muestra: 4789 eventos (2026-09-29→2026-12-01; 4773 el 2026-12-01, 86 logins). Fuente realtime = **polling Finesse cada ~5–6 s**, no eventos puros: el mismo estado se repite (`gaflores`: TALKING×4 → WORK → READY×3 → RESERVED → TALKING…).

| Estado observado | n | Categoría | Productivo | Disponible | Conectado | Interpretación | Evidencia |
|---|---|---|---|---|---|---|---|
| TALKING | 2316 | conversación | sí | no (atiende) | sí | en llamada | `GenerateAgentIntervalMetricsAction.php:185` → talk |
| READY | 1959 | disponible | no | sí | sí | listo para recibir | `:187` → ready |
| NOT_READY | 247 | no disponible | no | no | sí | pausa/aux, con reason (BIOPAUSA 167, RETROALIMENTACIÓN 52, AGENT LOGON 25, etc.) | `:188` → not_ready; query reasons |
| WORK | 130 | trabajo posterior | sí | no | sí | wrap-up/ACW | `:189` → wrap |
| LOGOUT | 109 | cierre sesión | no | no | no | fin de sesión (evento; duration=0) | query; `:322` firstOrCreate |
| RESERVED | 28 | reservado | no | no | sí | llamada asignada, pre-TALKING; el motor lo cuenta como ready (`READY,RESERVED→ready`) | `:187` |
| HOLD | 0 | — | — | — | — | **ausente en datos** aunque el motor lo mapea (`HOLD→hold`, `:186`) y el PRD lo exige | query by_state; gap Fase 2 |
| LOGIN/LOGON | 0 como estado | — | — | — | — | no hay evento de inicio; `AGENT LOGON` aparece como reason de NOT_READY (25) | query reasons |
| default (desconocido) | 0 | — | — | — | — | el motor lo colapsa a `not_ready` (`:190`) — riesgo de clasificación silenciosa | código |

`reason_code`: 4440/4789 NULL. Con motivo: BIOPAUSA, CONNECTION FAILURE (60, en LOGOUT), RETROALIMENTACIÓN, AGENT INITIATED (41, LOGOUT), AGENT LOGON, GESTIÓN OPERATIVA CONTROLADA, SUPERVISOR INITIATED, INCIDENCIA EXCEPCIONAL.

## Naturaleza de los datos
1. **Polling periódico**, no stream de transiciones: `duration` siempre 0 (`SyncFinesseAgentStatesAction.php:331`); la duración real se deriva de `lead(transition_time)-transition_time`.
2. `transition_time` = instante del poll. Gaps modales 5–6 s; un gap de 144 s en `vimoran` 21:15:05→21:17:29 indica hueco de ingesta, no inactividad probada.
3. CSV histórico (`ImportUccxTransitionsAction.php:97`) sí trae `duration` (unidad sin documentar) — convive con realtime duration=0. El motor actual **ignora `duration`** y reconstruye por deltas (`calculateStateDurations`, `:116-157`), lo cual es lo correcto para esta fuente.
4. Estados consecutivos distintos = transición real; mismo estado repetido = permanencia (no duplicado; el unique incluye `agent_state` y hay 0 duplicados).
