# 03 — Análisis de sesiones (`agent_login_id`)

## Unicidad y ciclo de vida
- 102 `agent_login_id` ↔ 102 `employee_id`, relación 1:1 en muestra, 0 empleados multi-login.
- `agent_login_id` es el username (ej. `gaflores`, `vimoran`), **estable en el tiempo**, no un id de sesión efímero: el mismo login reaparece varios días (2026-09-29, 11-30, 12-01). No identifica una sesión única; identifica al agente en Cisco.
- **No hay evento de LOGIN.** La primera fila de una serie (`vimoran` 21:15:05 TALKING) ya es estado operativo. Inicio = primer poll observado (cota inferior, no hora real de logon).
- Cierre = fila LOGOUT (109 eventos). Último estado por login: mezcla de LOGOUT (sesión cerrada) y READY/NOT_READY (sesión **incompleta**: ej. `aigraell` 284 eventos termina READY 21:53:20; `antejada` termina NOT_READY).

## Reconstrucción viable (sin código nuevo, regla documentada)
`sesión_lógica = racha de polls del mismo login separada por gaps > umbral (p.ej. 15 min) o por LOGOUT`.
Duración de cada poll = `min(siguiente_ts) - ts` (misma lógica que `calculateStateDurations`, `GenerateAgentIntervalMetricsAction.php:116-157`, que además arrastra el estado precedente `:159-180`).
- Sesiones que atraviesan medianoche: 0 casos en muestra (`nearMidnight=0`); el motor de intervalos ya soporta solape (`calculateScheduledSeconds`, `:94-114`), pero la regla de corte por día está pendiente de definir (Fase 2).
- Eventos fuera de orden: no observados (secuencias monótonas); el unique `(login,time,state)` rechazaría inserto duplicado exacto.

## Escenarios PRD
- **A completa** (…READY→LOGOUT): reconstruible; Login Time = último_ts − primer_ts de la racha. Ej. logins terminados en LOGOUT (`aarchibold`, `anbethancourt`…).
- **B incompleta** (sin LOGOUT): marcar `quality_status=incompleta`, cerrar por corte (fin de ventana o gap>umbral), no asumir duración. Casos reales: `aigraell`, `conavarro`, `danitbatista` terminan READY.
- **C reconexión** (LOGOUT→polls→LOGOUT): LOGOUT parte la racha en dos sesiones. Observado a nivel día (mismo login varios días), no intradía en la muestra.
- **D medianoche**: sin evidencia; definir: atribuir al día de inicio o partir a las 00:00 (decisión 10 pendiente).

## Incertidumbres
Inicio real (pre-poll) y fin real (post-último poll) tienen error de ±1 intervalo de polling. Gaps largos (144 s) no distinguen caída de ingesta de inactividad.
