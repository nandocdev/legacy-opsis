# ADR-002: Consolidación de OrganizationModule y Cierre Técnico de Fase 1

Fecha: 2026-11-27  
Estado: **Fase 1 Implementada y Verificada** · **Fase 2 y Fase 3 Decididas (Pendientes de Implementación)**

---

## 1. Estado final de `OrganizationModule` (Implementado y verificado)

`OrganizationModule` (`app/Modules/OrganizationModule`) es el propietario exclusivo de la estructura organizacional y operativa mediante `organizational_units` como fuente única de verdad, y del catálogo institucional de cargos (`positions`).

- **Estructura real del repositorio:** `app/Modules/OrganizationModule/` y contratos públicos en `app/Shared/Contracts/Organization/` + `app/Shared/DTOs/Organization/`.
- **Vistas centralizadas:** `organization.structure` (`/organization/structure`) y `organization.unit-detail` (`/organization/units/{unit}`), protegidas con middleware `['web', 'auth']` y `OrganizationalUnitPolicy`.

---

## 2. Modelo de datos definitivo

### 2.1 `organizational_units` (Implementado)
- Columnas: `id`, `parent_id` (FK autorreferenciada nullable `ON DELETE SET NULL`), `code`, `name`, `acronym`, `type` (`directorate`, `department`, `unit`, `operational_team`), `description`, `head_employee_id` (legacy nullable FK a `users`), `is_active`, `sort_order`, `metadata` (`jsonb`), `created_at`, `updated_at`, `deleted_at`.
- Índices y restricciones PostgreSQL:
  - `organizational_units_code_active_unique` (`UNIQUE (code) WHERE deleted_at IS NULL`)
  - `organizational_units_code_index`, `organizational_units_type_index`, `organizational_units_parent_id_index`, `organizational_units_is_active_index`
  - `CHECK (parent_id IS NULL OR parent_id <> id)` (`organizational_units_parent_not_self`)

### 2.2 `positions` (Mantenido sin cambios destructivos)
- Permanece en `OrganizationModule`. `positions.department_id` (13 registros actuales) se conserva por compatibilidad hasta Fase 4/5; `PositionCatalogQueryInterface` permite consultar cargos independientemente de la unidad.

---

## 3. Reglas de integridad jerárquica (Implementado y verificado)

- **Creación (`CreateOrganizationalUnitAction`):** valida padre existente y activo, unicidad de `code` entre activas, y ejecuta en `DB::transaction()`.
- **Actualización (`UpdateOrganizationalUnitAction`):** protege identidad y unicidad de `code`, sin alterar `parent_id`.
- **Movimiento (`MoveOrganizationalUnitAction`):** impide auto-referencia, ciclos mediante CTE `WITH RECURSIVE` (`GetOrganizationalDescendantsQuery`), padre inexistente o inactivo, y serializa movimientos concurrentes en PostgreSQL mediante `pg_advisory_xact_lock`.
- **Activación (`ActivateOrganizationalUnitAction`):** impide activar si algún ancestro está inactivo.
- **Desactivación (`DeactivateOrganizationalUnitAction`):** impide desactivar si existen unidades hijas activas. *Limitación documentada:* la validación de empleados activos queda explícitamente diferida hasta contar con el contrato de `PersonnelModule` en Fase 2.
- **Reordenamiento (`ReorderOrganizationalUnitsAction`):** valida que todas las unidades pertenezcan al mismo `parent_id`, bloquea filas en orden ascendente (`lockForUpdate()`) y asigna `sort_order` secuencial `1..N`.

---

## 4. Correspondencia de datos heredados (Verificado en PostgreSQL)

| Origen | Destino | Tipo | Metadata |
|---|---|---|---|
| `directorates.id = 1` (*Dirección General de CCS*) | `organizational_units.id = 1` (`DIR-001`) | `directorate` | `legacy_table='directorates', legacy_id=1` |
| `departments.id = 1..6` | `organizational_units.id = 2..7` (`DEP-001..006`, `parent_id = 1`) | `department` | `legacy_table='departments', legacy_id=1..6` |

- Secuencia `organizational_units_id_seq` sincronizada (`last_value = 7`, `max_id = 7`).
- **Pendiente de aprobación funcional:** `departments.id = 5` (*Dirección Nacional de Asistencia de los Servicios al Asegurado*) y `departments.id = 6` (*Administración DENASA*) fueron migrados como `type = department` bajo `DIR-001` para preservar la jerarquía literal. Su eventual reclasificación a `directorate` o `unit` requiere validación funcional.
- **Limitación de reversibilidad (`down()`):** `2026_11_27_000002` elimina únicamente registros con `metadata->>'legacy_table' IN ('directorates', 'departments')`. `2026_11_27_000001` restaura `UNIQUE (code)` simple, lo cual fallará si existen registros soft-deleted con códigos reutilizados.

---

## 5. Clasificación de los 15 registros actuales de `teams` (No modificados en Fase 1)

| ID | Nombre | `cisco_team_id` | `supervisor_id` | Emp / TM | Clasificación recomendada | Justificación |
|---:|---|---:|---:|---:|---|---|
| 1 | Direccion | `null` | 1 | 12 / 26 | **Institucional (`directorate`/`unit`)** | Representa unidad directiva ya cubierta por `DIR-001`. |
| 2 | Servicios al Asegurado | `null` | 4 | 2 / 51 | **Institucional (`department`/`unit`)** | Área operativa estable; validar correspondencia con `DEP-003`. |
| 3 | Servicios para la Salud | `null` | 2 | 1 / 40 | **Institucional (`department`/`unit`)** | Área operativa estable; validar correspondencia con `DEP-001`. |
| 4 | Control y Monitoreo e Ingeniería | `11` | 3 | 0 / 10 | **Híbrido: Unidad institucional + mapeo Cisco** | Corresponde a `DEP-002`/`DEP-004`, con `cisco_team_id=11` hacia `ConnectModule`. |
| 5 | Coordinación Lorena Cortés | `9` | 6 | 9 / 9 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `9`. |
| 6 | Coordinación Daniel Fuentes | `7` | 7 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `7`. |
| 7 | Coordinación Glenis Guerra | `6` | 8 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `6`. |
| 8 | Coordinación Dixiana Guerrero | `20` | 13 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `20`. |
| 9 | Coordinación Lorena Guevara | `21` | 14 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `21`. |
| 10 | Coordinación Valerie Quiros | `4` | 9 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `4`. |
| 11 | Coordinación Yaremi Rahman | `22` | 15 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `22`. |
| 12 | Coordinación Daira Reina | `3` | 10 | 10 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `3`. |
| 13 | Coordinación Antonia Tejada | `8` | 11 | 0 / 1 | **Operativo + Técnico Cisco** | Agrupación de coordinación con equipo Cisco `8` (0 empleados actuales). |
| 14 | Coordinación Victor Tejada | `5` | 12 | 9 / 10 | **Operativo + Técnico Cisco** | Agrupación de coordinación vinculada a supervisor y equipo Cisco `5`. |
| 15 | Recursos Humanos | `null` | 5 | 3 / 3 | **Institucional (`unit`)** | Unidad administrativa estable sin vínculo Cisco. |

> **Nota:** `weekly_team_assignments` tiene `0` registros actuales. Los consumidores principales de `teams` están en `WfmModule`, `OperationsModule`, `ReportingModule` y `QualityModule`.

---

## 6. Decisión sobre `teams.base_schedule_id` (Cerrada)

- **Evidencia real:** la columna `base_schedule_id` **no existe** en la tabla `teams` ni en `employees` en PostgreSQL; únicamente figura en `$fillable` de `Team.php` y `Employee.php` sin consumidores reales.
- **Decisión:** cualquier asociación de horario base o plantilla de turnos pertenece conceptualmente a **`WfmModule`**, nunca a `OrganizationModule` ni a `PersonnelModule`. En Fase 4 se deberá limpiar `$fillable` de `Team` y `Employee` y, si se requiere plantilla por unidad, modelarla en `WfmModule` referenciando `organizational_unit_id`.

---

## 7. Decisión sobre `employees.organizational_unit_id` (Cerrada)

- **Evidencia real:** la columna fue agregada por `2026_08_22_000002_add_organizational_unit_id_to_employees.php`, tiene **0 valores no nulos** sobre 108 empleados y **0 referencias** en `app/`.
- **Decisión:** **no** se usará `employees.organizational_unit_id` como fuente de verdad. La fuente única será `employee_organizational_assignments`. En Fase 2 se retirará `employees.organizational_unit_id` tras verificar ausencia de consumidores.

---

## 8. Diseño definitivo de `employee_organizational_assignments` (Decidido — Fase 2)

- **Propietario:** `PersonnelModule`.
- **Campos:** `id`, `employee_id` (FK), `organizational_unit_id` (FK a `organizational_units`), `valid_from` (`date`), `valid_until` (`date nullable`), `assigned_by` (FK nullable a `users`), `reason` (`text nullable`), `created_at`, `updated_at`.
- **Invariantes PostgreSQL:**
  - Índice único parcial: `UNIQUE (employee_id) WHERE valid_until IS NULL`.
  - Restricción de no solapamiento histórico con `btree_gist` (`EXCLUDE USING gist (employee_id WITH =, daterange(valid_from, COALESCE(valid_until, 'infinity'::date), '[)') WITH &&)`).

---

## 9. Diseño definitivo de `employee_supervisors` (Decidido — Fase 2)

- **Propietario:** `PersonnelModule`.
- **Campos:** `id`, `employee_id` (FK), `supervisor_employee_id` (FK), `valid_from` (`date`), `valid_until` (`date nullable`), `assigned_by` (FK nullable a `users`), `created_at`, `updated_at`.
- **Invariantes:**
  - `CHECK (employee_id <> supervisor_employee_id)`
  - Índice único parcial `UNIQUE (employee_id) WHERE valid_until IS NULL`
  - Prevención de ciclos mediante CTE recursivo en Action transaccional.

---

## 10. Responsabilidades de `AccessControl` (Decidido — Fase 3)

- **Propietario:** contexto independiente (`AccessControlModule` o subcontexto dedicado desacoplado de `OrganizationModule` y `PersonnelModule`).
- **Tabla:** `user_organizational_scopes` (`id`, `user_id`, `organizational_unit_id`, `include_descendants`, `valid_from`, `valid_until`, `granted_by`, `created_at`, `updated_at`).
- **Contratos que consumirá:** `OrganizationalStructureQueryInterface::getDescendantIds()` y `OrganizationalUnitLookupInterface` desde `OrganizationModule`.

---

## 11. Contratos públicos disponibles (Implementados y probados)

- `App\Shared\Contracts\Organization\OrganizationalStructureQueryInterface`
- `App\Shared\Contracts\Organization\OrganizationalUnitLookupInterface`
- `App\Shared\Contracts\Organization\PositionCatalogQueryInterface`

Todos devuelven DTOs inmutables (`App\Shared\DTOs\Organization\*`) y no exponen modelos Eloquent.

---

## 12. Deuda técnica restante

1. `positions.department_id` sigue apuntando a `departments` (13 filas).
2. `OrganizationalUnitPolicy` mantiene fallback temporal a permisos `directorates.*` y `departments.*` mientras se siembran permisos `organizational_units.*`.
3. Más de 50 archivos en `WfmModule`, `OperationsModule`, `ReportingModule` y `QualityModule` siguen consumiendo `Team`, `team_members`, `Department` y `parent_id` (previsto para Fases 4 y 5).

---

## 13. Dependencias y condiciones para iniciar Fase 2

1. Aprobar la clasificación funcional de los 15 `teams` (especialmente los 10 equipos `Coordinación *` con `cisco_team_id` para decidir si serán unidades `operational_team` o agrupaciones operativas/supervisión).
2. Aprobar o ajustar el tipo de `DEP-005` y `DEP-006`.
3. Mantener `OrganizationModule` sin cambios estructurales adicionales mientras `PersonnelModule` implementa `employee_organizational_assignments` y `employee_supervisors` sobre `organizational_units.id`.
