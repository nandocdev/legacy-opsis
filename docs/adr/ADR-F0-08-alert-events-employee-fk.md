# ADR-F0-08: Integridad de `alert_events.employee_id`

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Integridad de datos / OperationsModule-Alert
- **Relacionado con:** `docs/roadmap/F0-S03-consolidacion-hallazgos.md` (D-01), `docs/roadmap/F2-S01-integridad-referencial-restricciones.md`
- **Tarea:** Sprint 2.1 — Corregir la FK de `alert_events.employee_id`

## Contexto

- `alert_events.employee_id` tenía FK a `users(id)` (migración `2026_07_30_000003_create_alerts_tables.php`).
- El dominio (`AlertEvent::employee()` → `Employee`, `BaseAlertEvaluator`, evaluadores de adherencia/ausencias y el listener de notificaciones) trata la columna como `employees.id`.
- El listener `NotifyOperationalAlertListener` contenía un workaround que probaba primero `employees.user_id` y luego `employees.id` por la discrepancia de esquema.
- Los evaluadores escriben `employee_id = employee.id`; con la FK a `users`, cualquier empleado cuyo `id` no existiera también en `users` provocaba fallo de FK o atribuía la alerta a un usuario distinto.
- Dato local inspeccionado: 1 fila en `alert_events` con `employee_id=121`; existe `employees.id=121` (usuario asociado 147), por lo que se mantiene como empleado canónico.

## Decisión

1. **Migrar la FK a `employees(id)` con `ON DELETE SET NULL`** mediante migración `2026_12_29_120000_change_alert_events_employee_fk_to_employees.php`.
2. **Backfill no destructivo antes de crear la FK:**
   - Si `employee_id` ya corresponde a un `employees.id`, se conserva (prioridad semántica de dominio).
   - Si no existe como `employees.id` pero coincide con `employees.user_id`, se convierte al `employees.id` correspondiente (preferencia empleado activo y menor id si hay más de uno).
   - Si no es resoluble a ningún empleado, se preserva el valor original en `context.legacy_alert_event_employee_id` (respetando `context` objeto/array) y se deja `employee_id = NULL` para no bloquear la migración ni perder trazabilidad.
3. **Simplificar el dominio:** `NotifyOperationalAlertListener` usa directamente la relación `employee` (`loadMissing('employee.manager', 'employee.team')`) y se elimina el workaround de doble resolución.
4. **Reversibilidad:** `down()` revierte la FK a `users(id)` mapeando `employees.user_id` cuando existe y limpiando valores no válidos.

## Alternativas consideradas

- **Documentar la columna como `user_id` y corregir modelos/evaluadores:** obligaría a cambiar todos los evaluadores y el contrato de notificaciones; el dominio ya está consolidado en `employees`.
- **Solo agregar FK sin backfill:** fallaría en instalaciones con valores `users.id` existentes o dejaría referencias inválidas.
- **Eliminar filas huérfanas:** destructivo y sin trazabilidad; se prefiere preservar el id original en `context`.

## Consecuencias

- `alert_events.employee_id` referencia `employees(id)` y queda protegida por PostgreSQL.
- `AlertEvent::employee()` y los consumidores (listener, notificaciones, timeline) son coherentes con el esquema.
- Las alertas sin empleado resoluble quedan con `employee_id=NULL` y el id original en `context` para revisión operativa.
- Pruebas: `tests/Feature/Modules/OperationsModule/AlertEventEmployeeForeignKeyTest.php` (FK y backfill), `tests/Feature/Modules/NotificationModule/NotifyOperationalAlertListenerTest.php` actualizado a `employee.id`.
