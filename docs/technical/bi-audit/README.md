# Auditoría Semántica BI — README

**Proyecto:** HorariosWFM / OPSIS — BI Contact Center, Fase 1
**Rama:** `feature/BI-analytics-core` | **Fecha:** 2026-12-10
**Alcance:** solo lectura y documentación. Sin cambios de código, migraciones ni datos.

## Fuentes analizadas
- `app/Modules/ConnectModule/Models/AgentStateTransition.php` + `database/migrations/2026_04_23_092932_create_agent_state_transitions_table.php`
- `app/Modules/ConnectModule/Models/AgentCallPerformance.php` + `database/migrations/2026_04_23_092823_create_agent_call_performance_table.php`
- Escritores: `SyncFinesseAgentStatesAction.php:314`, `SyncCuicDataAction.php:82`, `ImportUccxTransitionsAction.php:82`, `ImportUccxPerformanceAction.php:81`
- Consumidores: `GenerateAgentIntervalMetricsAction.php:24`, `CalculateDailyKpisAction.php:25`, `RefreshDataMartJob.php:33`, `EloquentReportDataRepository.php`
- Métricas: `app/Shared/Support/Metrics/{RealtimeMetrics,ServiceQualityMetrics,CapacityMetrics}.php`
- Org: `EmployeeOrganizationalAssignment.php:16`, `TeamMember.php:20`, `EmployeeSnapshot.php:16`, `SyncEmployeeSnapshotListener.php`

## Metodología
Inspección directa de modelos/migraciones/actions + consultas SELECT de solo lectura contra PostgreSQL (app.timezone `America/Panama`).

## Estado de entregables
| # | Doc | Estado |
|---|-----|--------|
| 01 | Diccionario de datos | OK (estructural completo; unidad duración pendiente) |
| 02 | Catálogo de estados | OK (6 estados observados; HOLD ausente en datos) |
| 03 | Sesiones | OK (polling ~6s, duration=0, reconstrucción por deltas) |
| 04 | Semántica llamadas | Parcial (código sí, datos no: `agent_call_performance` vacía) |
| 05 | Relación estados-llamadas | OK como diseño; no verificable sin datos de llamadas |
| 06 | Atribución organizacional | OK (regla activeAt + snapshot) |
| 07 | Tiempo y zona horaria | OK parcial (app TZ sí, unidad duración no) |
| 08 | Calidad de datos | OK (solo Fuente A con datos; resto vacías) |
| 09 | KPIs existentes | OK (matriz validado/pendiente/incorrecto) |
| 10 | Conciliación Cisco/CUIC | Pendiente (sin reportes de referencia) |
| 11 | Decisiones abiertas | OK (15 preguntas con estado) |
| 12 | Informe final | OK — veredicto: **APTO CON BLOQUEOS** |

## Limitaciones
- Solo 1 día útil con volumen (2026-12-01: 4773/4789 eventos, 86 logins). Sep/Oct/Nov testimoniales (16 eventos).
- `agent_call_performance`, `call_records`, `agent_interval_metrics`, `agent_daily_metrics`, `daily_kpis`, `queue_daily_metrics`: **0 filas**. Lado llamadas sin evidencia empírica.
- Sin reportes Cisco/CUIC de referencia: conciliación §10 pendiente.
- `duration` = 0 en el 100% de la muestra (fuente realtime por polling).

## Conclusión principal
El lado estados **sí permite** reconstruir sesiones y tiempos por deltas entre polls (intervalo modal 5–6 s, mapa en `GenerateAgentIntervalMetricsAction.php:182`). El lado llamadas **está bloqueado** hasta disponer de ingesta UCCX/CUIC real. Ver `12-phase-1-final-report.md`.
