# Rediseño del módulo de Calidad (QA) — OPSIS

> **Estado:** propuesta ajustada · **Módulo:** `QualityModule`
> **Fecha:** 2026-11-25
> **Base del análisis:** código, migraciones, base de datos y documentación existente.
> **Regla de este documento:** no se asume implementada ninguna funcionalidad que no exista en el repositorio.

---

## 0. Resumen ejecutivo

El objetivo sigue siendo convertir QA en un ciclo de mejora continua:

```
Interacción → Evaluación → Hallazgo → Feedback → Mejora → Seguimiento → Analítica
```

Pero el punto de partida real no es "un módulo con formularios, feedback y calibración", sino **un módulo de evaluación con criterios versionados y cuatro capacidades todavía primitivas**. La propuesta se ajusta a ese estado.

### Qué cambia respecto a la versión anterior de este documento

| Tema                   | Versión anterior                                                 | Versión ajustada                                                                                      |
| ---------------------- | ---------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Fuente de casos de uso | Citaba `modulos-casos-de-uso.md` y `VIEWS_INVENTORY.md`          | Esos archivos **no existen en el repositorio**. El catálogo de casos de uso debe crearse en la Fase 0 |
| Estado del módulo      | Asumía formularios, feedback y calibración evolucionables        | Se documenta qué existe realmente y qué es nuevo                                                      |
| Red Flags              | "Impacto configurable"                                           | Hoy la penalización **se muestra pero no se aplica**; es un bug activo                                |
| Calibración            | "No debe sobrescribir"                                           | Hoy **sobrescribe** el score original                                                                 |
| Colas                  | "No perpetuar la duplicación"                                    | Se confirma la duplicación y se define el mapeo y el dueño único                                      |
| Interacción            | "Seleccionar interacción"                                        | No existe vínculo con `call_records`; `clip_id` apunta a una tabla inexistente                        |
| Navegación             | 25 rutas lógicas como objetivo, sin árbol de sidebar consistente | 6 áreas de trabajo; las vistas de contexto no son ítems del sidebar                                   |
| Analítica              | Vista `quality.reports.index`                                    | Se reutiliza ReportingModule para exportar; no se crea un segundo motor de reportes                   |
| Diseño visual          | Paleta teal propia                                               | Se reutilizan los tokens `wfm-*` existentes (`--color-wfm-tertiary` ya es teal)                       |
| Test                   | "Cobertura validada"                                             | La suite de tests **no corre hoy**; hay que arreglarla antes de tocar QA                              |

### Tres decisiones bloqueantes

Antes de implementar cualquier vista hay que cerrar:

1. **Identidad:** ¿se mantiene ULID (BaseModel actual) o se migra QA a `bigint` como propone `docs/tmp/Model.md`?
2. **Interacción:** ¿se evalúa `call_records` (existe, con `employee_id` y `queue_id`) o clips de videoparser (la tabla no existe en esta BD)?
3. **Colas:** ¿se migran las 11 `quality_queues` a `call_queues` con `is_quality_evaluable`, o se mantiene un mapeo temporal?

---

## 1. Estado verificado del módulo

### 1.1 Inventario real

| Elemento               | Cantidad | Detalle                                                          |
| ---------------------- | -------- | ---------------------------------------------------------------- |
| Rutas                  | 11       | `php artisan route:list --path=quality`                          |
| Componentes Livewire   | 10       | Evaluation, Criteria, Queue, Feedback, Calibration, TeamSelector |
| Vistas Blade           | 10       | `Resources/Views/livewire/*.blade.php`                           |
| Tablas propias         | 10       | `quality_*`                                                      |
| Permisos               | 10       | `quality.*` en `RolesAndPermissionsSeeder`                       |
| Entradas en el sidebar | 2        | `Calidad > Evaluaciones` y `Nueva Evaluación`                    |
| Criterios cargados     | 117      | 117 versiones, 117 asignaciones cola-criterio                    |
| Red Flags cargados     | 11       | Catálogo global, sin asociación por cola                         |
| Evaluaciones           | 0        | Base local; confirmar volumen en producción                      |
| Colas QA               | 11       | `quality_queues` (ULID)                                          |
| Colas Connect          | 8        | `call_queues` (bigint), sin `is_quality_evaluable`               |

### 1.2 Capacidades reales vs. supuestas

| Afirmación habitual                        | Realidad verificada                                         | Evidencia                                                        |
| ------------------------------------------ | ----------------------------------------------------------- | ---------------------------------------------------------------- |
| Existe el concepto de formulario           | No. Solo criterios sueltos asignados a una cola             | `quality_criteria`, `quality_queue_criteria`                     |
| Las escalas son configurables              | No. El form usa un switch Sí/No                             | `evaluation-form.blade.php:45-46`                                |
| Se soporta parcial / N/A                   | No                                                          | `EvaluationFormData` solo guarda `cumple: bool`                  |
| Los Red Flags restan puntos                | **No.** `perdida` se muestra pero no se aplica              | `StoreEvaluationAction.php:23` vs `evaluation-form.blade.php:73` |
| La calibración preserva el original        | **No.** Sobrescribe `score` y cambia estado                 | `StoreCalibrationAction.php:21-34`                               |
| Feedback es un proceso rastreable          | No. Es un `text` por evaluación                             | `quality_feedback`                                               |
| La evaluación se vincula a una interacción | No. `clip_id` apunta a `processed_clips`, tabla inexistente | `2026_07_01_000011_add_clip_id...`                               |
| El dashboard existe                        | No. Hay permiso, no ruta ni vista                           | `quality.dashboard.view`                                         |
| El scoring alimenta analítica              | Roto por tipo de ID                                         | `fact_quality.source_evaluation_id` bigint vs ULID               |
| Las policies limitan por alcance           | No. Solo validan permiso global                             | `EvaluationPolicy.php`                                           |
| La suite de tests pasa                     | No. Falla por migración Postgres en SQLite                  | `tests/TestCase.php` + `AnalyticsModule`                         |

### 1.3 Bloqueadores P0 (antes de construir vistas)

1. **Suite de tests rota.** `php artisan test tests/Feature/QualityModule` termina en 13 fallos y 0 assertions. Causa: `phpunit.xml` fuerza SQLite y la migración de `AnalyticsModule` ejecuta `CREATE OR REPLACE VIEW` (solo Postgres).
2. **`fact_quality` incompatible.** `source_evaluation_id` es `bigint`; `quality_evaluations.id` es ULID (`char(26)`). `RefreshDataMartJob.php:333` insertará un string en un bigint. Además usa `$ev->max_score`, atributo inexistente (`:335`).
3. **Red Flags sin impacto.** El score es solo `sum(puntaje)`; la penalización configurada nunca se resta.
4. **Colas duplicadas sin mapeo.** 11 códigos QA (`AU`, `CM-Tr`, `Fact`…) contra 8 nombres CSQ (`CSQ_FARMACIA`…). No hay tabla de correspondencia ni `is_quality_evaluable`.
5. **Sin entidad interacción.** No se puede muestrear ni evaluar una llamada real.
6. **Máquina de estados incoherente.** Toda evaluación creada por un evaluador nace `pendiente_calibracion`; `FeedbackPolicy` exige `activa`, por lo que el evaluador no puede dar feedback de lo que evalúa.

---

## 2. El cambio conceptual

### QA tradicional vs. QA estratégico

| QA tradicional        | QA estratégico                   |
| --------------------- | -------------------------------- |
| Lista de evaluaciones | Control de calidad continuo      |
| Criterios             | Detección de riesgos             |
| Formularios           | Identificación de patrones       |
| Calibraciones         | Coaching y mejora                |
| Feedback              | Trazabilidad e impacto operativo |

La evaluación individual es una pieza de un flujo mayor. QA debe responder cinco preguntas:

| Pregunta                         | Capacidad                             |
| -------------------------------- | ------------------------------------- |
| ¿Cómo estamos?                   | Panel de Calidad e indicadores        |
| ¿Qué debemos evaluar?            | Muestreo y selección de interacciones |
| ¿Cómo evaluamos?                 | Formularios, criterios y scoring      |
| ¿Qué hacemos con los resultados? | Feedback, coaching y planes de mejora |
| ¿Cómo garantizamos consistencia? | Calibración, auditoría y seguimiento  |

---

## 3. Alcance, límites y reutilización (anti-duplicación)

**Regla:** QA es dueño de la interpretación de calidad; no de las colas, las llamadas, las personas, los reportes, la auditoría ni el sistema de diseño.

| Recurso que QA necesita | Ya existe en                                                                               | Decisión                                                                                  |
| ----------------------- | ------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------- |
| Colas y canales         | `ConnectModule` → `call_queues`, `channels`, `CallRecord`                                  | QA **consume**. Se agrega `call_queues.is_quality_evaluable`; se elimina `quality_queues` |
| Interacción / llamada   | `ConnectModule` → `call_records`                                                           | Se reutiliza `call_record_id`. Se retira `clip_id` o se crea la tabla real de clips       |
| Agente / equipo         | `PersonnelModule` → `employees`, `teams`                                                   | Se reutiliza. No se replica                                                               |
| Usuarios y roles        | `CoreModule` + Spatie                                                                      | Se reutiliza. **Una sola fuente** de roles/permisos                                       |
| Exportación PDF/CSV     | `ReportingModule` → `GeneratePdfReportAction`, `GenerateXlsReportAction`, `reports.export` | Se reutiliza. QA no crea motor propio de exportación                                      |
| Auditoría               | `AuditModule` → `AuditLog::log()`                                                          | Se reutiliza para reapertura, publicación de formularios y acuerdos de calibración        |
| Notificaciones          | `Shared\Notifications\BaseNotification` + `EvaluationNotification`                         | Se reutiliza y se completa                                                                |
| Data mart de calidad    | `AnalyticsModule` → `fact_quality`, `DailyKpi.quality_score`, `CalculateDailyKpisAction`   | Se reutiliza tras corregir ULID/bigint y `max_score`                                      |
| Explorador ad-hoc       | `OperationsModule` → `DataExplorer`                                                        | No se duplica; se enlaza para análisis puntual                                            |
| Diseño visual           | `resources/css/app.css` → tokens `wfm-*` y Flux                                            | Se reutiliza. `--color-wfm-tertiary` (#0d9488) ya es teal                                 |
| Menú                    | `MenuHelper::buildItems()`                                                                 | Se extiende. No se crea otro sistema de navegación                                        |
| Badges del menú         | `MenuDataService` + `menu-item.blade.php`                                                  | Se extiende. No se duplica lógica de conteo                                               |
| Promedios de cola       | `QualityModule/Services/ReportService`                                                     | Se reutiliza o se mueve a Analytics; no se crea un segundo servicio                       |

### Duplicaciones que este rediseño evita explícitamente

1. `quality_queues` frente a `call_queues`.
2. `quality_red_flag_criteria` frente a un nuevo catálogo de "criterios críticos".
3. `quality.reports.index` frente al generador de `ReportingModule`.
4. Un menú "Analítica" dentro de Calidad frente al menú global "Analítica".
5. `quality.evaluations.mine` frente a un filtro de la bandeja.
6. `quality.calibration.result` frente a una pestaña de `calibration.show`.
7. `QualityRole::permissions()` frente a `RolesAndPermissionsSeeder`.
8. Una paleta teal nueva frente a `--color-wfm-tertiary`.
9. Un servicio nuevo de métricas frente a `fact_quality` / `ReportService`.
10. Una tabla de auditoría propia frente a `AuditModule`.

### Checklist de no duplicación

Antes de cerrar cada fase:

- [ ] No existe una segunda tabla de colas: QA usa `call_queues` con `is_quality_evaluable`.
- [ ] No existe una segunda administración de colas en rutas `quality.*`.
- [ ] QA no registra `call_record_id` como texto libre: usa la FK a `call_records`.
- [ ] No hay un catálogo paralelo de criterios críticos.
- [ ] No hay un motor de exportación propio: se reutilizan las acciones de ReportingModule.
- [ ] No hay una tabla de auditoría propia: se usa `AuditLog`.
- [ ] Roles y permisos tienen una sola fuente (seeder/config), no enum + seeder.
- [ ] El menú no tiene rutas duplicadas (`MenuHelperTest` lo verifica).
- [ ] No se agregan tokens de color paralelos: se usan los `wfm-*`.
- [ ] Panel de Calidad e Indicadores no comparten los mismos widgets.

---

## 4. Arquitectura funcional y navegación

### 4.1 Seis áreas de trabajo

1. **Panel de Calidad** — visión global, alertas y prioridades.
2. **Evaluaciones** — bandeja, estación, resultados.
3. **Coaching y Feedback** — sesiones, compromisos, seguimiento.
4. **Calibración** — sesiones, comparación, acuerdos.
5. **Indicadores de Calidad** — tendencias, distribución, criterios, equipos.
6. **Administración de QA** — formularios, criterios, hallazgos críticos, configuración por cola.

### 4.2 Sidebar definitivo

```
Calidad
├── Panel de Calidad            quality.dashboard
├── Evaluaciones                quality.evaluations.index
├── Coaching y Feedback         quality.coaching.index
├── Calibración                 quality.calibration.index
├── Indicadores de Calidad      quality.analytics.dashboard
└── Administración de QA
      ├── Formularios           quality.forms.index
      ├── Criterios             quality.criteria.index
      ├── Hallazgos críticos    quality.red-flags.index
      └── Configuración por cola quality.queues.criteria
```

> "Administración de QA" es un grupo, no una ruta. No debe repetir `quality.forms.index` en el padre y en el hijo: `MenuHelperTest` falla si hay rutas duplicadas.

**Decisiones de navegación:**

- "Mis evaluaciones" **no es un ítem de menú**: es un filtro/tab dentro de la bandeja (`?scope=mine`). Evita una ruta nueva y una colisión de estado activo.
- "Indicadores de Calidad" se llama así para no confundirse con el menú global **Analítica** (`MenuHelper.php:104`).
- "Administración de QA" evita el choque con el footer **Configuración** (`MenuHelper.php:372`).
- "Hallazgos críticos" recupera el espacio que la versión anterior perdió.
- "Configuración por cola" incluye el muestreo y las reglas de Red Flags por cola.
- `quality.queues.index` y `QueueList` **se eliminan**: la cola se administra en ConnectModule.

### 4.3 Reglas de implementación del menú

| Regla              | Detalle                                                                                                                                                                                      |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Permiso del padre  | Debe ser un **array OR** con todos los permisos de sus hijos. Hoy el padre exige `quality.evaluations.view` (`MenuHelper.php:131`) y ocultaría Administración a un perfil solo-configuración |
| Rutas inexistentes | `menu-item.blade.php` cae a `#` si `Route::has()` falla. **No agregar ítems hasta que la ruta exista**                                                                                       |
| Duplicados         | Quitar los ítems de QA de `Administración > Catálogos y Sistema` (`MenuHelper.php:258-260`) en el mismo commit                                                                               |
| Estado activo      | Cada hoja necesita `pattern` propio. Dos hojas con `quality/evaluaciones*` se iluminan juntas                                                                                                |
| Badges             | El marcado existe solo en hojas; `getSidebarItems($user, $counts)` ignora `$counts`. Cablearlo es trabajo aparte                                                                             |
| Submenús anidados  | El partial soporta 3 niveles; no usar más                                                                                                                                                    |
| Móvil              | El mismo sidebar se usa en móvil (`collapsible="mobile"`). Evitar anidar Evaluaciones                                                                                                        |

### 4.4 Vistas que no son entradas de menú

`show`, `create`, `edit`, `builder`, `result`, `compare`, `follow-up` se acceden desde una tabla, un detalle, un botón o un dashboard.

### 4.5 Impacto en archivos existentes

| Archivo                                    | Cambio                                                                                       |
| ------------------------------------------ | -------------------------------------------------------------------------------------------- |
| `app/Shared/Helpers/MenuHelper.php`        | Reemplazar bloque Calidad (`:127-136`) y eliminar ítems de QA en Administración (`:258-260`) |
| `tests/Feature/Helpers/MenuHelperTest.php` | Actualizar labels; el test ya valida rutas existentes y ausencia de duplicados (`:42-53`)    |
| `docs/MENU_Y_ACCESOS.md`                   | Actualizar sección Calidad y matriz de roles                                                 |
| `app/Shared/Services/MenuDataService.php`  | Añadir conteos de QA si se usan badges                                                       |

---

## 5. Diseño de cada área

> Los números de las capturas originales eran ilustrativos. Aquí se describe el contenido funcional.

### 5.1 Panel de Calidad — `quality.dashboard`

**Propósito:** lectura operativa del estado de calidad y de las tareas que requieren atención hoy.

**Contenido:**
- KPI de calidad promedio del período.
- Evaluaciones planificadas / completadas / pendientes.
- Cumplimiento de la meta de muestreo.
- Evaluaciones con hallazgos críticos.
- Feedback pendiente.
- Distribución por equipo y por cola.
- Tendencia semanal/mensual.
- Top criterios con mayor incumplimiento.
- Alertas y tareas prioritarias.

**Frontera con Indicadores:** el Panel es operativo (hoy, pendientes, alertas); Indicadores es histórico y comparativo. **No duplicar widgets entre ambos.**

**Filtros:** período, equipo, cola, agente, evaluador, canal.

**Acciones:** abrir evaluaciones pendientes, abrir agentes con bajo desempeño, consultar casos críticos, crear evaluación, ir a indicadores.

**Permiso:** `quality.dashboard.view` (hoy lo tienen `admin`, `wfm`, `director` y `quality-admin`; **falta en `coordinator`, `quality-coordinator`, `supervisor` y `quality-evaluator`**).

---

### 5.2 Evaluaciones

#### Bandeja — `quality.evaluations.index`

**Propósito:** centralizar el ciclo de evaluación.

**Filtros:** estado, fecha, agente, equipo, cola, evaluador, canal, resultado, hallazgo crítico, **alcance** (`all` / `mine` / `unassigned`).

**Tabla:** interacción, agente, cola, evaluador, fecha, estado, score, hallazgo crítico.

**Acciones:** evaluar, continuar, ver, reasignar, cancelar asignación, abrir coaching.

**Estados de evaluación (ciclo de vida):**

```
pending → in_progress → completed → voided
```

**Estados separados (no mezclar con el anterior):**

| Dimensión   | Estados                                                  |
| ----------- | -------------------------------------------------------- |
| Revisión    | `none`, `requested`, `in_review`, `approved`, `rejected` |
| Feedback    | `none`, `pending`, `scheduled`, `delivered`, `closed`    |
| Calibración | `none`, `pending`, `in_calibration`, `agreed`            |

La versión anterior mezclaba estos estados en un solo enum; eso es la causa de que hoy `pendiente_calibracion` bloquee el feedback.

#### Estación de evaluación — `quality.evaluations.show`

La vista más importante del módulo. No es un formulario largo: es una estación de trabajo.

```
Cabecera: agente · cola · fecha · canal · interacción · estado

Panel izquierdo — Contexto
- Datos de la llamada
- Agente / cola / canal
- Duración
- Grabación / recurso (si existe)
- Notas del evaluador

Panel derecho — Formulario QA
- Secciones
- Criterios y escalas
- Puntajes
- Evidencia por criterio
- Hallazgos críticos
- Comentarios obligatorios

Barra persistente: score · progreso · guardar borrador · finalizar
```

**Escalas por criterio (configurables, no hardcodeadas):**

| Respuesta | Puntaje                     | Denominador |
| --------- | --------------------------- | ----------- |
| Cumple    | 100% del peso               | Sí          |
| Parcial   | 50% del peso (configurable) | Sí          |
| No cumple | 0%                          | Sí          |
| No aplica | Excluido                    | No          |

**Fórmula:**

```
score_base = (puntos_obtenidos / puntos_aplicables) * 100
score_final = aplicar_reglas_de_hallazgos(score_base)
```

`puntos_aplicables` excluye los criterios N/A. El resultado debe guardar `score_base`, `score_final`, `max_score_applicable` y la versión de formulario usada.

**Hallazgos críticos:** se evalúan aparte del score. Regla de impacto configurable:

| Impacto           | Efecto                            |
| ----------------- | --------------------------------- |
| `penalty`         | Resta puntos al score final       |
| `cap`             | Limita el score a un máximo       |
| `flag_only`       | No cambia el score; genera alerta |
| `requires_review` | Fuerza revisión                   |

La regla aplicada debe quedar **congelada** en la evaluación (`impact_type`, `impact_value`, `penalty_applied`), para que un cambio futuro del catálogo no altere el histórico.

**Acciones:** guardar borrador, finalizar, reabrir (permiso + auditoría), solicitar revisión, iniciar coaching, crear seguimiento.

**Permisos:** `quality.evaluations.evaluate`, `quality.evaluations.reopen`, `quality.evaluations.review`.

#### Resultado — `quality.evaluations.result`

Vista de lectura para evaluador, supervisor y agente (según alcance). Mismo componente que `show` en modo lectura, no un segundo Blade divergente.

**Contenido:** score final, clasificación, estado de hallazgos, score por categoría, criterios incumplidos, fortalezas, oportunidades, comentarios, historial, feedback asociado, evidencia.

**Acciones:** iniciar coaching, generar plan de mejora, solicitar revisión, descargar informe (reutiliza `GeneratePdfReportAction`), consultar historial del agente.

---

### 5.3 Formularios y criterios

#### Formularios — `quality.forms.*`

Un formulario define: nombre, descripción, canal, colas, secciones, criterios, pesos, escalas, reglas N/A, hallazgos críticos, puntaje mínimo, versionado y estado.

| Vista           | Ruta                    | Propósito                                     |
| --------------- | ----------------------- | --------------------------------------------- |
| Listado         | `quality.forms.index`   | Administrar formularios                       |
| Crear           | `quality.forms.create`  | Metadatos del instrumento                     |
| Editar borrador | `quality.forms.edit`    | Cambiar metadatos de una versión no publicada |
| Detalle         | `quality.forms.show`    | Consultar configuración                       |
| Editor          | `quality.forms.builder` | Construir secciones, criterios y pesos        |

**Ciclo de vida:** `draft → in_review → published → obsolete → archived`.

Un formulario publicado **no se altera**: se crea una nueva versión. Las evaluaciones guardan `form_version_id` y `criterion_version_id`.

**Nota:** "Crear" (metadatos) y "Editor" (estructura) son pasos distintos; por eso ambas rutas existen. No son duplicación.

#### Criterios — `quality.criteria.*`

Catálogo reutilizable y versionado.

| Vista   | Ruta                      |
| ------- | ------------------------- |
| Listado | `quality.criteria.index`  |
| Crear   | `quality.criteria.create` |
| Editar  | `quality.criteria.edit`   |
| Detalle | `quality.criteria.show`   |

**Campos:** código, nombre, categoría, descripción, tipo, escala, peso por defecto, indicador crítico, estado, versión.

**Tipos:** cumplimiento, comportamiento, procedimiento, resolución, seguridad, experiencia del usuario.

#### Hallazgos críticos — `quality.red-flags.index`

**Propósito:** administrar el catálogo único de hallazgos críticos y sus reglas de impacto.

Hoy el catálogo existe (`quality_red_flag_criteria`, 11 registros) pero **no tiene UI**: solo se carga por CSV. Tampoco está asociado a colas ni a formularios.

**Decisión de modelo (anti-duplicación):**
- `quality_red_flag_criteria` sigue siendo el **catálogo único** de hallazgos críticos.
- Un criterio evaluable puede marcarse como crítico y referenciar un hallazgo (`red_flag_id`), reutilizando su penalización.
- **No se crea** un segundo catálogo de "criterios críticos".
- El resultado de la evaluación (`quality_evaluation_red_flags`) guarda el impacto aplicado como snapshot.

---

### 5.4 Configuración por cola — `quality.queues.criteria`

**Propósito:** determinar qué formulario, criterios, muestreo y hallazgos aplican a cada cola.

| Cola        | Formulario         | Muestreo     | Hallazgos | Estado |
| ----------- | ------------------ | ------------ | --------- | ------ |
| Información | Formulario general | 5 por agente | 3         | Activa |
| Reclamos    | Reclamos V2        | 8 por agente | 5         | Activa |

*(Valores ilustrativos.)*

**Acciones:** asignar formulario, configurar meta de muestreo, definir hallazgos aplicables, activar/desactivar, definir vigencia.

**Regla de propiedad:** QA **no crea colas**. La configuración lista únicamente `call_queues` con `is_quality_evaluable = true`. La marca se administra desde ConnectModule (`call_queues.manage`).

**Muestreo (nuevo, pero sin página propia):** meta por agente/cola/período, criterio de selección (aleatorio, estratificado, por riesgo), exclusiones y estado de cumplimiento. Se configura aquí y se consume en la bandeja.

---

### 5.5 Coaching y Feedback — `quality.coaching.*`

**Propósito:** convertir el resultado en una acción de mejora observable.

```
Evaluación completada → ¿Requiere feedback?
   ├─ No → cerrar
   └─ Sí → feedback asignado → sesión con agente → compromisos → seguimiento → mejora verificada
```

| Vista       | Ruta                         | Propósito                         |
| ----------- | ---------------------------- | --------------------------------- |
| Listado     | `quality.coaching.index`     | Bandeja de feedback y seguimiento |
| Crear       | `quality.coaching.create`    | Programar/registrar sesión        |
| Detalle     | `quality.coaching.show`      | Sesión, acuerdos, historial       |
| Seguimiento | `quality.coaching.follow-up` | Compromisos y avances             |

**Contenido:** agente, evaluación relacionada, responsable, fecha, hallazgo, fortalezas, oportunidades, compromisos, fecha de seguimiento, estado.

**Estados:** pendiente, programado, realizado, seguimiento pendiente, cerrado, cancelado.

**Plan de mejora** (cuando hay reincidencia): problema, objetivo, indicador medible, acciones, responsable, fecha límite, evaluaciones de seguimiento, resultado.

**Reemplaza** la ruta actual `quality.feedback.create` y el modelo de feedback de una sola fila de texto.

---

### 5.6 Calibración — `quality.calibration.*`

**Propósito:** garantizar consistencia entre evaluadores.

**Flujo:**
1. Seleccionar una interacción.
2. Asignarla a varios evaluadores.
3. Cada uno evalúa de forma independiente.
4. Comparar resultados.
5. Identificar discrepancias.
6. Discutir criterios.
7. Registrar acuerdos.
8. Documentar la calibración.

| Vista       | Ruta                          |
| ----------- | ----------------------------- |
| Listado     | `quality.calibration.index`   |
| Crear       | `quality.calibration.create`  |
| Detalle     | `quality.calibration.show`    |
| Comparación | `quality.calibration.compare` |

**Resultado/acuerdo:** se registra como pestaña o sección de `show`, no como ruta separada. Evita duplicar la vista de detalle.

**Regla:** la calibración **no sobrescribe** la evaluación original. Se registra un resultado consensuado con participantes, acuerdos y decisión. El `quality_calibration_log` actual (score anterior → nuevo) se conserva como historial, pero el flujo correcto es crear un resultado de calibración, no mutar el score.

---

### 5.7 Indicadores de Calidad — `quality.analytics.*`

**Propósito:** interpretar calidad; no duplicar `ReportingModule`.

| Vista      | Ruta                          | Propósito                    |
| ---------- | ----------------------------- | ---------------------------- |
| Resumen    | `quality.analytics.dashboard` | Tendencia y distribución     |
| Agentes    | `quality.analytics.agents`    | Calidad individual           |
| Equipos    | `quality.analytics.teams`     | Comparación por equipo       |
| Colas      | `quality.analytics.queues`    | Comparación por servicio     |
| Criterios  | `quality.analytics.criteria`  | Incumplimientos por criterio |
| Tendencias | `quality.analytics.trends`    | Evolución histórica          |

**Indicadores:** score promedio, evaluaciones realizadas, cumplimiento de muestreo, hallazgos críticos, calidad por equipo/agente/cola, tendencia, criterios con más fallos, reincidencia, coaching realizado, mejora posterior.

**Exportaciones:** se reutilizan `GeneratePdfReportAction` y `GenerateXlsReportAction` de `ReportingModule` con el permiso `reports.export`. No se crea `quality.reports.index` en la primera entrega; si más adelante existe un catálogo parametrizado, se evalúa como extensión de ReportingModule.

**Fuente de datos:** `fact_quality` corregido. Mientras no se corrija el tipo de ID, las vistas deben consultar OLTP con `with()` y sin N+1, no el data mart roto.

---

## 6. Modelo conceptual y decisiones de datos

### 6.1 Entidades

| Entidad                     | Estado                                   | Tabla / dueño                            |
| --------------------------- | ---------------------------------------- | ---------------------------------------- |
| `Interaction`               | **No crear**                             | `call_records` (ConnectModule)           |
| `EvaluationAssignment`      | Nueva (o estado `pending` en Evaluation) | `quality_evaluations`                    |
| `EvaluationForm`            | Nueva                                    | `quality_forms`                          |
| `FormVersion`               | Nueva                                    | `quality_form_versions`                  |
| `FormSection`               | Nueva                                    | `quality_form_sections`                  |
| `FormCriterion`             | Nueva                                    | `quality_form_criteria`                  |
| `QualityCriterion`          | Existe                                   | `quality_criteria`                       |
| `CriterionVersion`          | Existe                                   | `quality_criteria_versions`              |
| `QueueQualityConfiguration` | Adaptar                                  | `quality_queue_criteria` + configuración |
| `SamplingTarget`            | Nueva                                    | `quality_sampling_targets`               |
| `Evaluation`                | Existe; ampliar                          | `quality_evaluations`                    |
| `EvaluationScore`           | Existe; ampliar                          | `quality_evaluation_scores`              |
| `EvaluationFinding`         | Adaptar                                  | `quality_evaluation_red_flags`           |
| `Feedback`                  | Adaptar                                  | `quality_feedback`                       |
| `CoachingSession`           | Nueva                                    | `quality_coaching_sessions`              |
| `ImprovementPlan`           | Nueva                                    | `quality_improvement_plans`              |
| `ImprovementAction`         | Nueva                                    | `quality_improvement_actions`            |
| `CalibrationSession`        | Nueva                                    | `quality_calibration_sessions`           |
| `CalibrationParticipant`    | Nueva                                    | `quality_calibration_participants`       |
| `CalibrationResult`         | Nueva                                    | `quality_calibration_results`            |

### 6.2 Cambios mínimos en `quality_evaluations`

| Campo                                                    | Motivo                                          |
| -------------------------------------------------------- | ----------------------------------------------- |
| `call_record_id`                                         | Interacción real                                |
| `form_version_id`                                        | Instrumento usado                               |
| `score_base`, `score_final`                              | Separar score ponderado de impacto de hallazgos |
| `max_score_applicable`                                   | Denominador real con N/A                        |
| `assigned_to`, `due_at`                                  | Bandeja y "mis evaluaciones" sin ruta nueva     |
| `review_status`, `feedback_status`, `calibration_status` | Estados separados                               |
| `reopened_at`, `reopened_by`                             | Trazabilidad                                    |

**Retirar:** `clip_id` (tabla inexistente) o crear `processed_clips` si videoparser se integra de verdad.

### 6.3 Scoring

- Pesos por criterio y por sección.
- Escalas configurables por versión.
- N/A excluido del numerador y denominador.
- Redondeo entero 0–100.
- `score_base` siempre calculable; `score_final` depende de reglas de hallazgos.
- Clasificación (bandas) configurable por formulario.

### 6.4 Red Flags / hallazgos

- Catálogo único: `quality_red_flag_criteria`.
- Asociación a formulario/cola mediante pivote.
- Impacto configurable: `penalty`, `cap`, `flag_only`, `requires_review`.
- Snapshot en la evaluación.
- Hoy: el impacto **no se aplica**; corregir en Fase 0.

### 6.5 Muestreo y asignación

- Meta por cola/agente/período.
- Selección de interacciones elegibles.
- Asignación a evaluador con vencimiento.
- Estados: pendiente, en curso, completada, anulada.
- "Mis evaluaciones" = filtro, no entidad nueva.

### 6.6 Identidad e integración (decisión pendiente)

Opciones:

| Opción             | Ventaja                                           | Riesgo                                                                        |
| ------------------ | ------------------------------------------------- | ----------------------------------------------------------------------------- |
| Mantener ULID      | Consistente con `BaseModel` y el resto de módulos | `fact_quality` y `docs/tmp/Model.md` usan bigint; hay que migrar el data mart |
| Migrar QA a bigint | Alinea con el modelo objetivo                     | Rompe FKs ULID, formularios y enlaces actuales                                |

Recomendación: **mantener ULID** y corregir `fact_quality.source_evaluation_id` a `char(26)`/`ulid`. Es menos costoso y no obliga a reescribir el módulo.

---

## 7. Flujo integral

```mermaid
flowchart LR
    A[Interacción<br/>call_records] --> B[Selección / muestreo]
    B --> C[Asignación a evaluador]
    C --> D[Evaluación]
    D --> E[Resultado]
    E --> F{¿Hallazgo crítico?}
    F -- Sí --> G[Alerta / revisión]
    F -- No --> H{¿Requiere feedback?}
    G --> H
    H -- Sí --> I[Feedback / coaching]
    H -- No --> J[Cierre]
    I --> K[Compromisos]
    K --> L[Seguimiento]
    L --> M[Mejora verificada]
    M --> N[Analítica]
    D --> O[Calibración]
    O --> N
```

---

## 8. Roles, permisos y alcance

### 8.1 Roles

| Rol              | Capacidades                                                       |
| ---------------- | ----------------------------------------------------------------- |
| Administrador QA | Configuración, formularios, criterios, hallazgos, colas, permisos |
| Coordinador QA   | Supervisión, métricas, calibración, coaching y planes             |
| Evaluador QA     | Evaluar asignadas, participar en calibración                      |
| Supervisor       | Consultar su equipo, feedback y seguimiento                       |
| Agente           | Consultar sus evaluaciones y feedback autorizado                  |
| Auditor          | Consultar evidencias, resultados e historial sin modificar        |

### 8.2 Permisos

**Existentes (no renombrar):**

```
quality.evaluations.view
quality.evaluations.create
quality.evaluations.delete
quality.feedback.create
quality.calibrations.create
quality.criteria.view
quality.criteria.create
quality.criteria.update
quality.queues.manage
quality.dashboard.view
```

**Nuevos (nombres alineados al estilo actual):**

```
quality.evaluations.assign
quality.evaluations.evaluate
quality.evaluations.reopen
quality.evaluations.review
quality.forms.view
quality.forms.manage
quality.redflags.view
quality.redflags.manage
quality.coaching.view
quality.coaching.manage
quality.calibrations.view
quality.calibrations.manage
quality.analytics.view
```

**Permisos existentes que se reutilizan:**

- `reports.export` para exportaciones (ReportingModule).
- `call_queues.manage` para administrar colas y la marca `is_quality_evaluable` (ConnectModule).

**Nota de compatibilidad:** `quality.feedback.create` se conserva hasta migrar los roles al nuevo flujo de coaching; después queda obsoleto.

**Correcciones obligatorias:**

- Añadir `quality.dashboard.view` a `coordinator` y `quality-coordinator`.
- El padre "Calidad" del menú debe usar array OR con todos los permisos hijos.
- No usar `quality.calibration.manage` (la versión anterior lo proponía): ya existe `quality.calibrations.create`.
- Revisar el rol `wfm`: hoy recibe **todos** los permisos (`RolesAndPermissionsSeeder.php:282`, `syncPermissions($allPermissions)`), incluida la configuración de QA. Si no es intencional, acotarlo.

### 8.3 Alcance de datos

El menú oculta; **no autoriza**. Las policies deben implementar:

| Alcance | Regla                                             |
| ------- | ------------------------------------------------- |
| Propio  | Agente: solo sus evaluaciones/feedback publicados |
| Equipo  | Supervisor: empleados de su equipo                |
| Cola    | Coordinador de cola: solo su cola                 |
| Global  | Administrador/Coordinador QA                      |

Pendiente actual: `EvaluationPolicy::view` solo valida permiso global.

### 8.4 Fuente única de roles

Hoy `QualityRole::permissions()` y `RolesAndPermissionsSeeder` definen los mismos permisos por separado. Deben consolidarse en una sola fuente (seeder o configuración) y dejar el enum solo con nombres/etiquetas. Además, `StoreEvaluationAction` usa `QualityRole::Evaluator` para decidir el estado: un cambio de rol altera el flujo. Esa regla debe ser explícita y probada.

---

## 9. Inventario definitivo de vistas y rutas

**30 rutas lógicas**, no 30 archivos Blade. Varias comparten componente y vista.

| #   | Ruta                          | Tipo                    | Estado  | Permiso                                                             |
| --- | ----------------------------- | ----------------------- | ------- | ------------------------------------------------------------------- |
| 1   | `quality.dashboard`           | Dashboard               | Nuevo   | `quality.dashboard.view`                                            |
| 2   | `quality.evaluations.index`   | Listado                 | Adaptar | `quality.evaluations.view`                                          |
| 3   | `quality.evaluations.create`  | Selector de interacción | Adaptar | `quality.evaluations.create`                                        |
| 4   | `quality.evaluations.show`    | Estación                | Adaptar | `quality.evaluations.view` (editar: `quality.evaluations.evaluate`) |
| 5   | `quality.evaluations.result`  | Detalle lectura         | Nuevo   | `quality.evaluations.view` + alcance                                |
| 6   | `quality.forms.index`         | Listado                 | Nuevo   | `quality.forms.view`                                                |
| 7   | `quality.forms.create`        | Formulario              | Nuevo   | `quality.forms.manage`                                              |
| 8   | `quality.forms.edit`          | Formulario              | Nuevo   | `quality.forms.manage`                                              |
| 9   | `quality.forms.show`          | Detalle                 | Nuevo   | `quality.forms.view`                                                |
| 10  | `quality.forms.builder`       | Editor                  | Nuevo   | `quality.forms.manage`                                              |
| 11  | `quality.criteria.index`      | Listado                 | Existe  | `quality.criteria.view`                                             |
| 12  | `quality.criteria.create`     | Formulario              | Existe  | `quality.criteria.create`                                           |
| 13  | `quality.criteria.edit`       | Formulario              | Existe  | `quality.criteria.update`                                           |
| 14  | `quality.criteria.show`       | Detalle                 | Nuevo   | `quality.criteria.view`                                             |
| 15  | `quality.red-flags.index`     | Catálogo                | Nuevo   | `quality.redflags.view` (editar: `quality.redflags.manage`)         |
| 16  | `quality.queues.criteria`     | Configuración           | Existe  | ver: `quality.criteria.view`; editar: `quality.queues.manage`       |
| 17  | `quality.coaching.index`      | Listado                 | Nuevo   | `quality.coaching.view`                                             |
| 18  | `quality.coaching.create`     | Formulario              | Nuevo   | `quality.coaching.manage`                                           |
| 19  | `quality.coaching.show`       | Detalle                 | Nuevo   | `quality.coaching.view`                                             |
| 20  | `quality.coaching.follow-up`  | Seguimiento             | Nuevo   | `quality.coaching.manage`                                           |
| 21  | `quality.calibration.index`   | Listado                 | Nuevo   | `quality.calibrations.view`                                         |
| 22  | `quality.calibration.create`  | Formulario              | Nuevo   | `quality.calibrations.create`                                       |
| 23  | `quality.calibration.show`    | Detalle + acuerdo       | Nuevo   | `quality.calibrations.view`                                         |
| 24  | `quality.calibration.compare` | Comparación             | Nuevo   | `quality.calibrations.view`                                         |
| 25  | `quality.analytics.dashboard` | Analítica               | Nuevo   | `quality.analytics.view`                                            |
| 26  | `quality.analytics.agents`    | Reporte                 | Nuevo   | `quality.analytics.view` + alcance                                  |
| 27  | `quality.analytics.teams`     | Reporte                 | Nuevo   | `quality.analytics.view` + alcance                                  |
| 28  | `quality.analytics.queues`    | Reporte                 | Nuevo   | `quality.analytics.view`                                            |
| 29  | `quality.analytics.criteria`  | Reporte                 | Nuevo   | `quality.analytics.view`                                            |
| 30  | `quality.analytics.trends`    | Reporte                 | Nuevo   | `quality.analytics.view`                                            |

**Rutas actuales que desaparecen o se reemplazan:**

| Actual                              | Destino                                                                |
| ----------------------------------- | ---------------------------------------------------------------------- |
| `quality.evaluations.form`          | Se elimina; `create` selecciona la interacción y `show` es la estación |
| `quality.feedback.create`           | `quality.coaching.create`                                              |
| `quality.queues.index`              | Se elimina; colas en ConnectModule                                     |
| `quality.queues.criteria`           | Se conserva (configuración por cola)                                   |
| `quality.reports.index` (propuesta) | No se crea; exportaciones dentro de Indicadores                        |

### 9.1 Consolidación de vistas actuales

| Actual                               | Propuesta                           |
| ------------------------------------ | ----------------------------------- |
| `evaluation-index.blade.php`         | `evaluations.index`                 |
| `evaluation-form.blade.php`          | `evaluations.show` (estación)       |
| `evaluation-detail.blade.php`        | `evaluations.result`                |
| `criteria-list.blade.php`            | `criteria.index`                    |
| `criteria-form.blade.php`            | `criteria.create` / `criteria.edit` |
| `manage-queue-criteria.blade.php`    | `queues.criteria`                   |
| `feedback-form.blade.php`            | `coaching.create`                   |
| `calibration-form.blade.php`         | `calibration.create`                |
| `team-evaluation-selector.blade.php` | Se integra en `evaluations.create`  |
| `queue-list.blade.php`               | Se elimina (ConnectModule)          |

---

## 10. Diseño visual

No se introduce una paleta nueva. El sistema ya define tokens en `resources/css/app.css`:

| Uso                 | Token existente                     |
| ------------------- | ----------------------------------- |
| Identidad QA (teal) | `--color-wfm-tertiary` (#0d9488)    |
| Texto principal     | `--color-wfm-navy-900` (#0f172a)    |
| Fondo               | `--color-wfm-canvas` (#f8fafc)      |
| Crítico             | `--color-wfm-danger` (#f43f5e)      |
| Advertencia         | `--color-wfm-warning` (#f59e0b)     |
| Acción / navegación | `--color-wfm-operational` (#0284c7) |
| Éxito               | `--color-wfm-success` (#10b981)     |

**Principios:**

- Componentes Flux (`flux:card`, `flux:table`, `flux:badge`, `flux:button`, `flux:modal`).
- Dashboards orientados a decisiones, no decorativos.
- Tablas con filtros persistentes en query string.
- Evaluación en dos paneles con barra inferior persistente.
- Hallazgos críticos visualmente prominentes, sin depender solo del color.
- Rankings siempre con contexto (volumen, período, cola).
- Responsive con prioridad escritorio.

---

## 11. Plan de implementación

### Fase 0 — Fundaciones (obligatoria, sin vistas nuevas)

1. Arreglar el harness de tests (SQLite vs vistas Postgres).
2. Decidir identidad (ULID recomendado) y corregir `fact_quality` + `$ev->max_score`.
3. Aplicar penalización de hallazgos y separar `score_base` / `score_final`.
4. Consolidar colas: `call_queues.is_quality_evaluable` + mapeo de las 11 colas QA.
5. Vincular evaluación a `call_records`; retirar `clip_id` o crear la tabla real.
6. Rediseñar estados y policies con alcance.
7. Crear el catálogo de casos de uso y el PRD (los archivos citados no existen).

**Resultado:** QA medible de forma correcta, con tests que corren.

### Fase 1 — Core QA

- Bandeja + estación + resultado.
- Escalas (cumple/parcial/no cumple/N/A), pesos, evidencia y comentarios.
- Hallazgos críticos con impacto configurable.
- Formularios v1 (metadatos + builder) o derivación desde `queue_criteria` si se prioriza velocidad.
- Configuración por cola con muestreo.
- Panel de Calidad v1.
- Administración de hallazgos críticos.

**Resultado:** evaluar una interacción de principio a fin con resultado confiable.

### Fase 2 — Mejora

- Coaching, sesiones, compromisos, planes de mejora y seguimiento.

**Resultado:** QA deja de ser solo evaluativo.

### Fase 3 — Consistencia

- Calibración con participantes, comparación y acuerdos sin sobrescribir.

**Resultado:** consistencia del proceso.

### Fase 4 — Inteligencia

- Indicadores, tendencias, reincidencia, análisis por criterio e impacto del coaching.

**Resultado:** gestión basada en evidencia.

> El dashboard no debe preceder a la corrección del scoring: un panel sobre un score incorrecto produce decisiones incorrectas.

---

## 12. Criterios de aceptación

### Funcionales

- [ ] Una evaluación se origina desde una interacción real (`call_records`).
- [ ] El score aplica pesos, N/A y penalizaciones; `score_base` y `score_final` son reproducibles.
- [ ] Un hallazgo crítico genera alerta/revisión según su regla, sin alterar el histórico si cambia el catálogo.
- [ ] Una evaluación completada puede generar feedback, compromisos y seguimiento.
- [ ] Una calibración preserva las evaluaciones originales y registra un resultado consensuado.
- [ ] El agente solo ve sus resultados; el supervisor, su equipo.
- [ ] Un formulario publicado no se altera; se versiona.
- [ ] El panel y los indicadores no duplican widgets ni métricas.

### Técnicos

- [ ] `php artisan test --compact` pasa (incluye el arreglo del harness).
- [ ] No hay N+1 en bandeja, estación, resultado e indicadores (`with()` verificado).
- [ ] `vendor/bin/pint --dirty --format agent` sin cambios pendientes.
- [ ] `tests/Feature/Helpers/MenuHelperTest.php` pasa con los nuevos ítems.
- [ ] `fact_quality` recibe correctamente los IDs de evaluación.
- [ ] Cada ruta nueva tiene middleware `can:` alineado con el menú.
- [ ] Auditoría registrada en reapertura, publicación de formulario y acuerdo de calibración.

### Pruebas a crear

- Scoring con pesos, parcial, N/A y redondeo.
- Penalización/cap/flag de hallazgos.
- Versionado de formulario y snapshot en evaluación.
- Policies por alcance (agente, supervisor, coordinador, auditor).
- Flujo de estados separado (evaluación, revisión, feedback, calibración).
- Calibración que no muta el original.
- Muestreo: elegibilidad y meta.

---

## 13. Riesgos y decisiones pendientes

| Riesgo                          | Impacto                                | Mitigación                                     |
| ------------------------------- | -------------------------------------- | ---------------------------------------------- |
| Suite de tests rota             | No se puede validar nada               | Fase 0, primer entregable                      |
| ULID vs bigint                  | Analítica y data mart rotos            | Decidir y corregir antes de Fase 1             |
| Colas sin mapeo                 | Pérdida de configuración al consolidar | Tabla de correspondencia + script de migración |
| Sin interacción real            | Muestreo y estación inviables          | Usar `call_records`                            |
| Permisos incompletos            | Menús vacíos o accesos indebidos       | Matriz rol→permiso + seeder                    |
| Alcance no aplicado en policies | Fuga de datos entre equipos            | Policies con scope + tests                     |
| Dos dashboards                  | Duplicación de KPIs                    | Frontera operativa vs histórica                |
| Menú con rutas inexistentes     | Enlaces muertos (`#`)                  | No publicar ítem sin ruta + test               |
| Roles duplicados (enum/seeder)  | Deriva de permisos                     | Fuente única                                   |

### Decisiones pendientes

1. Identidad: ULID vs bigint.
2. Interacción: `call_records` vs clips.
3. Colas: consolidación total o mapeo temporal.
4. ¿"Mis evaluaciones" como filtro (recomendado) o ruta propia?
5. ¿"Hallazgos críticos" como catálogo separado (recomendado) o `is_critical` en criterios?
6. ¿El agente accede a "Calidad" en el sidebar o desde su perfil/"Mi Trabajo"?

---

## 14. Recomendación final

QA debe ser un ciclo de mejora continua, no una colección de CRUDs:

- Una **estación de trabajo** para evaluadores.
- Una **herramienta de seguimiento** para supervisores.
- Una **fuente de decisión** para el Contact Center.

Prioridad:

1. Corregir fundaciones (tests, IDs, scoring, colas, interacción, estados).
2. Rediseñar la estación de evaluación.
3. Consolidar formularios, criterios, hallazgos y configuración por cola.
4. Construir un panel útil, no decorativo.
5. Incorporar coaching rastreable.
6. Implementar calibración.
7. Evolucionar a indicadores y detección de patrones.

La primera entrega debe permitir **evaluar una interacción real de principio a fin, obtener un resultado confiable, identificar hallazgos y dar seguimiento a la mejora**.

El siguiente paso es el **PRD funcional del módulo QA** con: catálogo de casos de uso, inventario definitivo de rutas, modelo de datos, matriz de permisos y criterios de aceptación. Sin ese cierre, cualquier implementación vuelve a construir sobre supuestos.

---

## 15. Implementación Fase 1 — decisiones y verificación

> Estado: implementado en rama `feature/QA-F1-core`, sin commits. La base de desarrollo aparece migrada (batch 3) por una acción externa a esta sesión; no se ejecutó `migrate` sobre desarrollo desde este trabajo. Verificar backup y reconciliación antes de continuar (decisión 7).

### Decisiones vinculantes aplicadas

1. Formularios versionados reales (`quality_forms → quality_form_versions → quality_form_sections → quality_form_criteria`), con bootstrap idempotente desde `quality_queue_criteria`.
2. `CSQ_CENTRO_CONTACTO` usa el formulario CM-Tr publicado; WEB queda como borrador sin cola asignada.
3. Una única evaluación activa por `call_record_id` mediante índice único parcial y guarda en la Action.
4. Muestreo con metas, cumplimiento y selección manual; sin motor automático.
5. El agente no recibe el grupo Calidad en el sidebar; accede por enlace/notificación con Policy self.
6. Rol `auditor` creado con permisos solo de lectura.
7. Migraciones Fase 0/Fase 1 no ejecutadas en desarrollo; requieren backup, reconciliación y autorización explícita.
8. Feedback y calibración conservan sus rutas, fuera del menú nuevo de F1.

### Mapa de implementación

| Capacidad               | Implementación                                                                                           |
| ----------------------- | -------------------------------------------------------------------------------------------------------- |
| Bandeja                 | `EvaluationIndex`, filtros de estado/fecha/agente/equipo/cola/evaluador/canal/resultado/hallazgo/alcance |
| Selector de interacción | `InteractionSelector` + `FindEligibleCallRecordsAction` sobre `call_records`                             |
| Estación                | `EvaluationStation`, dos paneles, borrador, finalización y barra persistente                             |
| Resultado               | `EvaluationResult` + `BuildEvaluationResultAction`, PDF vía `GeneratePdfReportAction`                    |
| Formularios             | `FormIndex`, `FormForm`, `FormBuilder`, `FormShow`, publicación inmutable y clonado                      |
| Criterios               | `CriteriaShow` + administración existente                                                                |
| Hallazgos               | `RedFlagIndex` con impacto `penalty/cap/flag_only/requires_review`                                       |
| Configuración por cola  | `QueueQualityConfig` con formulario publicado, vigencia y muestreo                                       |
| Muestreo                | `quality_sampling_targets` + `CalculateSamplingComplianceAction`                                         |
| Panel                   | `QualityDashboard` + `BuildQualityDashboardAction`                                                       |
| Navegación              | Bloque Calidad con Panel, Evaluaciones y Administración de QA; sin duplicados                            |

### Pruebas de aceptación ejecutadas

```text
QA + Analytics: 65 passed (193 assertions)
Suite completa: 824 passed, 26 failed preexistentes, 2 skipped
```

Cobertura añadida: versionado/publicación inmutable, bootstrap idempotente, snapshot de formulario y criterio, duplicados por interacción, flujo borrador→finalización→resultado, Policies por alcance, agente por enlace directo, configuración por cola, muestreo y panel.

### Pendiente antes de producción

- Respaldo y migración controlada del esquema.
- Decisión operativa sobre datos de `call_records` (hoy 0 en desarrollo).
- Revisión de los 26 fallos preexistentes ajenos a QA.

---

## 16. Fase 2 — Coaching y mejora continua

> Implementado en `feature/QA-F2-coaching`. Migraciones **no aplicadas** a desarrollo; pendiente de autorización.

### Flujo

```text
Evaluación completada → Sesión de coaching → Compromisos → Seguimiento → Plan de mejora → Verificación
```

### Persistencia

```text
quality_coaching_sessions
quality_coaching_session_criteria
quality_coaching_session_red_flags
quality_coaching_commitments
quality_commitment_progress_entries
quality_coaching_session_follow_ups
quality_improvement_plans
quality_improvement_plan_evaluations
quality_improvement_plan_sessions
quality_improvement_plan_actions
quality_improvement_plan_follow_ups
quality_improvement_verifications
```

- ULID, FKs a evaluaciones, empleados y usuarios.
- Una sesión activa por evaluación mediante índice único parcial.
- Compromisos vencidos derivados de `due_date`, sin estado persistido `overdue`.
- Historial de avances y seguimientos solo por inserción.
- Sin tablas duplicadas de empleados, usuarios, equipos o colas.

### Rutas

```text
quality.coaching.index
quality.coaching.create
quality.coaching.show
quality.coaching.follow-up
quality.coaching.plans.index
quality.coaching.plans.create
quality.coaching.plans.show
```

### Permisos

Se reutilizan `quality.coaching.view` y `quality.coaching.manage`:

| Rol                                 | view        | manage |
| ----------------------------------- | ----------- | ------ |
| quality-admin / quality-coordinator | ✅           | ✅      |
| quality-supervisor / supervisor     | ✅           | ✅      |
| quality-evaluator / coordinator     | ✅           | ❌      |
| auditor                             | ✅           | ❌      |
| agente                              | Policy self | ❌      |

### Integración con Fase 1

- `quality.feedback.create` se conserva como feedback rápido legacy.
- Coaching sincroniza `evaluation.feedback_status`: scheduled, delivered, closed.
- El resultado de evaluación muestra sesiones, planes y acceso a iniciar coaching.
- No se modifica scoring ni snapshots.

### Verificación

```text
CoachingFlowTest ................ 9 passed
CoachingUiTest .................. 5 passed
CoachingAuthorizationTest ....... 5 passed
QA + Analytics + Menú ........... 100 passed, 2 fallos preexistentes de menú
```

### Pendiente antes de producción

- Autorizar y ejecutar migraciones F2.
- Validar con datos reales y revisar N+1 en volúmenes altos.
- Notificaciones de vencimiento automático quedan fuera de F2.
- CRUD visual de clasificaciones y exclusiones de muestreo continúan como deuda de F1.


---

## 17. Fase 3.1 — Sesiones y participantes de calibración

> Implementación base. Migraciones F3 **no aplicadas** a desarrollo.

### Decisiones aplicadas

- `quality_evaluations.evaluation_purpose`: `operational | calibration`.
- Índice único operativo por `call_record_id`; las evaluaciones de calibración quedan fuera.
- La calibración se crea desde una evaluación operativa completada.
- El formulario y la versión quedan congelados en la sesión.
- Una evaluación de origen solo puede tener una sesión activa.
- El flujo legado `quality_calibration_log` se conserva como historial; su ruta pasa a `quality.calibrations.legacy`.

### Migraciones creadas

```text
2026_11_27_000001_add_evaluation_purpose_to_quality_evaluations
2026_11_27_000002_create_quality_calibration_sessions_and_participants
```

### Tablas

```text
quality_calibration_sessions
quality_calibration_participants
```

### Modelo

- `CalibrationSession`: interacción, agente, cola, evaluación de origen, formulario/versión, facilitador, fechas, estado, umbral y participantes.
- `CalibrationParticipant`: usuario, rol, estado, evaluación individual y fechas.
- `EvaluationPurpose`: separa evaluación operativa de evaluación de calibración.

### Estados

Sesión:

```text
draft → scheduled → in_progress → reviewing → completed
                  ↘ cancelled
```

Participante:

```text
assigned → submitted
assigned → withdrawn
```

### Actions

```text
FindCalibrationEligibleInteractionsAction
CreateCalibrationSessionAction
UpdateCalibrationSessionAction
ScheduleCalibrationSessionAction
StartCalibrationSessionAction
CancelCalibrationSessionAction
AddCalibrationParticipantAction
UpdateCalibrationParticipantAction
WithdrawCalibrationParticipantAction
RemoveCalibrationParticipantAction
```

### Rutas

```text
quality.calibrations.index
quality.calibrations.create
quality.calibrations.show
quality.calibrations.legacy
```

### Vistas

```text
CalibrationIndex
CalibrationCreate
CalibrationShow
```

### Permisos

| Rol                              | view | create/manage |
| -------------------------------- | ---- | ------------- |
| quality-admin                    | ✅    | ✅             |
| quality-coordinator              | ✅    | ✅             |
| quality-supervisor               | ✅    | ✅             |
| quality-evaluator                | ✅    | ❌             |
| auditor                          | ✅    | ❌             |
| supervisor/coordinator operativo | ✅    | ❌             |
| agente                           | ❌    | ❌             |

### Integridad operativa

- Bandeja de evaluaciones filtra `evaluation_purpose = operational`.
- Dashboard, muestreo, reportes, data mart y KPIs filtran evaluaciones operativas.
- Las evaluaciones de calibración no notifican al agente.
- El agente no accede a evaluaciones de calibración por ID.
- El evaluador participante puede evaluar su calibración solo con la sesión en ejecución.
- El score original y los snapshots no se modifican.

### Verificación

```text
CalibrationSessionTest ......... 15 passed
QA + Analytics + Menú .......... 117 passed, 2 fallos preexistentes de menú
```

### Pendiente F3.2

- Crear la evaluación independiente por participante.
- Reutilizar `EvaluationStation` y `FinalizeEvaluationAction`.
- Asociar `evaluation_id` al participante.
- Bloquear comparación hasta completar evaluaciones.

---

## 18. Fase 3.2 — Evaluación independiente de calibración

> Implementada sobre el esquema existente. No requiere migraciones nuevas.

### Flujo

```text
Sesión in_progress
    → participante inicia su evaluación
    → borrador personal
    → finalización y entrega
    → asociación participante/evaluación
    → readiness para comparación
```

### Integración con Core QA

Se reutilizan sin duplicación:

```text
EvaluationStation
SaveEvaluationDraftAction
FinalizeEvaluationAction
QualityScoringService
EvaluationScore
EvaluationRedFlag
FormVersion / FormCriterion
EvaluationPolicy
AuditLog
```

La evaluación de calibración se crea como `quality_evaluations` real con:

```text
evaluation_purpose = calibration
form_version_id = versión congelada en la sesión
call_record_id = interacción de la sesión
employee_id = agente de la sesión
evaluator_id = usuario participante
```

### Actions F3.2

```text
StartCalibrationParticipantEvaluationAction
SaveCalibrationParticipantEvaluationDraftAction
FinalizeCalibrationParticipantEvaluationAction
CheckCalibrationSessionSubmissionReadinessAction
```

### Rutas

```text
quality.calibrations.evaluate
```

La estación de evaluación se reutiliza en:

```text
quality.evaluations.show
quality.evaluations.result
```

### Contexto y UI

- Banner de calibración con código de sesión.
- Formulario congelado visible.
- Borrador propio.
- Sin acceso a respuestas, evidencias, hallazgos o scores de otros participantes.
- Finalización con confirmación de entrega.
- Readiness visible en el detalle de la sesión.
- El resultado de calibración no ofrece feedback, coaching ni calibración operativa.

### Reglas de integridad

- Un participante solo puede tener una evaluación de calibración por sesión.
- El inicio es idempotente: recupera la evaluación existente.
- El guardado de borrador no marca entrega.
- La finalización es transaccional y asocia `evaluation_id` al participante.
- La entrega cambia el participante a `submitted` y registra `submitted_at`.
- Una evaluación entregada no puede modificarse ni finalizarse dos veces.
- La evaluación operativa y sus snapshots permanecen intactos.
- No se notifica al agente.
- No se contabiliza en dashboard, muestreo, KPIs, analítica ni data mart.

### Readiness

```text
Evaluadores requeridos = participantes activos con rol facilitator/evaluator
Observadores y retirados no cuentan
La sesión debe estar in_progress
Cada requerido debe tener evaluación propia, completada y asociada
Se requieren al menos dos evaluadores
```

La readiness no cambia el estado de la sesión ni habilita comparación; solo determina si F3.3 puede avanzar.

### Permisos

| Actor                    | Iniciar         | Borrador | Finalizar | Ver propia | Ver ajena |
| ------------------------ | --------------- | -------- | --------- | ---------- | --------- |
| Participante evaluador   | ✅               | ✅        | ✅         | ✅          | ❌         |
| Facilitador no evaluador | Gestión         | ❌        | ❌         | ❌          | ❌         |
| Observador               | ❌               | ❌        | ❌         | ❌          | ❌         |
| Gestión QA global        | Inicio asistido | ❌        | ❌         | ❌          | Lectura   |
| Auditor                  | ❌               | ❌        | ❌         | ❌          | Lectura   |
| Agente                   | ❌               | ❌        | ❌         | ❌          | ❌         |

### Verificación

```text
CalibrationEvaluationTest ..... 20 passed
CalibrationSessionTest ........ 15 passed
EvaluationFlowTest ............ 5 passed
CalibrationTest (legado) ...... 1 passed
QA + Analytics + Menú ......... 137 passed, 2 fallos preexistentes
Suite completa ................ 882 passed, 26 failed preexistentes, 2 skipped
```

### Pendiente F3.3

- Comparación entre evaluaciones.
- Detección de discrepancias.
- Métricas de consistencia.
- Habilitación explícita de la estación de comparación.

---

## 19. Fase 3.3 — Comparación y discrepancias de calibración

### Flujo

```text
in_progress
  → readiness completa
  → facilitador habilita comparación
  → reviewing
  → comparación global y por criterio
  → detección idempotente de discrepancias
```

### Migración

```text
2026_11_28_000001_create_quality_calibration_discrepancies_tables
```

Tablas:

```text
quality_calibration_discrepancies
quality_calibration_discrepancy_participants
```

Estado en desarrollo: aplicada en batch `6`.

### Transition a revisión

Acción:

```text
TransitionCalibrationSessionToReviewingAction
```

Reglas:

- Solo desde `in_progress`.
- Revalida readiness en la transacción.
- Lock de sesión.
- Idempotente en `reviewing`.
- Registra `comparison_unlocked_at`.
- Audita `comparison_enabled`.
- Ejecuta detección de discrepancias dentro de la misma transacción.
- No modifica evaluaciones.

La transición es explícita desde el detalle de la sesión.

### Comparación

Acción:

```text
BuildCalibrationComparisonAction
```

Incluye:

- Evaluadores y scores base/final.
- Clasificación.
- Criterios evaluados.
- Cantidad de N/A.
- Cantidad de red flags.
- Mínimo, máximo, rango, media, mediana.
- Diferencia absoluta media entre pares.
- Comparación por sección y criterio.
- Respuestas, puntos, comentarios y evidencias.
- Comparación de red flags.
- Métricas de concordancia.
- Criterios incompletos separados.

La media y mediana son descriptivas. No constituyen score oficial ni consensuado.

### Discrepancias

Acción:

```text
DetectCalibrationDiscrepanciesAction
```

Tipos:

```text
score_divergence
response_divergence
na_divergence
red_flag_divergence
evidence_divergence
```

Reglas:

- No se generan por diferencias únicamente textuales.
- No se generan con datos incompletos.
- Fingerprint determinista con restricción única.
- La detección repetida actualiza valores sin duplicar.
- El estado futuro de F3.4 no se reinicia.
- Los participantes involucrados se guardan en tabla pivote.

### Readiness

`CheckCalibrationSessionSubmissionReadinessAction` ahora considera datos válidos en:

```text
in_progress
reviewing
completed
```

La transición sigue exigiendo `in_progress`.

### Permisos

Nuevo permiso:

```text
quality.calibrations.compare
```

| Rol                 | Comparar       |
| ------------------- | -------------- |
| quality-admin       | ✅              |
| quality-coordinator | ✅              |
| quality-supervisor  | ✅              |
| auditor             | ✅ solo lectura |
| quality-evaluator   | ❌              |
| observador          | ❌              |
| agente              | ❌              |

### UI

Rutas:

```text
quality.calibrations.compare
```

Componente:

```text
CalibrationCompare
```

Incluye:

- Resumen de sesión.
- Puntuaciones por evaluador.
- Métricas descriptivas.
- Comparación por secciones y criterios.
- Hallazgos críticos.
- Discrepancias filtrables.
- Sin acciones de resolución, consenso o cierre.

`CalibrationShow` muestra:

- “Habilitar comparación” cuando readiness está lista.
- “Ver comparación” en `reviewing` o `completed`.

### Verificación

```text
CalibrationEvaluationTest ..... 37 passed
QA + Analytics + Menú ......... 155 passed, 2 fallos preexistentes
Suite completa ................ 900 passed, 26 failed preexistentes, 2 skipped
Nuevos fallos ................. 0
```

### Fuera de alcance

- Acuerdos.
- Score consensuado.
- Resolución de discrepancias.
- Cierre de sesión.
- Reapertura o corrección de evaluaciones.

---

## 20. Fase 3.4 — Acuerdos, recomendaciones y cierre de calibración

### Flujo

```text
reviewing
  → discusión de discrepancias
  → resolución documentada
  → acuerdos y posturas individuales
  → recomendaciones
  → resultado consolidado
  → cierre y congelamiento
```

### Migraciones

```text
2026_11_29_000001_add_resolution_to_quality_calibration_discrepancies
2026_11_29_000002_create_quality_calibration_discussion_entries_table
2026_11_29_000003_create_quality_calibration_agreements_tables
2026_11_29_000004_create_quality_calibration_recommendations_tables
2026_11_29_000005_create_quality_calibration_results_table
2026_11_30_000001_add_follow_up_fields_to_quality_calibration_recommendations
2026_11_30_000002_add_section_and_observations_to_quality_calibration_agreements
```

Estado en desarrollo: F3.4 aplicada en batch `7`; ampliaciones de seguimiento y sección aplicadas en batch `8`.

Tablas nuevas:

```text
quality_calibration_discussion_entries
quality_calibration_agreements
quality_calibration_agreement_stances
quality_calibration_agreement_discrepancies
quality_calibration_recommendations
quality_calibration_recommendation_discrepancies
quality_calibration_results
```

### Discrepancias

Estados existentes reutilizados:

```text
open → discussed → resolved
                 → unresolved
```

Campos añadidos:

```text
resolution_type
resolution
resolution_justification
resolved_by
resolved_at
discussion_started_at
```

Reglas:

- No se elimina una discrepancia.
- `resolved` y `unresolved` son finales.
- Toda resolución exige decisión y justificación.
- La resolución no modifica evaluaciones ni declara automáticamente que un evaluador estaba equivocado.
- El historial se conserva en `quality_calibration_discussion_entries`.

### Acuerdos

Tipos de resultado:

```text
consensus
facilitator_decision
no_consensus
follow_up_required
```

Cada acuerdo puede vincular:

- Sesión.
- Criterio.
- Sección del formulario.
- Una o varias discrepancias.
- Interpretación.
- Respuesta acordada.
- Justificación.
- Evidencia.
- Observaciones.
- Responsable y fecha.

Los acuerdos pueden actualizarse durante `reviewing` mediante `UpdateCalibrationAgreementAction`. Los cambios quedan auditados con estado anterior y posterior. Después del cierre no admiten modificaciones ordinarias.

Las posturas se registran de forma individual:

```text
accepts
disagrees
abstains
```

Reglas:

- No se asume aceptación por pertenecer a la sesión.
- Un desacuerdo exige justificación.
- Un acuerdo de consenso no admite desacuerdos.
- Un acuerdo sin consenso exige al menos un desacuerdo justificado.
- El cierre exige al menos una postura por acuerdo.

### Recomendaciones

Tipos:

```text
criterion_clarification
response_interpretation
penalty_application
na_usage
red_flag_identification
evidence_requirement
instructions_update
form_review
evaluator_training
other
```

Estados:

```text
open        → Pendiente
in_review   → En revisión
addressed   → Implementada
dismissed   → Rechazada
deferred    → Diferida
```

Transiciones permitidas:

```text
open → in_review | addressed | dismissed | deferred
in_review → open | addressed | dismissed | deferred
deferred → open | in_review | addressed | dismissed
addressed / dismissed → final
```

Prioridades:

```text
low
medium
high
```

Una recomendación puede vincularse con criterio y discrepancias. Incluye responsable, fecha de seguimiento y observaciones. Se actualiza durante `reviewing` mediante `UpdateCalibrationRecommendationAction`. No modifica formularios publicados ni crea versiones automáticamente.

### Resultado formal

Tabla:

```text
quality_calibration_results
```

Un resultado único por sesión. Contiene:

- Identificación de sesión, agente, cola, formulario y facilitador.
- Participantes.
- Comparación y puntuaciones individuales.
- Métricas descriptivas.
- Discrepancias, discusión y desenlaces.
- Acuerdos y posturas.
- Recomendaciones.
- Resumen, conclusiones y observaciones.
- Snapshot JSON reproducible.
- Conteo de evaluaciones finalizadas y válidas.
- Criterios comparables e incompletos.
- Red flags divergentes y rango de scores.
- Responsable y fechas de generación/congelamiento.

Reglas:

- La puntuación consensuada es opcional.
- Si existe puntuación consensuada, exige justificación.
- La media y mediana nunca se convierten automáticamente en consenso.
- El resultado no se usa como score operativo.
- Los snapshots individuales permanecen intactos.

### Cierre

Action:

```text
CloseCalibrationSessionAction
```

Validaciones:

1. Sesión en `reviewing`.
2. Readiness válida.
3. Discrepancias con desenlace final.
4. Resolución, justificación y responsable completos.
5. Consensos respaldados por acuerdo y aceptación.
6. Desacuerdos justificados.
7. Seguimientos con recomendación vinculada.
8. Puntuación consensuada justificada cuando exista.
9. Resultado formal generado.
10. Permiso de cierre.

Efectos:

- `reviewing → completed`.
- `completed_at`, `closed_by` y notas de cierre.
- Resultado congelado con `frozen_at`.
- Auditoría `closed` y creación del resultado.
- Cierre idempotente.
- Flujo ordinario bloqueado después del cierre.

### Permisos

Nuevos permisos:

```text
quality.calibrations.discuss
quality.calibrations.resolve
quality.calibrations.agreements.manage
quality.calibrations.recommendations.manage
quality.calibrations.close
quality.calibrations.result.view
```

| Rol                 |       Discutir | Resolver | Acuerdos | Recomendaciones | Cerrar |      Resultado |
| ------------------- | -------------: | -------: | -------: | --------------: | -----: | -------------: |
| quality-evaluator   | ✅ participante |        ❌ |        ❌ |               ❌ |      ❌ | ✅ participante |
| quality-supervisor  |              ✅ |        ✅ |        ✅ |               ✅ |      ✅ |              ✅ |
| quality-coordinator |              ✅ |        ✅ |        ✅ |               ✅ |      ✅ |              ✅ |
| quality-admin       |              ✅ |        ✅ |        ✅ |               ✅ |      ✅ |              ✅ |
| auditor             |              ❌ |        ❌ |        ❌ |               ❌ |      ❌ |              ✅ |
| observador          |              ❌ |        ❌ |        ❌ |               ❌ |      ❌ | ✅ participante |
| agente              |              ❌ |        ❌ |        ❌ |               ❌ |      ❌ |              ❌ |

La autorización se aplica en Policies, Actions y Livewire.

### UI

Componente embebido en `CalibrationShow`:

```text
CalibrationReview
```

No se crea una ruta nueva. Incluye:

- Panel de progreso.
- Discusión por discrepancia.
- Resolución.
- Acuerdos y posturas.
- Recomendaciones.
- Vista previa del resultado.
- Cierre.
- Resultado congelado en sesiones completadas.

`CalibrationCompare` añade acceso al resultado cuando está disponible.

### Pruebas

```text
CalibrationClosureTest ....... 29 passed (87 assertions)
CalibrationEvaluationTest .... 37 passed
QualityPermissionsTest ....... 6 passed
QA + Analytics + Menú ........ 187 passed
Suite completa ............... 932 passed, 24 fallos preexistentes, 2 skipped
Nuevos fallos F3.4 ........... 0
```

### Datos de desarrollo

```text
employees: 108
evaluations: 0
sessions: 0
results: 0
agreements: 0
```

### Fuera de alcance

- Reapertura ordinaria de sesiones completadas.
- Modificación de evaluaciones o snapshots.
- Actualización automática de formularios.
- Planes de mejora.
- Formación de evaluadores.
- Workflow genérico de aprobaciones.
- Analítica histórica avanzada.
