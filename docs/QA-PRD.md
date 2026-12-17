# PRD — Módulo de Calidad (QA) / `QualityModule`

> **Estado:** implementado · **Fecha:** 2026-12-15
> **Código:** `app/Modules/QualityModule/` (352 archivos, 33 migraciones, 30 rutas `quality.*`, 30 componentes Livewire)
> **Documentos base:** `docs/QA-Module.md`, `docs/modules/quality-operational-sop.md`
> **Audiencia:** producto, QA, supervisores, ingeniería.

## 1. Propósito

Convertir la evaluación de interacciones en un ciclo de mejora continua:

```
Interacción → Evaluación → Hallazgo → Feedback/Coaching → Plan de mejora → Seguimiento → Verificación → Calibración → Inteligencia
```

El módulo es dueño de la **interpretación de calidad**. No duplica colas, llamadas, personas, reportes, auditoría ni diseño: los consume de sus módulos dueños.

## 2. Alcance

### Dentro
- Bandeja y estación de evaluación sobre `call_records` reales.
- Formularios versionados, criterios versionados, hallazgos críticos con impacto configurable.
- Muestreo por cola/agente/período con metas y cumplimiento.
- Coaching, compromisos, seguimientos, planes de mejora y verificación.
- Calibración ciega con comparación, discrepancias, acuerdos, recomendaciones y cierre inmutable.
- Panel operativo e inteligencia descriptiva (tendencias, recurrencia, efectividad de coaching).

### Fuera (consume, no implementa)
| Necesidad | Dueño | Uso desde QA |
|---|---|---|
| Colas, canales, `call_records` | `ConnectModule` | `CallRecord`, `CallQueue`, `call_queues.is_quality_evaluable` |
| Agentes, equipos | `PersonnelModule` | `employees`, `teams` |
| Usuarios, roles | `CoreModule` + Spatie | permisos `quality.*` |
| Exportación PDF/XLS | `ReportingModule` | `GeneratePdfReportAction`, `GenerateXlsReportAction`, permiso `reports.export` |
| Auditoría | `AuditModule` | `AuditLog::log()` en reapertura, publicación, acuerdos, cierre |
| Data mart | `AnalyticsModule` | `fact_quality`, corregido a ULID |
| Exploración ad-hoc | `OperationsModule` | enlace a `DataExplorer`, no segundo motor |

## 3. Usuarios y permisos

| Rol | Capacidad |
|---|---|
| `quality-admin` / `admin` | Configuración total: formularios, criterios, hallazgos, colas, cierre calibración |
| `quality-coordinator` | Supervisión, métricas, calibración, coaching y planes |
| `quality-evaluator` | Evaluar asignadas, participar en calibración |
| `quality-supervisor` / `supervisor` | Ver su equipo, feedback, seguimiento, reasignar |
| agente | Solo sus evaluaciones completadas y feedback autorizado (por enlace/notificación, sin grupo Calidad en sidebar) |
| `auditor` | Solo lectura de evidencias, resultados, comparaciones |

Permisos existentes (`RolesAndPermissionsSeeder` + `QualityRole`): `quality.evaluations.view/create/delete/assign/evaluate/reopen/review`, `quality.feedback.create` (legacy), `quality.calibrations.view/create/compare/discuss/resolve/agreements.manage/recommendations.manage/close/result.view`, `quality.criteria.view/create/update`, `quality.forms.view/manage`, `quality.redflags.view/manage`, `quality.coaching.view/manage`, `quality.queues.manage`, `quality.dashboard.view`, `quality.analytics.view` (+ `reports.export`, `call_queues.manage` reutilizados).

Alcance de datos: el menú oculta, las Policies autorizan. `Evaluation::scopeVisibleTo()` (`app/Modules/QualityModule/Models/Evaluation.php:180`): global QA ve todo; resto ve asignadas + equipo visible vía `QualityAccessService` + propias completadas como agente. Calibración: solo facilitador/creador/participantes (`Models/CalibrationSession.php:151`).

## 4. Navegación

Prefijo `/quality`, nombre `quality.` (`Providers/ModuleServiceProvider.php:113`). Sidebar `Calidad` (`app/Shared/Helpers/MenuHelper.php:128`):

```
Panel de Calidad → quality.dashboard (/panel)
Inteligencia de Calidad → quality.intelligence (/inteligencia)
Evaluaciones → quality.evaluations.index (/evaluaciones)
Calibración → quality.calibrations.index (/calibraciones)
Coaching y Feedback → quality.coaching.index (/coaching)
Administración de QA →
  Formularios → quality.forms.* (/formularios)
  Criterios → quality.criteria.* (/criterios)
  Hallazgos críticos → quality.red-flags.index (/hallazgos)
  Configuración por cola → quality.queues.criteria (/colas/criterios)
```

Vistas no-menú (se accede desde tabla/detalle/botón): `evaluations.create/show/result`, `coaching.create/show/follow-up`, `coaching.plans.*`, `forms.create/edit/builder/show`, `calibrations.create/show/compare/evaluate`, `feedback.create` (legacy), `calibrations.legacy`.

## 5. Capacidades

### 5.1 Evaluaciones — bandeja, selector, estación, resultado
- **Bandeja** `EvaluationIndex` (`Livewire/EvaluationIndex.php`): filtros estado/fecha/agente/equipo/cola/evaluador/canal/resultado/hallazgo/alcance (`all/mine/unassigned` + `Pendientes de inicio`, `Vencidas`). Acciones: evaluar, continuar, ver, reasignar (conserva `due_at`), anular. `evaluation_purpose=operational` siempre filtrado; calibración no aparece aquí.
- **Selector** `InteractionSelector` + `FindEligibleCallRecordsAction` (`Actions/Interactions/`): solo llamadas cerradas elegibles dentro de alcance y fuera de exclusiones. Reserva idempotente (`StartEvaluationAction`): 1 evaluación activa por `call_record_id` (índice único parcial). Muestreo manual + aleatorio según `SamplingStrategy` de la cola; `Estratificado`/`Por riesgo` bloqueadas por diseño actual.
- **Estación** `EvaluationStation` (`Livewire/EvaluationStation.php`): dos paneles (contexto llamada + formulario QA) + barra persistente (score, progreso, guardar borrador, finalizar). Respuestas por criterio: `EvaluationAnswer` (`Enums/EvaluationAnswer.php:7`): `cumple / parcial / no_cumple / no_aplica`. Comentarios/evidencias obligatorias según configuración, hallazgos críticos visibles con prominencia (no solo color).
- **Resultado** `EvaluationResult` + `BuildEvaluationResultAction`: vista lectura (mismo componente en modo lectura, no Blade divergente): score final, clasificación, score por categoría, incumplidos, fortalezas, historial, feedback/sesiones/planes vinculados, descarga PDF vía `ReportingModule`.
- **Ciclo de vida separado** (no un solo enum):
  - Evaluación `EvaluationStatus` (`Enums/EvaluationStatus.php:7`): `pending → in_progress → completed → voided`
  - Revisión `ReviewStatus`: `none/requested/in_review/approved/rejected`
  - Feedback `FeedbackStatus`: `none/pending/scheduled/delivered/closed`
  - Calibración `CalibrationStatus`: `none/pending/in_calibration/agreed`

### 5.2 Scoring — regla crítica
`Services/QualityScoringService.php:28`:

```
peso_efectivo = peso_criterio × peso_sección (sección sin peso = 1)
score_base = round(puntos_obtenidos / peso_aplicable) × 100   (N/A excluido de numerador y denominador)
score_final = clamp(score_base − Σ penalty, cap_mínimo)
requires_review = true si algún hallazgo es requires_review
```

- `Parcial` = 50% configurable (`config('quality.scoring.partial_credit_percentage')`, `Enums/EvaluationAnswer.php:43`).
- Se persiste `score, score_base, score_final, max_score_applicable, classification` + snapshot por score (`EvaluationScore` + `FormCriterion` + versión) y snapshot de impacto por hallazgo (`EvaluationRedFlag`: `impact_type/value/penalty_applied`). Un cambio futuro del catálogo no altera el histórico.
- Hallazgos `FindingImpact` (`Enums/FindingImpact.php:7`): `penalty` (resta), `cap` (techo), `flag_only` (alerta), `requires_review` (fuerza revisión).

### 5.3 Formularios, criterios, hallazgos, config por cola
- **Formularios** `Form → FormVersion → FormSection → FormCriterion` (`Models/Form*.php`): metadatos + builder (secciones, criterios, pesos, escalas, N/A, clasificación 0-100). Ciclo `draft → in_review → published → obsolete → archived`. Publicado inmutable: se clona nueva versión. `BootstrapFormsFromQueueCriteriaAction` migra `quality_queue_criteria` legacy. UI: `FormIndex/FormForm/FormBuilder/FormShow`.
- **Criterios** `Criteria + CriteriaVersion`: catálogo reutilizable versionado (código, nombre, categoría, tipo, escala, peso default, crítico). UI `CriteriaList/CriteriaForm/CriteriaShow`.
- **Hallazgos** `RedFlagCriteria` (catálogo único, 11 registros seed) + `FormRedFlag` (asociación formulario/cola). UI `RedFlagIndex`. No existe segundo catálogo de "criterios críticos".
- **Config por cola** `QueueConfiguration + SamplingTarget` + `QueueQualityConfig` (`Livewire/QueueQualityConfig.php`): solo lista `call_queues` con `is_quality_evaluable=true` (QA no crea colas). Define formulario publicado + vigencia + estrategia muestreo + hallazgos aplicables + meta por agente/cola/período + exclusiones (agentes, subtipos, teléfonos). `CalculateSamplingComplianceAction` alimenta Panel.

### 5.4 Coaching y planes de mejora
Flujo: `evaluación completed → sesión coaching → compromisos → seguimiento → plan mejora → verificación`.

- `CoachingSession` (`Models/CoachingSession.php:15`): `evaluation_id, employee_id, owner_id, status, scheduled_at/completed_at/follow_up_at, strengths/opportunities/notes/agreements, agent_acknowledged`. 1 activa por evaluación (índice parcial). Vínculos a criterios y red flags origen.
- `CoachingCommitment + CommitmentProgressEntry`: compromiso con `due_date`; vencido derivado (sin estado persistido `overdue`); progreso solo por inserción.
- `CoachingSessionFollowUp`: seguimientos operacionales.
- `ImprovementPlan + ImprovementPlanAction + ImprovementPlanFollowUp + ImprovementVerification`: problema, objetivo, indicador medible, acciones, responsable, fecha límite, evaluaciones de seguimiento, resultado `mejora verificada / no verificada`.
- Coaching sincroniza `evaluation.feedback_status`: `scheduled/delivered/closed`. `quality.feedback.create` se conserva como feedback rápido legacy.
- Rutas: `coaching.index/create/show/follow-up`, `coaching.plans.index/create/show`. Sin notificación automática de vencimiento (deuda F2).

### 5.5 Calibración — consistencia sin mutar el original
Flujo: `operativa completed → sesión → participantes → evaluación ciega independiente → readiness → habilitar comparación (reviewing) → discrepancias → discusión/resolución → acuerdos+posturas → recomendaciones → resultado formal → cierre (completed, inmutable)`.

- **Sesión** `CalibrationSession` (`Models/CalibrationSession.php:19`): `code/title/type/status/call_record_id/employee_id/queue_id/source_evaluation_id/form_version_id(f congelado)/facilitator_id/score_threshold/comparison_unlocked_at/closing_notes`. Estados (`Enums/CalibrationSessionStatus.php:7`): `draft → scheduled → in_progress → reviewing → completed` (+ `cancelled`). Solo 1 activa por evaluación origen.
- **Participantes**: `role=facilitator/evaluator/observer`, `status=assigned/submitted/withdrawn`. Evaluación propia `purpose=calibration` reutilizando `EvaluationStation + SaveDraft/Finalize` (`StartCalibrationParticipantEvaluationAction`, `FinalizeCalibrationParticipantEvaluationAction`). Ciega: sin ver respuestas/scores ajenos. Readiness = ≥2 evaluadores activos con evaluación propia completada y asociada, sesión `in_progress`.
- **Comparación** `BuildCalibrationComparisonAction` (`Actions/Calibrations/`): scores base/final, clasificación, N/A, red flags, min/max/rango/media/mediana, diferencia absoluta media entre pares, por sección/criterio, evidencias, concordancia. Media/mediana descriptivas, nunca score oficial. Transición explícita `TransitionCalibrationSessionToReviewingAction` (lock + revalida readiness + `comparison_unlocked_at` + auditoría).
- **Discrepancias** `DetectCalibrationDiscrepanciesAction`: tipos `score_divergence/response_divergence/na_divergence/red_flag_divergence/evidence_divergence`; fingerprint determinista + restricción única; re-detección actualiza sin duplicar; sin discrepancias solo-textuales ni con datos incompletos.
- **Resolución/discusión**: estados `open → discussed → resolved/unresolved` (`Enums/CalibrationDiscrepancyStatus.php`); exige decisión + justificación + responsable; historial en `CalibrationDiscussionEntry`; no modifica evaluaciones.
- **Acuerdos** `CalibrationAgreement + Stance + pivote discrepancias`: tipos `consensus/facilitator_decision/no_consensus/follow_up_required`; vincula criterio/sección/discrepancias/interpretación/respuesta acordada/evidencia; posturas `accepts/disagrees/abstains` (desacuerdo exige justificación; consenso no admite desacuerdos; cierre exige ≥1 postura por acuerdo).
- **Recomendaciones**: tipos `criterion_clarification/response_interpretation/penalty_application/na_usage/red_flag_identification/evidence_requirement/instructions_update/form_review/evaluator_training/other`; estados `open/in_review/addressed/dismissed/deferred`; prioridad `low/medium/high`; con responsable/seguimiento. No crean versiones de formulario automáticamente.
- **Resultado** `CalibrationResult`: único por sesión, snapshot JSON reproducible (participantes, comparación, discrepancias, discusión, acuerdos, recomendaciones, resumen, conteos, criterios comparables/incompletos, rango). Consenso opcional con justificación obligatoria. Congelado en cierre (`frozen_at`).
- **Cierre** `CloseCalibrationSessionAction`: valida reviewing + readiness + discrepancias con desenlace final + acuerdos/posturas + recomendaciones + consenso justificado + resultado generado + permiso `quality.calibrations.close`. Efecto `reviewing → completed`, idempotente, auditado. Sin reapertura ordinaria (fuera de alcance).
- UI: `CalibrationIndex/Create/Show` + `CalibrationCompare` + `CalibrationReview` embebido en `Show` (progreso, discusión, resolución, acuerdos, recomendaciones, preview resultado, cierre, resultado congelado).

### 5.6 Panel e inteligencia
- **Panel** `QualityDashboard + BuildQualityDashboardAction`: operativo (hoy): KPI promedio, planificadas/completadas/pendientes, cumplimiento muestreo, hallazgos críticos, feedback pendiente, distribución equipo/cola, tendencia semanal/mensual, top criterios incumplidos, alertas/tareas. Filtros: período, equipo, cola, agente, evaluador, canal.
- **Inteligencia** `QualityIntelligence` (`Livewire/QualityIntelligence.php`) + `Actions/Intelligence/`: `AnalyzeQualityTrends`, `DetectRecurringFindings`, `AnalyzeCoachingEffectiveness`, `DetectQualityRiskSignals`, `IdentifyImprovementOpportunities` sobre `BuildAnalyticalBaseQueryAction`. Regla SOP: validar `n` y limitaciones; señales = apoyo a revisión humana, nunca disparan acciones automáticas. Fuente OLTP con `with()` (sin N+1); `fact_quality` solo tras corrección ULID.
- Frontera: Panel = operativo; Inteligencia/Indicadores = histórico-comparativo. No duplicar widgets ni crear `quality.reports.*` (exportar vía `ReportingModule`).

## 6. Datos — entidades y tablas reales

| Entidad | Tabla | Notas |
|---|---|---|
| Evaluación | `quality_evaluations` | + `call_record_id, form_version_id, score_base/final, max_score_applicable, assigned_to/due_at, review/feedback/calibration_status, evaluation_purpose, reopened_at/by` |
| Score por criterio | `quality_evaluation_scores` | + evidencia y snapshot |
| Hallazgo en evaluación | `quality_evaluation_red_flags` | snapshot impacto aplicado |
| Feedback legacy | `quality_feedback` | texto por evaluación, conservado |
| Formulario | `quality_forms → quality_form_versions → quality_form_sections → quality_form_criteria (+ quality_form_red_flags, quality_form_classifications)` | versionado inmutable |
| Criterio | `quality_criteria + quality_criteria_versions` | catálogo versionado |
| Hallazgo catálogo | `quality_red_flag_criteria` | único, con `impact_type/value` |
| Cola config + muestreo | `quality_queue_configurations + quality_sampling_targets` (+ legacy `quality_queues`, `quality_queue_criteria`) | QA consume `call_queues` |
| Coaching | `quality_coaching_sessions + quality_coaching_session_criteria/red_flags + quality_coaching_commitments + quality_commitment_progress_entries + quality_coaching_session_follow_ups` | 1 activa por evaluación |
| Mejora | `quality_improvement_plans + quality_improvement_plan_evaluations/sessions + quality_improvement_plan_actions + quality_improvement_plan_follow_ups + quality_improvement_verifications` |  |
| Calibración | `quality_calibration_sessions + quality_calibration_participants + quality_calibration_discrepancies + quality_calibration_discrepancy_participants + quality_calibration_discussion_entries + quality_calibration_agreements + quality_calibration_agreement_stances/discrepancies + quality_calibration_recommendations + recommendation_discrepancies + quality_calibration_results` (+ legacy `quality_calibration_log`) |  |
| Identidad | ULID (`BaseModel`) | `fact_quality.source_evaluation_id` debe ser `char(26)`, no `bigint` |

Retirado: `clip_id` (`processed_clips` inexistente) → usar `call_record_id` FK.

## 7. Eventos, jobs, notificaciones

Events → Listeners (`Providers/ModuleServiceProvider.php:177`): `EvaluationCreated → SendEvaluationNotification + UpdateQueueScoreAverages + LogEvaluationAudit`; `FeedbackAdded → LogFeedbackAudit`; `CriteriaVersionCreated → LogCriteriaVersionCreated`; `CoachingSessionScheduled/Completed → Send*Notification`; `CoachingCommitmentAssigned → SendCommitmentAssignedNotification`; `ImprovementPlanCreated → SendImprovementPlanCreatedNotification`. `EvaluationObserver` para efectos laterales. `RecalculateQueueStats` job. Notificaciones `EvaluationNotification`, `CoachingNotification`.

## 8. Criterios de aceptación (PRD)

- [ ] Evaluación nace de `call_record` elegible real; duplicado activo por interacción imposible.
- [ ] Score reproduce pesos + parcial + N/A + penalización/cap; `score_base/final` auditables contra snapshots.
- [ ] Hallazgo crítico genera alerta/revisión según regla sin mutar histórico.
- [ ] Evaluación completada puede producir coaching → compromisos → seguimiento → plan → verificación.
- [ ] Calibración preserva operativa y snapshots; resultado congelado reproducible.
- [ ] Agente solo ve lo propio completado; supervisor su equipo; QA global todo.
- [ ] Formulario publicado inmutable; evaluaciones referencian versión congelada.
- [ ] `php artisan test` QA verde; sin N+1 en bandeja/estación/resultado/panel; `pint` limpio; `MenuHelperTest` verde; rutas con `can:` alineado; auditoría en reapertura/publicación/acuerdo/cierre.

## 9. Deuda y riesgos conocidos

1. Ramas `feature/QA-F*` sin merge a `develop` verificado; migraciones F3.3/F3.4 en batches 6-8 solo dev — exigir backup + `migrate:status` antes de prod.
2. Suite global con ~24 fallos preexistentes ajenos a QA (último reporte doc: `932 passed, 24 failed`).
3. `call_records=0, evaluations=0` en dev — sin validación con volumen real.
4. Fuera de alcance pendiente: notificaciones de vencimiento, CRUD visual clasificaciones/exclusiones, reapertura de calibración completada, auto-versionado de formularios desde recomendaciones, `Store*Action` legacy por retirar.
5. SOP operativo vigente en `docs/modules/quality-operational-sop.md` (guías por rol, escalamiento, vencimientos manuales).

## 10. Referencias

- Diseño detallado y decisiones por fase: `docs/QA-Module.md` (§15-20).
- Operación diaria por rol: `docs/modules/quality-operational-sop.md`.
- Rutas: `app/Modules/QualityModule/Routes/web.php:1`.
- Scoring: `app/Modules/QualityModule/Services/QualityScoringService.php:28`.
- Acceso: `app/Modules/QualityModule/Models/Evaluation.php:180`, `app/Modules/QualityModule/Models/CalibrationSession.php:151`.
- Menú: `app/Shared/Helpers/MenuHelper.php:128`.
