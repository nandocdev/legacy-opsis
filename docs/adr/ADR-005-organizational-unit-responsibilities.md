# ADR-005: Responsables de Unidades Organizacionales

- **Estado:** Aceptado
- **Fecha:** 2026-11-29
- **Módulo propietario:** `OrganizationModule`
- **Relacionado con:** `ADR-002`, `ADR-003`, `ADR-004`

## Contexto

La jerarquía institucional y operativa fue consolidada en `organizational_units` (`OrganizationModule`), mientras que la supervisión laboral quedó en `employee_supervisors` (`PersonnelModule`) y la autorización por ámbito en `user_organizational_scopes` (`CoreModule`). Existía una columna legacy sin uso (`organizational_units.head_employee_id` apuntando a `users.id`) y `15` registros en `teams.supervisor_id`, sin historial ni separación clara entre:

1. **Responsabilidad organizacional** (quién responde por una unidad organizacional).
2. **Supervisión de personal** (quién supervisa a cada empleado).
3. **Autorización de acceso** (qué unidades puede consultar/gestionar un usuario).

## Decisión

1. **Tabla dedicada con historial temporal en `OrganizationModule`:**
   - `organizational_unit_responsibilities` (`organizational_unit_id`, `employee_id`, `valid_from`, `valid_until`, `assigned_by`, `reason`, `timestamps`).
   - Restricciones nativas en PostgreSQL:
     - `CHECK (valid_until IS NULL OR valid_until >= valid_from)`
     - Índice único parcial `WHERE valid_until IS NULL` (máximo una responsabilidad abierta por unidad).
     - `EXCLUDE USING gist (organizational_unit_id WITH =, daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)') WITH &&)` (impide solapamientos y permite relevos en el mismo día).
2. **Propiedad y fronteras entre módulos:**
   - `OrganizationModule` gestiona nombramientos, cambios, finalizaciones y consultas mediante `AssignOrganizationalUnitResponsibleAction`, `ChangeOrganizationalUnitResponsibleAction`, `EndOrganizationalUnitResponsibilityAction` y el contrato público `OrganizationalUnitResponsibilityQueryInterface` + `OrganizationalUnitResponsibleDTO`.
   - La validación de existencia y estado activo del empleado se realiza vía `EmployeeDirectoryQueryInterface` (`PersonnelModule`), sin acoplamiento directo a modelos internos.
   - Las consultas de responsable vigente (`getCurrentResponsible`, `getCurrentResponsiblesForUnits`, `getUnitsByResponsibleEmployee(..., onlyCurrent: true)`) excluyen unidades inactivas o eliminadas lógicamente, manteniendo intacto `getResponsibilityHistory`.
3. **Integración explícita con `CoreModule` (`AccessControl`):**
   - Nombrar un responsable **no** otorga permisos RBAC ni acceso global ni jerárquico (`include_descendants = false`).
   - `SyncOrganizationalResponsibilityScopeListener` reacciona a `OrganizationalUnitResponsibleAssigned`, `OrganizationalUnitResponsibleChanged` y `OrganizationalUnitResponsibilityEnded`:
     - Solo otorga scope derivado si `core.auto_grant_responsibility_scope` está habilitado explícitamente, siempre sin descendientes y marcado con `auto:unit_responsibility:{unitId}`.
     - En cambios o finalizaciones con fecha futura (`> today`), ajusta `valid_until` en lugar de revocar prematuramente; en fechas actuales o pasadas revoca únicamente los scopes derivados de esa unidad, preservando scopes manuales e independientes de otras unidades.
4. **Datos legacy y Cisco:**
   - No se realiza backfill automático desde `teams.supervisor_id` (15 equipos pendientes de validación funcional).
   - `ConnectModule` (`SyncCiscoTeamsWithOrganizationalUnitsAction`) no modifica responsables organizacionales.

## Consecuencias

- Cada unidad cuenta con responsable vigente trazable, historial auditable (`Auditable` → `audit_logs`) y soporte para consultas históricas por fecha (`ReportingModule`, `WfmModule`, `OperationsModule`).
- Cambios de estructura organizacional o de supervisión laboral no alteran accidentalmente permisos ni responsabilidades de unidad.
