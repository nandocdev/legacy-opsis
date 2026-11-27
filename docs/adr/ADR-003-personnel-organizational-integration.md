# ADR-003: Integración y Consolidación de `PersonnelModule` (Fase 2)

Fecha: 2026-11-27  
Estado: **Implementado y Verificado en PostgreSQL**  
Rama base: `feature/org-personnel-unification`

---

## 1. Responsabilidad de `PersonnelModule`
`PersonnelModule` es el propietario exclusivo de los empleados, su pertenencia organizacional histórica (`employee_organizational_assignments`), sus relaciones de supervisión independientes (`employee_supervisors`), sus competencias y sus agrupaciones operativas de trabajo (`teams` y `team_members`). Consume `OrganizationModule` exclusivamente a través de contratos públicos (`OrganizationalUnitLookupInterface`, `OrganizationalStructureQueryInterface`, `PositionCatalogQueryInterface`).

---

## 2. Modelo de asignaciones organizacionales (`employee_organizational_assignments`)
- **Estado:** Implementado y backfilled (`108` empleados migrados, `0` sin asignación).
- **Columnas:** `id`, `employee_id` (FK `employees`), `organizational_unit_id` (FK `organizational_units`), `valid_from` (`date`), `valid_until` (`date nullable`), `assigned_by` (FK nullable `users`), `reason` (`text nullable`), `created_at`, `updated_at`.
- **Invariantes PostgreSQL:**
  - `CHECK (valid_until IS NULL OR valid_until >= valid_from)` (permite transferencias el mismo día mediante rango semiabierto `[)`).
  - Índice único parcial `emp_org_assign_one_current`: `UNIQUE (employee_id) WHERE valid_until IS NULL`.
  - Restricción `EXCLUDE USING gist` (`emp_org_assign_no_overlap`) sobre `daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)')` con `btree_gist`.

---

## 3. Modelo de supervisión (`employee_supervisors`)
- **Estado:** Implementado y backfilled (`105` relaciones migradas desde `employees.parent_id`, `3` empleados raíz sin supervisor: `id=1, 66, 86`).
- **Invariantes PostgreSQL y de dominio:**
  - `CHECK (employee_id <> supervisor_employee_id)`.
  - Índice único parcial `emp_sup_one_current`: `UNIQUE (employee_id) WHERE valid_until IS NULL`.
  - `EXCLUDE USING gist` (`emp_sup_no_overlap`) para evitar solapamientos históricos.
  - Detección de ciclos directos e indirectos mediante CTE `WITH RECURSIVE` y serialización con `pg_advisory_xact_lock`.
- **Excepciones detectadas en auditoría:** 20+ contradicciones entre `employees.parent_id` y `teams.supervisor_id` derivadas de remapeos históricos `users.id`/`employees.id`; se utilizó `employees.parent_id` (0 ciclos, 0 huérfanos, 0 supervisores inactivos) como fuente confiable para el backfill.

---

## 4. Relación entre empleados, equipos y pertenencia institucional
- **Pertenencia institucional:** `employee_organizational_assignments` (1 unidad vigente por empleado).
- **Pertenencia operativa:** `teams` y `team_members` (agrupaciones operativas de trabajo).
- **Regla:** Son relaciones distintas y no se fusionan. `employees.team_id` se mantiene solo por compatibilidad temporal con consumidores heredados.

---

## 5. Clasificación definitiva de `teams` (15 registros)
- **Institucionales (`id=1, 2, 3, 15`):** `Direccion`, `Servicios al Asegurado`, `Servicios para la Salud`, `Recursos Humanos` — su representación institucional vive en `organizational_units`.
- **Híbrido (`id=4`):** `Control y Monitoreo e Ingeniería` (`cisco_team_id=11`).
- **Operativos + Cisco (`id=5..14`):** `Coordinación *` (`cisco_team_id` `3..9, 20..22`) — permanecen como agrupaciones operativas en `PersonnelModule` y mapeo externo en `ConnectModule`/`teams.cisco_team_id`.

---

## 6. Integración Cisco
- `SyncTeamsWithCiscoAction` no reactiva equipos desactivados administrativamente (`is_active = false`).
- `SyncEmployeeTeamsWithCiscoAction` sincroniza `team_members` de forma idempotente, no modifica `employee_organizational_assignments` ni `employee_supervisors` (ni `employees.parent_id`), y omite equipos inactivos.

---

## 7. Contratos públicos y eventos
- **Contratos (`App\Shared\Contracts\Employees`):**
  - `EmployeeDirectoryQueryInterface` → `EmployeeDirectoryQueryService`
  - `EmployeeSupervisorQueryInterface` → `EmployeeSupervisorQueryService`
  - `EmployeeOrganizationalAssignmentQueryInterface` → `EmployeeOrganizationalAssignmentQueryService`
- **Integración con `OrganizationModule`:**
  - `GetOrganizationalHeadcountQuery` devuelve dotación real (`available: true`).
  - `DeactivateOrganizationalUnitAction` bloquea desactivación si hay empleados activos asignados.
  - `GetStaffingSummaryAction` consume `PositionCatalogQueryInterface` (eliminado acoplamiento Eloquent a `Position`).
- **Eventos inmutables:** `EmployeeOrganizationalUnitAssigned`, `EmployeeTransferred`, `EmployeeSupervisorAssigned`, `EmployeeSupervisorChanged`, `EmployeeSupervisorRemoved`.

---

## 8. Estrategia de migración, compatibilidad y deuda técnica
- **Implementado:** `employee_organizational_assignments`, `employee_supervisors`, backfill idempotente, Actions, Queries, contratos, eventos y vistas `personnel.organizational-assignments` y `personnel.supervision`.
- **Deprecado (compatibilidad temporal, no eliminado aún):** `employees.parent_id`, `employees.team_id`, `employees.department_id`, `employees.organizational_unit_id`, `teams`, `team_members`.
- **Pendiente (Fases 3-5):** `AccessControl` (`user_organizational_scopes`), migración de >50 consumidores en `WfmModule`, `OperationsModule`, `ReportingModule` y `QualityModule`, limpieza de `team_members` duplicados (220 activos sobre 108 empleados) y retiro de columnas heredadas.
