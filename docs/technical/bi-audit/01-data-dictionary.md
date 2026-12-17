# 01 — Diccionario estructural de Fuente A y B

Evidencia: migraciones + modelos + actions. Consultas SELECT 2026-12-10.

## Fuente A — `agent_state_transitions`
Migración `database/migrations/2026_04_23_092932_*.php:16-28`. Modelo `ConnectModule/Models/AgentStateTransition.php:11`.

| Campo | Tipo real | Nullable | Unidad | Significado | Evidencia |
|---|---|---|---|---|---|
| id | bigint PK | no | — | surrogate | migración L17 |
| agent_login_id | varchar, index | no (0 nulos/4789) | — | login Cisco = `externalId`/Finesse userId; 1:1 con employee en muestra (102 logins/102 emps, 0 multi-login) | migración L18; query map |
| employee_id | FK employees nullable, nullOnDelete, idx(employee,transition_time) | sí (0 nulos en muestra) | — | empleado OPSIS resuelto por `EmployeeLookupRepository::resolve` | migración L19; modelo L28 |
| transition_time | timestamp (sin tz), index | no (0 nulos) | — | **momento del poll**, no necesariamente del cambio real. Polling ~5–6 s (gaps vimoran: 5,6,6,5…) | migración L20; `logStateTransition` L322; query gaps |
| agent_state | varchar | no | — | estado observado en el poll: TALKING/READY/NOT_READY/WORK/LOGOUT/RESERVED (muestra; sin HOLD) | query by_state |
| reason_code | varchar nullable | sí (4440/4789 NULL) | — | motivo Finesse; solo NOT_READY/LOGOUT lo traen | query reasons |
| duration | unsigned int default 0 | no (0 nulos, 100% = 0, min=max=avg=0) | **desconocida / no poblada por realtime** | CSV la trae (`ImportUccxTransitionsAction.php:97` cast int sin unidad documentada); realtime la fija a 0 (`SyncFinesseAgentStatesAction.php:331`) | migración L23; queries dur |
| created_at/updated_at | timestamps | — | — | procesamiento, no evento | migración L24 |

Dedup: `unique(agent_login_id, transition_time, agent_state)` — 0 duplicados en muestra. Clave natural = ese trío.

## Fuente B — `agent_call_performance`
Migración `database/migrations/2026_04_23_092823_*.php:17-41`. Modelo `ConnectModule/Models/AgentCallPerformance.php:13`. **Tabla vacía (0 filas)**: semántica solo por código.

| Campo | Tipo real | Nullable | Unidad | Significado | Evidencia |
|---|---|---|---|---|---|
| agent_login_id | varchar index | — | — | login agente | migración L18 |
| employee_id | FK nullable | sí | — | resuelto por lookup | L19 |
| agent_ext | varchar | sí | — | extensión | L20 |
| start_time | timestamp index | no | — | inicio llamada; parte de unique(login,start) | L22, L41 |
| end_time | timestamp | sí | — | fin | L23 |
| total_duration/talk_time/hold_time/work_time | unsigned int default 0 | no | **no documentada** (CSV `duración_de_llamada/tiempo_de_conversación/espera/cierre`, cast `(int)`, `ImportUccxPerformanceAction.php:96-99`; CUIC mapea `wrapup_time→work_time`, `SyncCuicDataAction.php:119`) | duraciones por llamada | L25-28 |
| phone_number/ani | varchar nullable | sí | — | sensibles (PII: no exponer en dashboards, PRD RNF-011) | L30-31 |
| csq_name/call_skill | varchar nullable | sí | — | cola/habilidad; pueden venir nulas → "no clasificado" | L33-34 |
| call_type | varchar nullable | sí | — | Answered/Abandoned/Missed según PRD; catálogo real pendiente (sin datos) | L35 |
| raw_agent_name | varchar nullable | sí | — | nombre origen Cisco | L37 |

Dedup: `unique(agent_login_id, start_time)`. No confundir con `call_records` (grano IVR/cola `cisco_call_id+sequence_number`, para `QueueDailyMetric`, no para AHT por agente).

## Relación llamadas↔transiciones (claves disponibles)
`agent_login_id` + `employee_id` + ventana temporal (`transition_time` vs `start/end_time`). Sin FK ni call-id común. Ver `05-state-call-relationship.md`.
