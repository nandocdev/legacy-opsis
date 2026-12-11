# 04 — Semántica de llamadas (`AgentCallPerformance`)

**Advertencia:** tabla vacía (0 filas) en este entorno; también `call_records` (0). Todo lo afirmado es por código, pendiente de evidencia empírica.

## Grano y claves
- Un registro = una llamada gestionada por un agente (`updateOrCreate(login,start_time)`, `ImportUccxPerformanceAction.php:87`; `unique(agent_login_id,start_time)`).
- CSV español: `ID_de_conexión_del_agente`, `hora_de_inicio/fin_de_llamada`, `duración_de_llamada`, `tiempo_de_conversación/espera/cierre`, `número_llamado`, `ani_de_llamada`, `llamada_dirigida_por_csq`, `call_skill`, `call_type`, `nombre_del_agente` (`:83-106`). Unidades **no documentadas** (asumido segundos por cast `(int)`, sin confirmar).
- CUIC mapea `wrapup_time→work_time`, `call_routed_csq→csq_name`, `type_call→call_type` (`SyncCuicDataAction.php:119-137`).

## Preguntas PRD vs evidencia
| Pregunta | Estado |
|---|---|
| ¿Registro = llamada completa? | Sí por diseño (start+end+duraciones), sin verificar |
| `total = talk+hold+work` | No verificable (0 filas); el AHT del motor usa `(talk+hold+wrap)/handled` (`ServiceQualityMetrics.php:83`), no `total_duration` |
| Transferencias / multi-agente | Sin identificador de contacto común en el modelo; riesgo de doble conteo documentado, sin regla |
| `call_type` (Answered/Abandoned/Missed) | Catálogo real pendiente; sin filas no hay valores observados |
| Entrantes vs salientes | Sin campo dirección en el modelo |
| Sin agente / sin CSQ / sin skill | Campos nullable (`csq_name`, `call_skill`); regla "no clasificado" pendiente de implementar |
| PII | `phone_number`, `ani`: acceso restringido (RNF-011), no en dashboards |

## Bloqueo
Sin ingesta UCCX/CUIC no se puede validar nada del §6.2 (AHT, ATT, abandon rate, skill). La ingesta es el prerrequisito de Fase 4 lado llamadas.
