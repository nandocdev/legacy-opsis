# Plan de unificación — Pertenencia de empleado a equipo

Fecha: 2026-11-12
Rutas: `GET /employees/{employee}/edit` y `GET /employees/teams/manage`
Módulo: `app/Modules/PersonnelModule`

## 1. Contexto

Dos rutas permiten cambiar el equipo de un empleado, pero no son lo mismo:

| Aspecto     | `/employees/{id}/edit`                                                                                                                                                                                                                     | `/employees/teams/manage`                                                                                                                                                                     |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Entrada     | `EmployeeController::edit` (`Http/Controllers/EmployeeController.php:100`) → vista `employees::edit` → Livewire `EditEmployee.php:20`                                                                                                      | Livewire `ManageTeamAssignments.php:17` (matriz por equipo)                                                                                                                                   |
| Qué edita   | Perfil: nombre, email, `department_id`, `position_id`, `parent_id`, `user_id`, salario. Sin campo `team_id` (`Livewire/Forms/EmployeeForm.php:37-55`, `Http/Requests/UpdateEmployeeRequest.php:40-83`, `DTOs/UpdateEmployeeDTO.php:19-41`) | Membresía bulk: `assignToTeam():135` / `unassignFromTeam():160` → `Actions/AssignEmployeesToTeamAction.php:23-81` (versión bulk)                                                              |
| Qué escribe | `UpdateEmployeeAction.php:35` → `employee->update(getProvidedData())`. No toca `team_id` ni `team_members`                                                                                                                                 | Solo histórico: cierra/crea `TeamMember(is_active, joined_at/left_at)` + sincroniza `parent_id` (puente `users.id → employees.id`, líneas 44-51, 71-78). **No actualiza `employees.team_id`** |
| Permiso     | `update` sobre el empleado (`EditEmployee.php:34,109`)                                                                                                                                                                                     | `manageTeamAssignments` = `teams.members.manage` (`Policies/EmployeePolicy.php:176`)                                                                                                          |

## 2. Diagnóstico

Doble fuente sin escritor único:

- `Models/Employee.php:33` tiene `team_id` denormalizado (lectura rápida) + `team():69` + `currentTeamMember():182` (histórico en `team_members`, modelo `Models/TeamMember.php:16`).
- El action singular `Actions/AssignEmployeeToTeamAction.php:50-54` sí hace dual-write correcto (`employees.team_id` + `TeamMember`), pero el bulk usado por `/teams/manage` no. Tras un bulk-assign, `employees.team_id` queda stale.
- Consumidores rotos por el stale: `Employee::getManagedTeamIds():141`, `hasCoordinatorRights():123`, `Repositories/EloquentEmployeeRepository.php:31`, syncs Cisco (`Actions/SyncEmployeeTeamsWithCiscoAction.php:57` compara `team_id`).
- `/edit` ignora ambas vías: un cambio manual de `parent_id` puede contradecir la membresía del equipo.

## 3. Decisión

- Fuente de verdad histórica: `team_members` con un único `is_active = true` por empleado.
- `employees.team_id` es caché de lectura, nunca se escribe directo desde UI.
- Escritor único: nuevo servicio de dominio `TransferEmployeeToTeam(employeeId, teamId|null, joinedAt, reason)`.
- `/edit` muestra equipo como solo-lectura + delega el cambio al servicio. `/teams/manage` sigue como vista bulk pero llama al mismo servicio por cada id.

## 4. Fases

### Fase 0 — Congelar contrato (sin cambio de comportamiento) ✅ 2026-11-12

- [x] Crear `Actions/TransferEmployeeToTeamAction.php` con firma `(employeeId, teamId|null, joinedAt?, leftAt?, reason?)`, en transacción `DB::transaction`: cerrar `TeamMember` activo previo (`is_active=false, left_at`), crear nuevo (`is_active=true, joined_at`), `update employees.team_id/parent_id` (reusar puente `users.id → employees.id` de `AssignEmployeeToTeamAction.php:44-47`), disparar evento existente si aplica.
- [x] Crear `DTOs/TransferEmployeeToTeamDTO.php` con validación `team_id nullable|exists:teams,id` (`DTO::rules()` + `attributes()`, para callers sin FormRequest como Livewire).
- [x] No conectar UI todavía. Solo unit test del action (`tests/Feature/Modules/PersonnelModule/Actions/TransferEmployeeToTeamActionTest.php`: transfer, cambio entre equipos, idempotencia, unassign null, puente supervisor, reglas).
- Criterio de salida: action cubierto con test (transfer, unassign con `teamId=null`, idempotencia mismo equipo). Tests DB pendientes de CI con pgsql (en local falla `migrate:fresh` en SQLite por `CREATE OR REPLACE VIEW` de `AnalyticsModule/.../2026_07_28_000015...`, preexistente).

### Fase 1 — Fix del escritor bulk (corrige stale `team_id`) ✅ 2026-11-12

- [x] Refactorizar `Actions/AssignEmployeesToTeamAction.php::assign/unassign` para delegar por id a `TransferEmployeeToTeamAction` (mantener firma bulk para no romper `ManageTeamAssignments.php:150,173`). `assign` hace `findOrFail` del equipo; `unassign` omite empleados cuya membresía activa no está en el equipo indicado.
- [x] Verificar que `unassign` limpia `employees.team_id/parent_id` solo cuando corresponde: el bulk omite no-miembros; el singular `RemoveEmployeeFromTeamAction` conserva `firstOrFail` (lanza `ModelNotFoundException` si no hay membresía activa en ese equipo).
- [x] Deprecar divergencia con el singular `AssignEmployeeToTeamAction` / `RemoveEmployeeFromTeamAction`: ambos delegan en `TransferEmployeeToTeamAction` (canónico). Cambio de semántica: re-asignar al mismo equipo ahora es idempotente (antes cerraba y recreaba); test `AssignEmployeeToTeamActionTest` actualizado.
- Criterio de salida: test bulk (`tests/.../Actions/AssignEmployeesToTeamActionTest.php`: asignar 3 → `team_id` + `currentTeamMember` coinciden; desasignar → ambos null; skip de otro equipo). Tests DB pendientes de CI con pgsql (bloqueo local preexistente).

### Fase 2 — UI `/employees/teams/manage` sobre el servicio único ✅ 2026-11-12

- [x] Sin cambio visual: `ManageTeamAssignments::assignToTeam/unassignFromTeam` siguen igual, pero ya pasan por el servicio (Fase 1). `joined_at` explícito (default hoy, resoluble por caller vía `AssignEmployeesToTeamDTO::$joinedAt`) y mensaje con conteo (`assign/unassign` retornan `int` procesados).
- [x] Chunk de 100 por transacción en `assign/unassign` (evita una transacción gigante; `Bus::batch` queda como mejora futura si se requiere async).
- Criterio de salida: tests bulk extendidos (conteo + 105 ids en chunks). Sin test Livewire dedicado existente; verificación manual bulk pendiente. Tests DB en CI con pgsql.

### Fase 3 — UI `/employees/{id}/edit` como solo-lectura + transferencia delegada ✅ 2026-11-12

- [x] En `EditEmployee.php` / `personnel::livewire.edit-employee`: tarjeta «Equipo» de solo lectura (`currentTeamMembership.team ?? team`, con fecha de ingreso) + enlace «Gestionar equipo» hacia `employees.teams.manage` (visible con `manageTeamAssignments`).
- [x] Sin `team_id` editable en `EmployeeForm`/`UpdateEmployeeRequest`: el equipo solo cambia vía `TransferEmployeeToTeamAction`.
- [x] `parent_id` manual bloqueado con error cuando hay membresía activa (la guarda corre antes de `validate()`); sin membresía se permite como antes.
- Criterio de salida: test `tests/.../Livewire/EditEmployeeTeamTest.php` (lectura, bloqueo, permiso sin membresía). Deuda detectada (fuera de alcance): `EmployeeForm::rules()` exige `unique` sin `ignore` en edición. Tests DB en CI con pgsql.

### Fase 4 — Backfill y guarda de invariante ✅ 2026-11-12

- [x] Script de reconciliación con dry-run por defecto: comando `personnel:verify-team-membership` (`--chunk=500`, log de divergencias vía `Log::warning`, tabla en consola, exit FAILURE si hay divergencias). `--fix` repara `team_id/parent_id` vía `TransferEmployeeToTeamAction::syncDenormalized()` sin tocar el historial (registrado en `ModuleServiceProvider::registerCommands`).
- [x] Test de invariante en CI: `tests/.../Console/VerifyTeamMembershipCommandTest.php` (dry-run FAILURE + sin cambios, `--fix` SUCCESS y repara, caso limpio SUCCESS). Tests DB en CI con pgsql.
- [x] `docs/modules/personnel.md` y `docs/modules/personnel-module.md` (idénticos): addendum §14 con causa y corrección.
- Criterio de salida: 0 divergencias en staging (ejecutar dry-run allí); invariante verificado en CI.

## 5. Riesgos

- `Team.supervisor_id` es `users.id` (`Models/Team.php:62-65`) mientras `Employee.parent_id` es `employees.id` (`Models/Employee.php:88-91`): todo cambio de equipo debe mantener el puente `Employee::where('user_id', supervisor_id)->value('id')`. Ya existe en ambos actions; centralizarlo evita deriva.
- Permisos distintos por ruta (`update` vs `teams.members.manage`): el servicio debe autorizar internamente o exigir que cada caller autorice antes (mantener como hoy).
- Concurrencia bulk: dos assigns simultáneos al mismo empleado pueden crear dos `TeamMember` activos; el servicio debe usar `lockForUpdate()` o constraint parcial `unique(employee_id) where is_active`.

## 6. Verificación sugerida

```bash
php artisan test --compact --filter=PersonnelModule
php artisan test --compact --filter=TeamMember
vendor/bin/pint --test --format agent
```

## 7. No hacer

- No escribir `employees.team_id` directo desde Livewire/Requests; siempre vía el servicio.
- No añadir `team_id` a `UpdateEmployeeDTO`/`UpdateEmployeeRequest` como campo editable libre (rompería el histórico).
- No crear microservicio ni CQRS: un action de dominio + DTO basta.
