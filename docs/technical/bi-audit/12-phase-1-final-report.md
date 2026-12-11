# 12 — Informe final Fase 1

## 1. Resumen ejecutivo
Fuente A (estados) **apta con reglas explícitas**: polling Finesse ~6 s, `duration=0`, 6 estados, reconstrucción por deltas validada por el motor actual. Fuente B (llamadas) **sin datos** (0 filas) y agregados vacíos: todo el §6.2 del PRD está bloqueado hasta la ingesta. Veredicto: **APTO CON BLOQUEOS** para Fase 2 (persistencia lado estados + trazabilidad; lado llamadas solo diseño).

## 2-3. Alcance y estructuras inspeccionadas
10 actividades (§5–14 del prompt). Archivos: modelos/migraciones/actions listados en README + `01–11`. DB: 4789 transiciones, 102 logins, 2026-12-01 como único día útil.

## 4-8. Hallazgos
- Diccionario (01): tipos/índices/uniques confirmados; unidades pendientes.
- Estados (02): TALKING/READY/NOT_READY/WORK/LOGOUT/RESERVED; HOLD ausente; default→not_ready.
- Sesiones (03): login≠sesión; rachas por gaps/LOGOUT; escenarios A–D resueltos como reglas.
- Llamadas (04): diseño por código, sin evidencia; `total=talk+hold+work` sin verificar.
- Cruce (05): unión solo por agente+ventana; declarar tolerancias.

## 9-12. Org, tiempo, calidad, KPIs, conciliación
Atribución por `activeAt`+snapshot (06). TZ America/Panama, precisión 1 s (07). Calidad: A con datos, B y agregados vacíos (08). KPIs: AHT/productividad OK como fórmula; ocupación/abandono/agregados a corregir; 12 KPIs no calculables hoy (09). Conciliación pendiente sin reportes Cisco (10).

## 13-15. Riesgos / confirmadas / pendientes
Riesgos: unidad duración, HOLD invisible, transferencias, agregados con `avg()`, `conformance` con login como programado, polling vs evento. Confirmadas: login≠sesión, LOGOUT evento, polling 6 s, duration realtime=0, regla org. Pendientes: 1,4,5,8,9,10,12,13 de `11-open-decisions.md`.

## 16. Limitaciones
1 día útil; sin llamadas; sin Cisco de referencia; reason_codes con encoding mixto.

## 17. Recomendación Fase 2
Inventariar persistencia con: reutilizar `fact_agent_interval`/`daily_kpis` (lado estados), crear solo `analytics_processing_runs` (+ `ranking_*` en Fase 6), decidir `analytics_agent_intervals` si el fact no cubre LOGOUT/gaps/sesiones, e índices `(employee,transition_time)`, `(login,start)` ya existentes. Lado llamadas: diseño sin materializar hasta primera ingesta. No avanzar a motor sin cerrar unidades + catálogo `call_type`.
