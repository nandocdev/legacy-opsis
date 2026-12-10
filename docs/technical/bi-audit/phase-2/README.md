# Fase 2 — Inventario de persistencia y trazabilidad (alcance controlado)

**Rama:** `feature/BI-analytics-core` | **Fecha:** 2026-12-10
**Condiciones:** sin crear migraciones/tablas/modelos, sin modificar fórmulas, sin asumir 1 día = histórico.

## Archivos
| Doc | Contenido |
|---|---|
| `01-persistence-inventory.md` | Tablas, modelos, granularidad, índices, upsert, cobertura |
| `02-reuse-matrix.md` | Matriz reutilizar / extender / crear / descartar |
| `03-processing-lifecycle.md` | Ciclo de vida, trazabilidad, idempotencia, schedule |
| `04-calls-design.md` | Diseño preliminar llamadas (alternativas, sin decisión) |
| `05-dependency-map.md` | Mapa fuentes → procesamiento → persistencia → consumo |
| `06-phase-2-final-report.md` | Cierre + recomendación Fase 3 |
| `../11-open-decisions.md` | Actualización de estado (apéndice Fase 2) |

## Conclusión anticipada
Lado estados: infraestructura suficiente (`fact_agent_interval` + `daily_kpis` + dims + snapshot + pipeline horario). Lado llamadas: diseño sin materializar. `processing_runs`: inexistente (confirmado por grep: 0 hits en `app/`), se propone en Fase 3/4. Recomendación: **APTO para Fase 3 (diseño)** con bloqueos heredados.
