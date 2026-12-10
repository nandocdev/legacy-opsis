# 09 — Auditoría de KPIs existentes

Leyenda: ✅ estructural+semántico con datos · 🟡 parcial · ❌ incorrecto vs PRD · ⛔ no calculable aquí.

| KPI PRD | Fórmula actual | Fuente | Estado |
|---|---|---|---|
| KPI-001 Login Time | `totalLogged` o `login_seconds` legacy (`CalculateDailyKpisAction.php:117,158`) | intervalos / daily | 🟡 suma estados, no sesiones reconstruidas |
| KPI-002..006 Ready/Talk/Hold/Work/NotReady | sumas por intervalo → `daily_kpis.total_*` (`:111-116,185-190`) | estados | 🟡 HOLD siempre 0 con estos datos |
| KPI-007 Ocupación | hereda `avg(interval.occupancy)` (`:119`); helper usa `(logged-aux)` (`RealtimeMetrics.php:21`) ≠ PRD `(T+H+W)/Ready` | estados | ❌ denominador no PRD |
| KPI-008 CallOccupancy | inexistente | — | ⛔ |
| KPI-009 Utilización | hereda avg (`:120`); helper `productive/scheduled` (`RealtimeMetrics.php:50`) | estados+turno | 🟡 validar |
| KPI-010 Availability | helper huérfano `availabilityRatio` (`:243`, sin callers) | — | ⛔ activar |
| KPI-011 NotReadyRate | derivable, no calculado | — | ⛔ |
| KPI-012/013/014 transiciones/sesión/desconexiones | inexistentes | — | ⛔ |
| KPI-020..023 volumen | offered/handled/abandoned por cola e intervalo (repo `volume*`) | `queue_daily_metrics`/`call_records` | 🟡 `missed` sin separar; tablas vacías aquí |
| KPI-024 AHT (+025-028) | `(talk+hold+wrap)/handled` (`ServiceQualityMetrics.php:83` + `ahtComponents`) usado en Action y repo | llamadas | ✅ fórmula; ⛔ sin datos que la alimenten |
| KPI-029/030 calls-per-hour/day | inexistentes | — | ⛔ triviales desde `daily_kpis` en Fase 4 |
| KPI-031 Abandon | `abandoned/offered` (`:69`) vs PRD `abd/(ans+abd)` | llamadas | ❌ corregir denominador + etiqueta |
| KPI-032/033 queue/skill | cola sí; skill ⛔ | llamadas | 🟡 |
| KPI-040/041 productividad | `productive/connected` (`RealtimeMetrics.php:41`) guardado (`:126`) | estados | 🟡 falta variante llamadas/hora |
| KPI-043/044 variación/consistencia | inexistentes | — | ⛔ |
| KPI-045 coordinación | `teamPerformance` + agregados con `avg()` simple (`:196,255,300`) | daily | ❌ sesgo equipos desiguales → ponderar (Fase 4) |
| Extras (SL/ASA/FCR/adherencia/calidad) | SL por empleado umbral 20 s, ASA `avg(queue_time)`, FCR 7 d, `transfer_rate=NULL`, `conformance` con login como programado | varios | 🟡 prematuros / con supuestos; revisar en Fase 4 |

Consumidores: dashboards inexistentes; reportes `ReportingModule` (lectura en vivo, sin `daily_kpis`); `RefreshDataMartJob` (facts). No tocar `Shared/Metrics` sin análisis de impacto (plan §4.3).
