# ADR-F0-09: Regla de unicidad de `attendance_incidents`

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Integridad de datos / OperationsModule
- **Relacionado con:** D-02, D-03, `docs/roadmap/F2-S02-concurrencia-duplicidad.md`
- **Tarea:** Sprint 2.2 — Corregir inconsistencia de unicidad

## Contexto

- La BD tenía `UNIQUE (employee_id, incident_date)`: máximo una incidencia por empleado y día, sin distinguir tipo.
- `ReconcileEmployeeAttendanceAction` buscaba duplicados por `(employee_id, incident_type_id, incident_date)` y existía riesgo de violar el unique al intentar registrar un tipo distinto el mismo día.
- `JustifyTardinessAction`, `DetectAbandonmentRiskAction`, `GenerateMonthlyAttendanceReportAction` y reportes filtran/agrupan por `incident_type_id`/tipo, por lo que la identidad natural de una incidencia incluye el tipo.

## Decisión

1. **Se permite más de una incidencia por empleado y día si son de distinto tipo.**
   - Nueva restricción: `UNIQUE (employee_id, incident_type_id, incident_date)` (`attendance_incidents_employee_type_date_unique`).
   - Se elimina el unique anterior `(employee_id, incident_date)`.
2. **Idempotencia en la reconciliación:** `ReconcileEmployeeAttendanceAction` usa `firstOrCreate` sobre `(employee_id, incident_type_id, incident_date)`; solo notifica y dispara `AttendanceIncidentRegistered` si `wasRecentlyCreated`.
3. **PostgreSQL como última defensa:** dos reconciliaciones concurrentes del mismo tipo/día no pueden crear duplicados; la segunda obtiene el registro existente sin efectos secundarios.
4. **Migración:** `2026_12_29_130000_change_attendance_incidents_unique.php` (los datos existentes cumplen la nueva clave al ser más estricta la anterior); `down()` revierte al unique previo.

## Alternativas consideradas

- **Mantener una incidencia por empleado/día y cambiar el action a buscar solo por fecha:** impediría registrar tipos distintos (p. ej. tardanza y salida temprana) y contradice el filtrado por tipo del dominio.
- **Solo lock sin cambio de constraint:** no protege todas las rutas de escritura ni refleja la regla de negocio.

## Consecuencias

- Se pueden registrar tipos distintos el mismo día; duplicados del mismo tipo/día quedan bloqueados en aplicación y BD.
- La transacción/lote de notificaciones y efectos externos de `ReconcileEmployeeAttendanceAction` se revisará en F2-S03 (D-03).
- Pruebas: `AttendanceIncidentUniquenessTest`, `AttendanceReconciliationTest` (re-ejecución idempotente), `CssrhAttendanceRulesTest`.
