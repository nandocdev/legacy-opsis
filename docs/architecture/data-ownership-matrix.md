# Matriz de propiedad de tablas y relaciones cross-module

**Fecha:** 2026-12-29  
**Base:** `develop` @ `e32b716`  
**Fuente:** auditoría de `pg_constraint`/`pg_indexes` sobre PostgreSQL local (`opsis_legacy`, 221 tablas). Evidencia completa en `docs/roadmap/evidence/F2-S01/schema-audit.json`.

## 1. Principios de propiedad

- Cada tabla tiene un módulo propietario (módulo de sus migraciones/modelos).
- Las FKs son la frontera referencial; una FK cross-module es una dependencia explícita desde el módulo consumidor hacia el propietario.
- Las dependencias hacia `Core` (`users`), `Organization` (`organizational_units`) y `Personnel` (`employees`/`teams`) son referencias compartidas esperadas; el resto se considera deuda de acoplamiento a resolver en Fase 4 mediante contratos/consultas.
- Las tablas de framework (`migrations`, `jobs`, `failed_jobs`, `job_batches`, `cache`, `cache_locks`, `sessions`, `password_reset_tokens`) pertenecen a `Core` como infraestructura base.

## 2. Propiedad por módulo

### AnalyticsModule (30 tablas)

`analytics_calendar_dimension`, `analytics_employee_snapshot`, `analytics_processing_runs`, `analytics_time_interval_dimension`, `capacity_intervals`, `capacity_plans`, `capacity_results`, `daily_kpis`, `dim_department`, `dim_employee`, `dim_organizational_unit`, `dim_queue`, `dim_shift`, `dim_skill`, `dim_team`, `fact_absence`, `fact_agent_interval`, `fact_calls`, `fact_forecast`, `fact_quality`, `fact_schedule`, `fact_staffing`, `forecast_accuracy`, `forecast_groups`, `forecast_intervals`, `forecast_scenarios`, `forecast_versions`, `historical_shrinkage`, `shrinkage_categories`, `staffing_requirements`

### AuditModule (1 tablas)

`audit_logs`

### CommunicationsModule (11 tablas)

`categories`, `categorizables`, `comments`, `mentions`, `news`, `poll_responses`, `polls`, `reactions`, `shoutouts`, `taggables`, `tags`

### ConnectModule (12 tablas)

`agent_call_performance`, `agent_realtime_states`, `agent_state_transitions`, `call_queues`, `call_records`, `case_subtypes`, `channels`, `chat_records`, `connect_organizational_unit_mappings`, `csq_realtime_stats`, `sync_checkpoints`, `uploaded_files`

### CoreModule (20 tablas)

`app_settings`, `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `model_has_permissions`, `model_has_roles`, `notification_configs`, `notifications`, `password_reset_tokens`, `permissions`, `personal_access_tokens`, `role_has_permissions`, `roles`, `sessions`, `user_organizational_scopes`, `user_tour_progress`, `users`

### DirectoryModule (3 tablas)

`directory_buildings`, `directory_services`, `directory_units`

### DocumentationModule (1 tablas)

`documentation_articles`

### FilesystemModule (5 tablas)

`file_shares`, `files`, `folders`, `media`, `storage_quotas`

### GeoModule (3 tablas)

`districts`, `provinces`, `townships`

### HelpdeskModule (3 tablas)

`helpdesk_categories`, `helpdesk_ticket_comments`, `helpdesk_tickets`

### InventoryModule (11 tablas)

`asset_assignments`, `asset_audit_items`, `asset_audits`, `asset_brands`, `asset_categories`, `asset_disposals`, `asset_locations`, `asset_maintenances`, `asset_movements`, `asset_transfers`, `assets`

### KnowledgeModule (7 tablas)

`knowledge_article_queue`, `knowledge_article_tag`, `knowledge_article_versions`, `knowledge_articles`, `knowledge_categories`, `knowledge_queues`, `knowledge_tags`

### NotificationModule (6 tablas)

`notification_channel_accounts`, `notification_link_challenges`, `notification_log_deliveries`, `notification_log_recipients`, `notification_logs`, `notification_webex_inbound_events`

### OperationsModule (9 tablas)

`agent_daily_metrics`, `agent_interval_metrics`, `alert_escalations`, `alert_events`, `alert_rules`, `attendance_incidents`, `incident_types`, `queue_daily_metrics`, `queue_skills`

### OrganizationModule (7 tablas)

`departments`, `directorates`, `disability_types`, `disease_types`, `organizational_unit_responsibilities`, `organizational_units`, `positions`

### PersonnelModule (28 tablas)

`compensatory_balances`, `disciplinary_cases`, `employee_appointments`, `employee_dependents`, `employee_disabilities`, `employee_diseases`, `employee_import_batches`, `employee_organizational_assignments`, `employee_positions`, `employee_skills`, `employee_supervisors`, `employees`, `employment_statuses`, `jats_panels`, `kinship_declarations`, `medical_fitness`, `overtime_requests`, `performance_evaluations`, `resignations`, `rotation_records`, `sanction_catalog`, `sick_leave_ledgers`, `skill_history`, `skills`, `team_members`, `teams`, `training_records`, `vacation_ledgers`

### QualityModule (44 tablas)

`quality_calibration_agreement_discrepancies`, `quality_calibration_agreement_stances`, `quality_calibration_agreements`, `quality_calibration_discrepancies`, `quality_calibration_discrepancy_participants`, `quality_calibration_discussion_entries`, `quality_calibration_log`, `quality_calibration_participants`, `quality_calibration_recommendation_discrepancies`, `quality_calibration_recommendations`, `quality_calibration_results`, `quality_calibration_sessions`, `quality_coaching_commitments`, `quality_coaching_session_criteria`, `quality_coaching_session_follow_ups`, `quality_coaching_session_red_flags`, `quality_coaching_sessions`, `quality_commitment_progress_entries`, `quality_criteria`, `quality_criteria_versions`, `quality_evaluation_red_flags`, `quality_evaluation_scores`, `quality_evaluations`, `quality_evaluator_assignments`, `quality_feedback`, `quality_form_classifications`, `quality_form_criteria`, `quality_form_red_flags`, `quality_form_sections`, `quality_form_versions`, `quality_forms`, `quality_improvement_plan_actions`, `quality_improvement_plan_evaluations`, `quality_improvement_plan_follow_ups`, `quality_improvement_plan_sessions`, `quality_improvement_plans`, `quality_improvement_verifications`, `quality_interactions`, `quality_manual_interactions`, `quality_queue_configurations`, `quality_queue_criteria`, `quality_queues`, `quality_red_flag_criteria`, `quality_sampling_targets`

### WfmModule (18 tablas)

`absence_reason_codes`, `activity_types`, `agent_states`, `approved_intraday_periods`, `daily_operator_reports`, `intraday_activities`, `leave_request_approvals`, `leave_requests`, `operational_settings`, `schedule_exceptions`, `scheduled_activity_definitions`, `schedules`, `shift_swap_approvals`, `shift_swap_requests`, `temporal_assignments`, `weekly_schedule_assignments`, `weekly_schedules`, `weekly_team_assignments`

### WorkflowsModule (3 tablas)

`workflow_approvals`, `workflow_delegations`, `workflow_requests`

## 3. Matriz cross-module de FKs

Total: **209 FKs cross-module** en **35 pares** de módulos (de 393 FKs totales).

| Origen → Destino | FKs | Columnas/relaciones |
|---|---:|---|
| Inventory → Core | 37 | `asset_assignments → users`, `asset_assignments → users`, `asset_assignments → users`, `asset_audit_items → users`, `asset_audit_items → users`, `asset_audit_items → users`, `asset_audits → users`, `asset_audits → users`, `asset_audits → users`, `asset_audits → users`, `asset_audits → users`, `asset_audits → users`, `asset_audits → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_disposals → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_maintenances → users`, `asset_movements → users`, `asset_transfers → users`, `asset_transfers → users`, `asset_transfers → users`, `asset_transfers → users`, `asset_transfers → users`, `assets → users`, `assets → users` |
| Quality → Core | 33 | `quality_calibration_agreement_stances → users`, `quality_calibration_agreements → users`, `quality_calibration_discrepancies → users`, `quality_calibration_discrepancies → users`, `quality_calibration_discussion_entries → users`, `quality_calibration_log → users`, `quality_calibration_participants → users`, `quality_calibration_recommendations → users`, `quality_calibration_recommendations → users`, `quality_calibration_results → users`, `quality_calibration_sessions → users`, `quality_calibration_sessions → users`, `quality_calibration_sessions → users`, `quality_coaching_commitments → users`, `quality_coaching_commitments → users`, `quality_coaching_session_follow_ups → users`, `quality_coaching_sessions → users`, `quality_coaching_sessions → users`, `quality_commitment_progress_entries → users`, `quality_evaluations → users`, `quality_evaluations → users`, `quality_evaluations → users`, `quality_evaluator_assignments → users`, `quality_evaluator_assignments → users`, `quality_feedback → users`, `quality_form_versions → users`, `quality_improvement_plan_actions → users`, `quality_improvement_plan_follow_ups → users`, `quality_improvement_plans → users`, `quality_improvement_plans → users`, `quality_improvement_verifications → users`, `quality_interactions → users`, `quality_manual_interactions → users` |
| Inventory → Organization | 18 | `asset_assignments → organizational_units`, `asset_assignments → organizational_units`, `asset_audit_items → organizational_units`, `asset_audit_items → organizational_units`, `asset_audit_items → organizational_units`, `asset_audits → organizational_units`, `asset_disposals → organizational_units`, `asset_disposals → organizational_units`, `asset_maintenances → organizational_units`, `asset_maintenances → organizational_units`, `asset_movements → organizational_units`, `asset_movements → organizational_units`, `asset_transfers → organizational_units`, `asset_transfers → organizational_units`, `asset_transfers → organizational_units`, `asset_transfers → organizational_units`, `assets → organizational_units`, `assets → organizational_units` |
| Quality → Connect | 11 | `quality_calibration_sessions → call_queues`, `quality_calibration_sessions → call_records`, `quality_evaluations → call_queues`, `quality_evaluations → call_records`, `quality_forms → channels`, `quality_interactions → call_queues`, `quality_interactions → call_records`, `quality_manual_interactions → call_queues`, `quality_queue_configurations → call_queues`, `quality_queue_criteria → call_queues`, `quality_sampling_targets → call_queues` |
| Communications → Core | 9 | `comments → users`, `mentions → users`, `mentions → users`, `news → users`, `news → users`, `poll_responses → users`, `polls → users`, `reactions → users`, `shoutouts → users` |
| Personnel → Core | 9 | `employee_import_batches → users`, `employee_organizational_assignments → users`, `employee_supervisors → users`, `employees → users`, `overtime_requests → users`, `performance_evaluations → users`, `skill_history → users`, `teams → users`, `training_records → users` |
| Inventory → Personnel | 8 | `asset_assignments → employees`, `asset_audit_items → employees`, `asset_audit_items → employees`, `asset_disposals → employees`, `asset_maintenances → employees`, `asset_transfers → employees`, `asset_transfers → employees`, `assets → employees` |
| Quality → Personnel | 8 | `quality_calibration_sessions → employees`, `quality_coaching_commitments → employees`, `quality_coaching_sessions → employees`, `quality_evaluations → employees`, `quality_evaluator_assignments → teams`, `quality_improvement_plans → employees`, `quality_interactions → employees`, `quality_manual_interactions → employees` |
| Wfm → Personnel | 8 | `approved_intraday_periods → teams`, `intraday_activities → employees`, `leave_requests → employees`, `schedule_exceptions → employees`, `temporal_assignments → employees`, `temporal_assignments → teams`, `weekly_schedule_assignments → employees`, `weekly_team_assignments → teams` |
| Personnel → Organization | 7 | `employee_disabilities → disability_types`, `employee_diseases → disease_types`, `employee_organizational_assignments → organizational_units`, `employee_positions → positions`, `employees → departments`, `employees → positions`, `rotation_records → organizational_units` |
| Wfm → Core | 6 | `leave_request_approvals → users`, `schedule_exceptions → users`, `shift_swap_approvals → users`, `shift_swap_requests → users`, `shift_swap_requests → users`, `temporal_assignments → users` |
| Analytics → Personnel | 5 | `analytics_employee_snapshot → employees`, `analytics_employee_snapshot → employees`, `analytics_employee_snapshot → employment_statuses`, `analytics_employee_snapshot → teams`, `historical_shrinkage → employees` |
| Connect → Personnel | 5 | `agent_call_performance → employees`, `agent_realtime_states → employees`, `agent_state_transitions → employees`, `call_records → employees`, `chat_records → employees` |
| Filesystem → Core | 4 | `file_shares → users`, `file_shares → users`, `files → users`, `folders → users` |
| Operations → Personnel | 4 | `agent_daily_metrics → employees`, `agent_interval_metrics → employees`, `attendance_incidents → employees`, `queue_skills → skills` |
| Workflows → Core | 4 | `workflow_approvals → users`, `workflow_delegations → users`, `workflow_delegations → users`, `workflow_requests → users` |
| Helpdesk → Core | 3 | `helpdesk_ticket_comments → users`, `helpdesk_tickets → users`, `helpdesk_tickets → users` |
| Knowledge → Core | 3 | `knowledge_article_versions → users`, `knowledge_articles → users`, `knowledge_articles → users` |
| Notification → Core | 3 | `notification_channel_accounts → users`, `notification_link_challenges → users`, `notification_log_recipients → users` |
| Operations → Connect | 3 | `alert_events → call_queues`, `queue_daily_metrics → call_queues`, `queue_skills → call_queues` |
| Operations → Core | 3 | `alert_events → users`, `alert_events → users`, `attendance_incidents → users` |
| Analytics → Core | 2 | `capacity_plans → users`, `forecast_versions → users` |
| Analytics → Organization | 2 | `analytics_employee_snapshot → departments`, `analytics_employee_snapshot → positions` |
| Organization → Core | 2 | `organizational_unit_responsibilities → users`, `organizational_units → users` |
| Quality → Filesystem | 2 | `quality_interactions → files`, `quality_manual_interactions → files` |
| Audit → Core | 1 | `audit_logs → users` |
| Communications → Personnel | 1 | `shoutouts → employees` |
| Connect → Core | 1 | `uploaded_files → users` |
| Connect → Organization | 1 | `connect_organizational_unit_mappings → organizational_units` |
| Core → Organization | 1 | `user_organizational_scopes → organizational_units` |
| Documentation → Core | 1 | `documentation_articles → users` |
| Knowledge → Directory | 1 | `knowledge_articles → directory_units` |
| Organization → Personnel | 1 | `organizational_unit_responsibilities → employees` |
| Personnel → Geo | 1 | `employees → townships` |
| Wfm → Organization | 1 | `weekly_team_assignments → organizational_units` |

> Detalle por constraint (nombre exacto, `ON DELETE`, definición SQL) en `schema-audit.json` → `cross_module_foreign_keys`.

## 4. Lectura de acoplamiento

- **Referencias compartidas esperadas:** FKs a `users` (actor/auditoría), `employees`/`teams` (persona/equipo) y `organizational_units` (estructura).
- **Pares de mayor volumen:** `Inventory → Core` (37), `Quality → Core` (33), `Inventory → Organization` (18), `Quality → Connect` (11), `Communications → Core` (9), `Personnel → Core` (9), `Inventory → Personnel` (8), `Quality → Personnel` (8), `Wfm → Personnel` (8).
- **Objetivos Fase 4:** sustituir accesos directos a modelos de otros módulos por contratos/read models, empezando por `Inventory`, `Quality` y `Wfm` (mayor acoplamiento con Core/Organization/Connect/Personnel).
- No se cambian FKs de dominio en Sprint 2.1 salvo `alert_events.employee_id` (corrección de semántica, D-01).
