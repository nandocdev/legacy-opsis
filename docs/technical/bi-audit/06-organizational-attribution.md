# 06 — Atribución organizacional histórica

Regla: **el evento se atribuye a la asignación vigente en su fecha**; nunca a la actual.

## Fuentes (verificadas en código + conteos)
- `EmployeeOrganizationalAssignment` (`PersonnelModule/Models/…:16`): `valid_from/valid_until`, `scopeActiveAt(date)` (`:40-50`). 210 asignaciones, 95 vigentes.
- `TeamMember` (`:20`): `joined_at/left_at`; sin scope — replicar `joined_at <= d AND (left_at IS NULL OR left_at > d)` (ya usado en `CalculateDailyKpisAction.php:57-66`).
- `analytics_employee_snapshot` SCD2 (`valid_from/to`, `is_current`): 65 filas, 44 vigentes. Listener `SyncEmployeeSnapshotListener` congela equipo/unidad del día.
- Jerarquía: `OrganizationalUnit` (`parent_id`, tipos directorate/department/unit/operational_team) + `GetOrganizationalDescendantsQuery`.

## Implementación de referencia
`CalculateDailyKpisAction.php:52-66` + `RefreshDataMartJob.php` (dim_OU con contexto histórico por fecha) ya aplican la regla. BI debe reutilizarla en cada Query (`BiFilterDTO` + `scopeFilters` estilo `ReportPolicy.php:139`).

## Casos sin asignación resoluble
Alta previa al primer `valid_from`, huecos entre asignaciones, `left_at` nulo ambiguo → marcar `organizational_unit_id=NULL` + flag calidad, no imputar equipo actual.
