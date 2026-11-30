# Seeders de Transición y Normalización de Datos Organizacionales

Fecha: 2026-11-29  
Rama: `feature/org-personnel-unification`

---

## 1. Propósito y Política de Preservación
Los seeders de transición adaptan de forma **incremental, idempotente y no destructiva** los datos existentes en PostgreSQL hacia la arquitectura consolidada (`organizational_units`, `positions.organizational_unit_id`, `employee_organizational_assignments`, `employee_supervisors`).

**Prohibido:** `truncate()`, `delete()` masivo, `forceDelete()`, reactivación automática de registros inactivos, alteración de datos personales/laborales o eliminación de tablas legacy.

---

## 2. Correspondencia Origen → Destino

| Entidad | Origen | Destino | Clave natural / Identidad |
|---|---|---|---|
| Direcciones | `directorates` | `organizational_units` (`type = directorate`) | `metadata.legacy_table = 'directorates'`, `metadata.legacy_id` / `DIR-xxx` |
| Departamentos | `departments` | `organizational_units` (`type = department`) | `metadata.legacy_table = 'departments'`, `metadata.legacy_id` / `DEP-xxx` |
| Cargos | `positions.department_id` | `positions.organizational_unit_id` | `positions.id` (`organizational_unit_id IS NULL`) |
| Empleados | `employees.department_id` | `employee_organizational_assignments` | `employee_id` sin asignación vigente (`valid_until IS NULL`) |
| Supervisores | `employees.parent_id` | `employee_supervisors` | `employee_id` sin supervisor vigente (`valid_until IS NULL`) |
| Equipos | `teams`, `team_members` | Preservados intactos | Agrupación operativa independiente |

---

## 3. Seeders Creados y Orden de Ejecución

1. **`Database\Seeders\OrganizationalUnitTransitionSeeder`**: crea únicamente direcciones/departamentos faltantes en `organizational_units` respetando `parent_id` y `is_active` original. Nunca sobrescribe unidades existentes.
2. **`Database\Seeders\PositionTransitionSeeder`**: completa `positions.organizational_unit_id` únicamente cuando es `NULL` y existe mapeo inequívoco desde `department_id`.
3. **`Database\Seeders\EmployeeOrganizationalAssignmentTransitionSeeder`**: crea asignaciones organizacionales y relaciones de supervisión faltantes mediante `AssignEmployeeToOrganizationalUnitAction` y `AssignEmployeeSupervisorAction`, preservando cualquier asignación/supervisor vigente previo.
4. **`Database\Seeders\OrganizationalTransitionSeeder`**: orquestador invocado por `DatabaseSeeder` después de `TeamMemberSeeder`.

### Campos protegidos (nunca modificados por los seeders)
- `employees`: `id`, `employee_number`, `username`, `first_name`, `last_name`, `email`, `hire_date`, `salary`, `is_active`, `team_id`.
- `organizational_units`: `name`, `description`, `is_active`, `type` de unidades existentes.
- `teams` y `team_members`: intactos.

---

## 4. Conciliación Manual Detectada en Diagnóstico Inicial
- **Empleado `#119` (`EMP682`, `hire_date = 1980-08-13`):** no posee `department_id` ni asignación vigente en `employee_organizational_assignments`. El seeder **no lo modifica** y lo reporta como pendiente de conciliación manual.

---

## 5. Comandos de Operación

```bash
# 1. Diagnóstico sin modificar base de datos (dry-run)
php artisan organization:normalize-data --diagnose

# 2. Aplicación transaccional e idempotente + verificación de invariantes
php artisan organization:normalize-data --apply

# 3. Verificación independiente de integridad
php artisan organization:normalize-data --verify
```
