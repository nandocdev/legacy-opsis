# 11 — Decisiones abiertas (15)

1. **Unidad de duraciones** — Pendiente. Evidencia: `unsignedInteger` + cast `(int)`, 100% ceros en realtime. Riesgo: KPIs ×1000 si son ms. Necesario: cabecera UCCX / doc CUIC.
2. **Semántica de cada estado** — Parcial (mapa motor `…:182-191` + 6 estados observados; HOLD sin datos; default→not_ready silencioso). Riesgo: HOLD/RESERVED mal clasificados.
3. **`agent_login_id` ¿sesión única?** — Respondida: **no**, es login estable 1:1 con employee; la sesión se deriva por rachas/gaps/LOGOUT.
4. **Dedup llamadas** — Pendiente de datos. Clave diseñada `(login,start_time)`. Riesgo: transferencias duplicadas.
5. **Transferencias** — Pendiente. Sin call-id común. Necesario: traza UCCX de una transferencia real.
6. **¿Talk/Hold/Work excluyentes?** — Parcial: el motor los trata excluyentes por deltas; igualdad `total=talk+hold+work` sin verificar (0 llamadas).
7. **¿LOGOUT evento o duración?** — Respondida: **evento** (duration=0, parte rachas).
8. **Catálogo `call_type`** — Pendiente (tabla vacía).
9. **Multi-agente** — Pendiente de datos.
10. **Medianoche** — Pendiente de regla (0 casos). Propuesta: corte a las 00:00 o atribución al día de inicio.
11. **Fuente oficial historial org** — Respondida: `activeAt` + `TeamMember` + snapshot (06).
12. **Histórico disponible** — 1 día útil (2026-12-01); resto vacío. Necesario: ventana de backfill UCCX.
13. **Ventana tardíos** — Pendiente (propuesta Fase 2: 48–72 h + reproceso idempotente).
14. **¿Qué KPIs son calculables hoy?** — Solo lado estados (tiempos, ocupación/utilización tras corregir, sesiones, desconexiones observadas). Lado llamadas bloqueado.
15. **¿Qué requiere nuevas fuentes?** — Ingesta `agent_call_performance` (UCCX/CUIC), horarios reales para adherencia/conformance, QA/CSAT/FCR fuera de v1.

## Actualización Fase 2 (2026-12-10, inventario sin cambios de código)
- Q3/Q7/Q11 confirmadas por el pipeline (`RefreshDataMartJob.php:553 resolveHistoricalContext`, `SyncEmployeeSnapshotListener.php:22`).
- Q13 propuesta: ventana 48–72 h + `analytics_processing_runs` con fila hija por reproceso (diseño Fase 3, creación Fase 4). `processing_runs` hoy inexistente (grep 0 en `app/`).
- `fact_agent_interval`: reutilizar; observar upsert con update parcial (`RefreshDataMartJob.php:539-544`) y `fact_absence` delete+insert (`:424`) antes del motor.
- Llamadas: sin filas en `agent_call_performance`/`call_records`; alternativas A/B/C en `phase-2/04-calls-design.md`, sin decisión.
- Veredicto Fase 2: APTO para Fase 3 (diseño) con bloqueos heredados del lado llamadas.
