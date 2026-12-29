# ADR-F0-12: Propiedad y política de `firstOrCreate`/upserts

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Integridad de datos / Concurrencia
- **Relacionado con:** D-08, `docs/roadmap/F2-S02-concurrencia-duplicidad.md`
- **Tarea:** Sprint 2.2 — Revisar operaciones `firstOrCreate` sin respaldo de índices únicos

## Contexto

- `firstOrCreate` es seguro ante concurrencia solo si existe un índice único que respalde los atributos de búsqueda; Laravel captura `UniqueConstraintViolationException` y relee el registro, pero sin constraint la carrera crea duplicados.
- Auditoría de los usos en `app/` (acciones/seeders) y sus tablas:

| Uso | Tabla | Clave / respaldo | Estado |
|---|---|---|---|
| `CreateCallRecordAction` | `call_records` | `UNIQUE(cisco_call_id)` (F1-H) | Respaldado |
| `GenerateForecastAction`, `ImportForecastAction` | `forecast_groups` | `UNIQUE(group_type, reference_id) NULLS NOT DISTINCT` (F2-S02) | Respaldado |
| `ReconcileEmployeeAttendanceAction` | `attendance_incidents` | `UNIQUE(employee_id, incident_type_id, incident_date)` (F2-S02) | Respaldado |
| `SyncFinesseAgentStatesAction` | `agent_state_transitions` | `agent_transition_unique` | Respaldado |
| `CreateUnitAction` / `UpdateUnitAction` | `directory_buildings` | `directory_buildings_name_unique` | Respaldado |
| `CreateArticleAction` / `UpdateArticleAction` | `knowledge_tags` | `knowledge_tags_name_unique` | Respaldado |
| `StartEvaluationAction` / `CreateCalibrationSessionAction` | `quality_interactions` | parcial `uq_quality_interactions_acd_call` (acd + call_record_id) | Respaldado para flujo ACD |
| `CsvCriteriaImporter`, `ImportLegacyDatasetAction`, `BootstrapFormsFromQueueCriteriaAction` | `quality_criteria` | `quality_criteria_code_unique` | Respaldado |
| `BootstrapFormsFromQueueCriteriaAction`, `ImportLegacyDatasetAction` | `quality_forms` | `quality_forms_code_unique` | Respaldado |
| `ImportLegacyDatasetAction` | `quality_form_versions` | `quality_form_versions_form_id_version_unique` | Respaldado |
| `ImportLegacyDatasetAction`, `CsvCriteriaImporter` (`updateOrCreate`) | `quality_red_flag_criteria` | `quality_red_flag_criteria_criterio_text_unique` (F2-S02) | Respaldado |
| `NewsSeeder` | `news` | `news_slug_unique` | Respaldado |

## Decisión

1. **Regla obligatoria:** todo `firstOrCreate`/`updateOrCreate`/upsert debe tener un índice único que cubra exactamente los atributos de búsqueda (o un lock explícito en la transacción).
2. **Correcciones en este sprint:**
   - `forecast_groups`: unique `(group_type, reference_id) NULLS NOT DISTINCT`.
   - `quality_red_flag_criteria`: unique `(criterio_text)` con consolidación previa de duplicados y reasignación segura de referencias (`quality_evaluation_red_flags`, `quality_form_red_flags`, `quality_coaching_session_red_flags`, `quality_calibration_discrepancies`).
3. **Excepción documentada:** el `firstOrCreate` de `quality_interactions` en flujo ACD está protegido por el índice parcial `uq_quality_interactions_acd_call`; si en el futuro se usa con `call_record_id = null` deberá añadirse otra clave/lock.
4. Los upserts sin constraint en nuevos desarrollos serán rechazados en revisión (y en su defecto por pruebas de integridad de Fase 3).

## Consecuencias

- No quedan `firstOrCreate` activos sin respaldo único en los flujos revisados.
- La protección frente a carreras combina aplicación (firstOrCreate/locks) y PostgreSQL (constraints únicas como última defensa).
- Pruebas: `RedFlagCriteriaUniquenessTest`, `ForecastConcurrencyTest`, `CallRecordIdempotencyTest`, `AttendanceIncidentUniquenessTest`.
