# ADR-F0-11: Política transaccional y de efectos externos

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Integridad de datos / Concurrencia / Colas
- **Relacionado con:** D-03, D-06, D-07, D-09, D-10, `docs/roadmap/F2-S03-transacciones-idempotencia.md`
- **Tarea:** Sprint 2.3 — Transacciones e idempotencia

## Contexto

- Existían Actions con múltiples escrituras sin transacción (`ReconcileEmployeeAttendanceAction`, `ImportUccxInboundAction` con transacciones manuales por chunk, `ImportEmployeesAction`, `SyncTeamsWithCiscoAction`, `ReorderQueueCriteriaAction`, `ResetUserPassword`).
- Varias Actions disparaban eventos/notificaciones dentro de la transacción; las conexiones de cola tenían `after_commit => false`, mientras varios listeners ya declaraban `$afterCommit = true`.
- `ProcessShiftSwapAction` usaba locks y transacción, pero no marcaba la solicitud como procesada, ignoraba `$approverUserId` y validaba snapshot solo el primer día.
- `ReconcileEmployeeAttendanceAction` ya era idempotente por unique/firstOrCreate, pero notificaba/disparaba eventos dentro de la escritura y sin transacción explícita.

## Decisión

1. **Transacción corta para mutaciones múltiples:** toda Action que escribe más de un registro o ejecuta escritura + efectos debe usar `DB::transaction` (o `DB::transaction` por chunk con savepoints cuando el volumen lo requiera).
2. **Efectos externos fuera de la transacción o diferidos a commit:**
   - Eventos de dominio se despachan después de devolver la transacción en approvals de permisos/workflows; en `ReconcileEmployeeAttendanceAction` las notificaciones/eventos se ejecutan después del commit de la incidencia.
   - Colas persistentes configuradas con `after_commit` por defecto `true` (`QUEUE_AFTER_COMMIT=true`), y listeners `ShouldQueue` marcan `public bool $afterCommit = true`.
   - `ProcessShiftSwapAction`/`ApplyShiftSwapToSchedule` se mantienen síncronos dentro de la transacción de aprobación para que un fallo del swap revierta la aprobación; la idempotencia se garantiza con `processed_at`/`processed_by_user_id`.
3. **Idempotencia:** toda importación/sincronización debe usar claves únicas + upsert/firstOrCreate
   o un marcador de procesamiento; se añaden pruebas de doble ejecución.
4. **Acciones auditadas sin cambio por ser atómicas/seguras:**
   - `SaveScheduleExceptionAction`: una sola escritura (create/update).
   - `EnsureRealtimeSyncChainsAction`: sin escrituras DB; solo cache y despacho de jobs (protegido por `after_commit` global).
   - `DispatchPendingDeliveriesAction`: un `UPDATE` de recuperación + despacho de jobs; el Job reclama de forma condicional e idempotente.
   - `ProcessEmployeeImportChunkAction`: ya usaba transacción + savepoints.
5. **Aprobaciones/rechazos:** locks pesimistas previos (Sprint 2.2) + eventos de dominio fuera de la transacción donde no se requiere atomicidad con el efecto; `ShiftSwapApproved` mantiene listener síncrono idempotente para atomicidad de la aprobación.

## Alternativas consideradas

- **Mover todos los eventos a jobs asíncronos:** rompería la atomicidad deseada de aprobación de swap y cambiaría comportamiento de UI; se usa `after_commit` + idempotencia.
- **Transacción global por archivo completo en importaciones:** demasiado larga y bloqueante; se usan chunks de 500 con savepoints por fila.
- **`processed` como nuevo estado de `shift_swap_requests`:** rompería filtros/UI que esperan `approved`/`revoked`; se usan columnas `processed_at` y `processed_by_user_id`.

## Consecuencias

- Fallos a mitad de escrituras múltiples no dejan estados parciales (rollback).
- Efectos externos no se ejecutan si la transacción falla; los listeners quedan diferidos al commit con la configuración de cola.
- Reprocesos de swap, reconciliación, importaciones y sync son idempotentes.
- Pruebas: `TransactionQueueHardeningTest`, `AttendanceReconciliationTest`, `FullShiftSwapFlowTest`, `CallRecordIdempotencyTest`, `SyncCsqRealtimeStatsActionTest`, `PersonnelOrganizationalIntegrationTest`.
