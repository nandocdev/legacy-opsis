# Proceso mixto: ACD automático + clip manual con metadata automática + clip manual con metadata manual

## 1. Definición del proceso mixto

El módulo QA debe soportar **tres modos de origen de interacción**, conviviendo en la misma bandeja, estación y reporte:

| Modo                                  | Origen                          | Clip                       | Metadata                                                       | Cuándo aplica                                                                                        |
| ------------------------------------- | ------------------------------- | -------------------------- | -------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| **A — ACD automático**                | `call_records` de ConnectModule | Automático (grabación ACD) | Automática (`call_record`)                                     | Colas con grabación automática integrada                                                             |
| **B — Clip manual + metadata ACD**    | Clip extraído de OBS            | Manual (subido)            | Automática desde `call_record` (agente, cola, fecha, duración) | Colas con ACD pero sin grabación integrada; el evaluador extrae el clip pero el `call_record` existe |
| **C — Clip manual + metadata manual** | Clip extraído de OBS            | Manual (subido)            | Manual (agente, cola, fecha, duración, rango OBS)              | Colas sin ACD o llamadas fuera de ACD; todo manual                                                   |

**Regla de oro:** los tres modos producen una **`Evaluation`** que referencia una **`Interaction`** abstracta. La `Interaction` tiene un `source_type` (`acd`, `manual_clip_with_acd`, `manual_clip_manual_metadata`) y **materializa** sus metadatos (`agent_employee_id`, `queue_id`, `call_started_at`, `call_duration_seconds`) al crear: copia desde `call_record` en modos A/B, desde el formulario manual en modo C. Lectura siempre local, sin joins condicionales.

**Decisiones cerradas (2026-12-15):** Storage = clip subido a QA vía `FilesystemModule` · Inventario = colas `CSQ_*` con `is_quality_evaluable=true` · Asignación = `team × período` (sin `queue_id`).

---

## 2. Modelo de datos unificado

### 2.1 Entidad `Interaction` (nueva, abstracta)

En lugar de generalizar `quality_evaluations` con XOR de FKs, se introduce una **tabla puente `quality_interactions`** que unifica los tres modos y simplifica el resto del módulo (evaluación, calibración, muestreo, analítica).

```
quality_interactions
  id (ULID)
  source_type              enum: acd | manual_clip_with_acd | manual_clip_manual_metadata
  call_record_id           FK call_records nullable   -- modos A y B (deprecated en lecturas; solo trazabilidad)
  manual_interaction_id    FK quality_manual_interactions nullable  -- modos B y C
  agent_employee_id        FK employees               -- MATERIALIZADO al crear (A/B: copia de call_record; C: formulario)
  queue_id                 FK call_queues (CSQ_*)     -- MATERIALIZADO al crear
  call_started_at          datetime                   -- MATERIALIZADO al crear
  call_duration_seconds    int                        -- MATERIALIZADO al crear
  file_id                  FK filesystem_files nullable -- B/C: File de FilesystemModule (is_public=false, carpeta QA dedicada)
  clip_duration_seconds    int nullable
  clip_checksum            string nullable            -- SHA-256, deduplicación B/C
  metadata_source          enum: acd | manual         -- de dónde salieron los metadatos
  created_by_user_id       FK users nullable          -- quién cargó (B/C)
  created_at / updated_at
  CONSTRAINT chk_source CHECK (
    (source_type = 'acd' AND call_record_id IS NOT NULL AND manual_interaction_id IS NULL) OR
    (source_type = 'manual_clip_with_acd' AND call_record_id IS NOT NULL AND manual_interaction_id IS NOT NULL) OR
    (source_type = 'manual_clip_manual_metadata' AND call_record_id IS NULL AND manual_interaction_id IS NOT NULL)
  )
```

**Índices únicos parciales para deduplicación operativa:**
- `WHERE source_type = 'acd' AND evaluation_purpose = 'operational'` → 1 activa por `call_record_id` (comportamiento actual).
- `WHERE source_type IN ('manual_clip_with_acd','manual_clip_manual_metadata') AND evaluation_purpose = 'operational'` → 1 activa por `clip_checksum` (evita mismo segmento OBS dos veces).

### 2.2 Entidad `ManualInteraction` (nueva, solo para modos B y C)

```
quality_manual_interactions
  id (ULID)
  file_id                  FK filesystem_files  -- File de FilesystemModule (UploadFileAction, is_public=false)
  source_file_path         string            -- archivo OBS fuente (referencia operativa, no se reproduce)
  source_time_range        string nullable   -- "00:12:30-00:18:45"
  clip_duration_seconds    int
  clip_checksum            string            -- SHA-256 calculado al subir, deduplicación B/C
  agent_employee_id        FK employees nullable  -- B: null (se copia de call_record a Interaction); C: obligatorio
  queue_id                 FK call_queues nullable -- B: null; C: obligatorio (solo CSQ_* evaluables)
  call_started_at          datetime nullable      -- B: null; C: obligatorio
  call_duration_seconds    int nullable           -- B: null; C: obligatorio
  extracted_by_user_id     FK users
  extracted_at             datetime
  notes                    text nullable
  data_classification      enum: internal | confidential | pii
  retention_until          date nullable
  consent_reference        string nullable
  created_at / updated_at
```

**Regla:** en modo B, `ManualInteraction` solo guarda el clip (`file_id`) y su origen OBS; `Interaction` materializa metadatos copiados de `call_record`. En modo C, `ManualInteraction` guarda clip + metadatos manuales y `Interaction` los copia. **Storage decidido:** clip subido a QA vía `FilesystemModule/UploadFileAction` (disco `local`, carpeta QA dedicada, `is_public=false`, validación mime audio/video + tamaño). Reproductor con ruta firmada + policy; sin acceso vía `FileBrowser/DownloadCenter`. Cuota: eximir cuenta/servicio QA o subir `StorageQuota` del rol evaluador. `clip_path` string no se usa.

### 2.3 `quality_evaluations` simplificado

```
quality_evaluations
  ...
  interaction_id   FK quality_interactions   -- reemplaza call_record_id y clip_id
  ...
```

**Beneficio:** `Evaluation` deja de saber de ACD vs. manual. Todo el módulo (estación, resultado, calibración, muestreo, analítica) lee `interaction_id` y metadatos materializados en `Interaction`. El índice único parcial por `call_record_id` se mueve a `Interaction`.

**Migración:** `call_record_id` actual en `quality_evaluations` se migra a `interaction_id` creando una `Interaction` modo A por cada evaluación existente. `call_record_id` en `quality_evaluations` se conserva **deprecated una fase** (solo lectura/backfill) antes del drop. `clip_id` retirado no vuelve; `manual_interaction_id` vive en `Interaction`.

### 2.4 `calibration_sessions` ajustado

```
quality_calibration_sessions
  ...
  interaction_id   FK quality_interactions   -- reemplaza call_record_id
  ...
```

La sesión congela la `Interaction` (y su `form_version_id`), no el `call_record` directo. Los tres modos son calibrables.

---

## 3. Flujo por modo

### 3.1 Modo A — ACD automático (sin cambios funcionales)

```
ConnectModule sincroniza call_records
  → FindEligibleInteractionsAction (source_type = acd)
  → InteractionSelector muestra llamadas elegibles
  → StartEvaluationAction crea Interaction (modo A) + Evaluation
  → EvaluationStation con reproductor ACD
  → FinalizeEvaluationAction
  → Resultado + reporte
```

**Cambio:** `FindEligibleCallRecordsAction` se generaliza a `FindEligibleInteractionsAction` y filtra `source_type = acd` cuando el evaluador elige "desde ACD".

### 3.2 Modo B — Clip manual + metadata ACD

```
Evaluador busca call_record elegible (ACD existe, grabación no integrada)
  → Selecciona call_record
  → Sistema muestra metadatos ACD (agente, cola, fecha, duración) en solo lectura
  → Evaluador sube clip extraído de OBS + rango OBS fuente
  → Sistema calcula checksum, valida cola tiene formulario publicado
  → StartEvaluationAction crea ManualInteraction (clip) + Interaction (modo B) + Evaluation
  → EvaluationStation con reproductor del clip subido + metadatos ACD
  → FinalizeEvaluationAction
  → Resultado + reporte (metadatos desde call_record, clip desde ManualInteraction)
```

**Regla:** el `call_record` debe existir y ser elegible. Si no existe, el evaluador debe usar modo C. El sistema **no permite** modo B sin `call_record_id`.

### 3.3 Modo C — Clip manual + metadata manual

```
Evaluador elige "Carga manual de clip"
  → Formulario: subir clip + metadatos (agente, cola, fecha/hora, duración, rango OBS, notas)
  → Sistema valida: agente existe, cola tiene is_quality_evaluable=true y formulario publicado
  → Sistema calcula checksum, verifica deduplicación
  → StartEvaluationAction crea ManualInteraction (clip + metadata) + Interaction (modo C) + Evaluation
  → EvaluationStation con reproductor del clip + metadatos manuales
  → FinalizeEvaluationAction
  → Resultado + reporte (metadatos desde ManualInteraction)
```

**Regla:** la cola debe tener `QueueQualityConfig` con formulario publicado vigente. Si el evaluador elige cola sin formulario, se bloquea. El agente debe existir en `employees` y estar activo.

---

## 4. Selector de interacción unificado

`InteractionSelector` con **tres pestañas** (o un selector de modo):

| Pestaña         | Fuente                                    | Acción                                          |
| --------------- | ----------------------------------------- | ----------------------------------------------- |
| **Desde ACD**   | `call_records` elegibles                  | Seleccionar → modo A                            |
| **Clip + ACD**  | `call_records` elegibles + subida de clip | Seleccionar `call_record` → subir clip → modo B |
| **Clip manual** | Formulario libre                          | Subir clip + metadatos → modo C                 |

**Validaciones comunes:**
- Cola con `is_quality_evaluable = true` y `QueueQualityConfig` vigente.
- Formulario publicado para la cola.
- Agente activo en `employees`.
- Deduplicación por `clip_checksum` (modos B/C) o `call_record_id` (modo A).
- Permiso `quality.evaluations.create` + alcance (team asignado).

**Regla de alcance:** en modo B/C, el evaluador solo puede cargar clips de agentes de sus teams asignados (`QualityEvaluatorAssignment`, ver §6). En modo A, el alcance actual (`scopeVisibleTo`) se mantiene.

---

## 5. Muestreo mixto

El muestreo debe operar en **dos semánticas** según el modo dominante de la cola:

| Modo de cola      | Semántica de muestreo                                                                       | Cálculo                                                 |
| ----------------- | ------------------------------------------------------------------------------------------- | ------------------------------------------------------- |
| **ACD** (modo A)  | Muestreo aleatorio/estratificado sobre `call_records` elegibles                             | `CalculateSamplingComplianceAction` actual              |
| **Mixto** (A + B) | Universo = `call_records` elegibles; clips B son evaluaciones del universo                  | Cumplimiento = evaluaciones A+B / meta                  |
| **Manual** (C)    | Muestreo **declarativo**: el evaluador declara N llamadas evaluadas por agente/cola/período | Cumplimiento = declarado / meta, etiquetado "declarado" |

**Regla de configuración:** `QueueQualityConfig` agrega `sampling_mode` (`acd | mixed | manual`, default `acd`) y `sampling_strategy` se aplica solo en `acd`/`mixed`. En `manual`, la estrategia se ignora y el KPI se etiqueta "cumplimiento declarado" (autoinforme, fuera de agregados ACD).

Colas `CSQ_*` evaluables hoy (`is_quality_evaluable=true`): `CSQ_CANCELACION_CITAS, CSQ_CENTRO_CONTACTO, CSQ_CONFIRMACION_CITAS, CSQ_FARMACIA, CSQ_INFORMACION_GENERAL, CSQ_Outbound_Cobros, CSQ_QUEJAS, CSQ_SIPE`. Pendiente mapa por CSQ: A (grabación ACD integrada) vs B (ACD sin grabación) vs C (sin ACD). Sin `call_records` poblados, A/B no operan.

**Impacto en Panel:** el widget de cumplimiento muestra la etiqueta según `sampling_mode` de la cola. No se mezclan KPIs de colas ACD con colas manuales en el mismo número agregado; se separan por `sampling_mode`.

---

## 6. Asignación de teams a evaluador (aplica a los tres modos)

```
quality_evaluator_assignments
  id (ULID)
  evaluator_user_id   FK users
  team_id             FK teams            -- asignación team × período (decidido, sin queue_id)
  period_start        date
  period_end          date
  target_evaluations  int nullable
  assigned_by_user_id FK users
  status              enum: active | completed | cancelled
```

**Regla:** el evaluador solo ve en su bandeja interacciones (A/B/C) de agentes de sus teams asignados en el período activo. Esto **complementa** `scopeVisibleTo`. Precedencia: `assigned_to` activo manda sobre assignment vencido (no perder trabajo en curso).

**Alcance:**
- `quality-admin` / `quality-coordinator`: ven todo, asignan.
- `quality-evaluator`: solo sus assignments activos.
- `quality-supervisor`: su equipo + assignments de sus evaluadores.
- `auditor`: solo lectura.
- `agente`: solo sus evaluaciones completadas (sin acceso a clips de otros).

---

## 7. Estación de evaluación unificada

`EvaluationStation` con panel izquierdo leído de **`Interaction` materializado** (no joins condicionales):

| Elemento            | Modo A | Modo B | Modo C |
| ------------------- | ------ | ------ | ------ |
| Reproductor | Grabación ACD | Clip QA (`filesystem_files`, ruta firmada) | Clip QA (`filesystem_files`, ruta firmada) |
| Agente | `interaction.agent_employee_id` | `interaction.agent_employee_id` | `interaction.agent_employee_id` |
| Cola (`CSQ_*`) | `interaction.queue_id` | `interaction.queue_id` | `interaction.queue_id` |
| Fecha/hora | `interaction.call_started_at` | `interaction.call_started_at` | `interaction.call_started_at` |
| Duración | `interaction.call_duration_seconds` | `interaction.call_duration_seconds` | `interaction.call_duration_seconds` |
| Rango OBS | — | `manual_interaction.source_time_range` | `manual_interaction.source_time_range` |
| Archivo OBS fuente | — | `manual_interaction.source_file_path` | `manual_interaction.source_file_path` |
| Notas del extractor | — | `manual_interaction.notes` | `manual_interaction.notes` |
| Checksum | — | `manual_interaction.clip_checksum` | `manual_interaction.clip_checksum` |

**Regla:** el evaluador ve **siempre** el origen del clip (ACD vs. manual) y el rango OBS cuando aplique, para trazabilidad. El reproductor sirve el clip desde storage con política de acceso (evaluador asignado, auditor, quality-admin; **no** agente).

---

## 8. Reporte al operador unificado

`BuildEvaluationResultAction` lee metadatos materializados de `Interaction`:

- Modo A: metadatos copiados de `call_record`; enlace a grabación ACD.
- Modo B: metadatos copiados de `call_record`; clip desde `filesystem_files` + rango OBS.
- Modo C: metadatos copiados de `manual_interaction`; clip desde `filesystem_files` + rango OBS.

**Regla:** el reporte **siempre** indica `source_type` y `metadata_source` para que el agente y el supervisor sepan si la evaluación vino de ACD o de clip manual. El PDF incluye una sección "Origen de la interacción" con:
- Tipo de origen.
- Archivo OBS fuente y rango (B/C).
- Checksum del clip (B/C).
- Evaluador que extrajo (B/C).
- Fecha de extracción (B/C).

**Impacto:** ajuste en `BuildEvaluationResultAction`, plantilla PDF, y `GeneratePdfReportAction` (ReportingModule) para aceptar la fuente unificada.

---

## 9. Calibración mixta

`CalibrationSession` congela `interaction_id` (no `call_record_id`). Los tres modos son calibrables:

- Modo A: sesión sobre `call_record` (comportamiento actual).
- Modo B: sesión sobre `Interaction` modo B; los participantes ven el clip subido + metadatos ACD.
- Modo C: sesión sobre `Interaction` modo C; los participantes ven el clip subido + metadatos manuales.

**Regla:** la evaluación de calibración (`evaluation_purpose = calibration`) se crea con `interaction_id` de la sesión y **no** cuenta para muestreo ni KPI operativos (ya cubierto por el filtro `evaluation_purpose = operational`).

---

## 10. Analítica e inteligencia mixta

`fact_quality` debe incluir:

- `interaction_id` (ULID) como dimensión.
- `source_type` (`acd | manual_clip_with_acd | manual_clip_manual_metadata`) como dimensión.
- `metadata_source` (`acd | manual`) como dimensión.

**Regla:** los KPIs de calidad se calculan sobre `evaluation_purpose = operational` y se **segmentan por `source_type`** cuando sea relevante (ej. comparar calidad ACD vs. manual). No se mezclan muestreos ACD con declarativos en el mismo agregado sin etiqueta.

**Impacto:** `BuildAnalyticalBaseQueryAction` y `QualityIntelligence` deben aceptar filtro `source_type`. El Panel muestra el desglose por origen cuando hay más de un modo activo.

---

## 11. Privacidad, retención y auditoría

Aplica a modos B y C (clips subidos):

- `data_classification` (`internal | confidential | pii`) en `ManualInteraction`.
- `retention_until` date; job de purga de clips vencidos.
- `consent_reference` string nullable (referencia legal).
- Acceso al clip: evaluador asignado, auditor, quality-admin; **no** agente (ve reporte, no clip completo).
- `AuditLog::log()` en: creación de `ManualInteraction`, carga de clip, cambio de metadatos, acceso al clip (opcional), purga.

**Impacto:** nueva deuda de producto/legal; no bloquea F1 pero debe estar en roadmap.

---

## 12. Ajuste al plan de fases

| Fase                                       | Estado actual                               | Ajuste necesario                                                                                                                                                                                          |
| ------------------------------------------ | ------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **F0 — Fundaciones** | Implementado | **Agregar F0.5**: `quality_interactions` (metadatos materializados), `quality_manual_interactions(file_id → FilesystemModule)`, backfill A, `call_record_id` deprecated 1 fase antes del drop, índices únicos parciales, `FindEligibleInteractionsAction`. |
| **F1 — Core QA** | Implementado | **Ajustar**: `InteractionSelector` 3 pestañas; `EvaluationStation` lee `Interaction` + reproductor ruta firmada; `BuildEvaluationResultAction` con origen; `QueueQualityConfig.sampling_mode` (default `acd`). |
| **F1.5 — Asignación de teams** | No existe | `QualityEvaluatorAssignment` (`team × período`, sin `queue_id`), policy, filtro bandeja (`assigned_to` manda sobre assignment vencido), UI asignación. |
| **F1.6 — Muestreo mixto** | No existe | `CalculateSamplingComplianceAction` con `sampling_mode` (`acd|mixed|manual`); etiqueta "declarado" fuera de agregados ACD. |
| **F1.7 — Privacidad y retención de clips** | No existe | Clasificación, `retention_until` + job purga `filesystem_files`, acceso restringido (sin `FileBrowser`), `AuditLog`. |
| **F2 — Coaching**                          | Implementado                                | Sin cambios (referencia evaluación, no interacción).                                                                                                                                                      |
| **F3.1–F3.4 — Calibración**                | Implementado                                | **Ajustar**: `CalibrationSession.interaction_id`; comparación y resultado leen `Interaction`; tres modos calibrables.                                                                                     |
| **F4 — Inteligencia**                      | Implementado según PRD, sin sección en plan | **Ajustar**: `fact_quality` con `interaction_id`, `source_type`, `metadata_source`; filtros por origen; segmentación de KPIs.                                                                             |

---

## 13. Checklist de validación antes de implementar

- [x] Storage: clip subido a QA vía `FilesystemModule` (`UploadFileAction`, `filesystem_files`, `is_public=false`). Pendiente: carpeta QA dedicada + cuota rol QA + ruta firmada.
- [x] Inventario: colas `CSQ_*` (`is_quality_evaluable=true`: `CSQ_CANCELACION_CITAS, CSQ_CENTRO_CONTACTO, CSQ_CONFIRMACION_CITAS, CSQ_FARMACIA, CSQ_INFORMACION_GENERAL, CSQ_Outbound_Cobros, CSQ_QUEJAS, CSQ_SIPE`). Pendiente: mapa por CSQ → A/B/C.
- [x] Asignación: `team × período` (sin `queue_id`). Pendiente: precedencia `assigned_to` vs assignment vencido (propuesta: manda `assigned_to`).
- [ ] ¿`call_records` está poblado en producción para las colas A/B? Si no, modo A/B no aplica hasta que ConnectModule sincronice.
- [ ] ¿El archivo OBS fuente se conserva? ¿Dónde? ¿Por cuánto tiempo? ¿Quién accede?
- [x] ¿El agente evaluado recibe el clip o solo el reporte? Solo reporte; clip restringido (evaluador asignado, auditor, quality-admin).
- [ ] ¿Hay consentimiento legal para grabar y cargar clips con voz de clientes? ¿Política de retención?
- [ ] ¿El muestreo por cola será `acd`, `mixed` o `manual`? Definir por cola antes de tocar `CalculateSamplingComplianceAction`.
- [ ] ¿`fact_quality` necesita `source_type` y `metadata_source`? Impacto en AnalyticsModule.
- [ ] ¿La migración de `call_record_id` → `interaction_id` en `quality_evaluations` y `quality_calibration_sessions` es reversible? Backup + rollback plan (`call_record_id` deprecated 1 fase).

---

## 14. Conclusión

El proceso mixto se resuelve con **tres piezas nuevas** y **dos ajustes**:

**Nuevas:**
1. `quality_interactions` — entidad abstracta con metadatos materializados que unifica los tres modos (evaluación, calibración, muestreo, analítica leen `Interaction`).
2. `quality_manual_interactions` — `file_id → FilesystemModule` + checksum, trazabilidad OBS, clasificación y retención (modos B/C).
3. `quality_evaluator_assignments` — asignación `team × período` (sin `queue_id`).

**Ajustes:**
4. `quality_evaluations.interaction_id` y `quality_calibration_sessions.interaction_id` reemplazan `call_record_id`; índices únicos parciales se mueven a `Interaction` (por `call_record_id` en modo A, por `clip_checksum` en modos B/C).
5. `QueueQualityConfig.sampling_mode` (`acd | mixed | manual`) y `fact_quality.source_type` / `metadata_source` para segmentar KPIs y muestreo.

**Fases a agregar al plan:** F0.5 (Interaction + ManualInteraction), F1.5 (asignación de teams), F1.6 (muestreo mixto), F1.7 (privacidad/retención). **Ajustar** F1, F3 y F4 para leer `Interaction`.

**Regla de oro:** todo el módulo (estación, resultado, calibración, muestreo, analítica) lee metadatos materializados en `Interaction` y **nunca** `call_record_id` directo. `call_record_id` queda como trazabilidad deprecated una fase. Así los tres modos conviven sin ramas divergentes y el día que ConnectModule sincronice más `CSQ_*`, el modo A se activa sin tocar QA.