# PLAN DE IMPLEMENTACIÓN
## BI Contact Center — AnalyticsModule

**Proyecto:** HorariosWFM / OPSIS  
**Rama Git:** `feature/BI-analytics-core`  
**Rama base:** `develop`  
**Módulo propietario:** `app/Modules/AnalyticsModule/`  
**Estado:** Plan técnico pendiente de aprobación  
**Estrategia:** Implementación incremental mediante fases secuenciales y entregables verificables.

---

# 1. Objetivo

Convertir `AnalyticsModule` en el núcleo de inteligencia analítica del Contact Center, centralizando la definición, procesamiento, consulta y visualización de indicadores operativos y de rendimiento.

La implementación debe aprovechar las fuentes de información, modelos, agregaciones, cálculos y mecanismos de procesamiento existentes en OPSIS.

El resultado debe permitir:

- Analizar el rendimiento global del Contact Center.
- Evaluar el desempeño individual de los agentes.
- Analizar el comportamiento de las colas y skills.
- Reconstruir sesiones y transiciones de estados.
- Analizar patrones temporales y tendencias operativas.
- Configurar modelos de evaluación y ranking ponderado.
- Supervisar la calidad y trazabilidad de los datos procesados.
- Facilitar la conciliación de indicadores con Cisco/CUIC.

## 1.1. Principios de implementación

1. **Reutilizar antes de crear:** inspeccionar las estructuras existentes antes de introducir nuevas tablas, modelos o procesos.
2. **Una sola fuente de verdad:** ConnectModule conserva los datos originales de Cisco.
3. **Separación de responsabilidades:** AnalyticsModule procesa y consulta; ReportingModule conserva las capacidades de generación de reportes.
4. **Fórmulas verificables:** ningún KPI se considerará definitivo sin definición, trazabilidad y validación.
5. **Histórico consistente:** los resultados deben respetar la estructura organizativa vigente al momento del evento.
6. **Procesamiento reproducible:** los reprocesos deben ser idempotentes y auditables.
7. **Presentación desacoplada:** Livewire no debe contener lógica de negocio ni consultas directas a Eloquent.
8. **Implementación progresiva:** ninguna fase debe avanzar si existen bloqueos críticos de la anterior.

---

# 2. Arquitectura y alcance

## 2.1. Decisión arquitectónica

Se establece `AnalyticsModule` como propietario funcional del BI del Contact Center.

No se creará un `BiModule` independiente.

La implementación se realizará exclusivamente bajo:

`app/Modules/AnalyticsModule/`

Se descarta la estructura `src/AnalyticsModule/` propuesta en el PRD, porque no corresponde a la convención arquitectónica real del proyecto.

## 2.2. Responsabilidades por módulo

| Módulo             | Responsabilidad                                                      |
| ------------------ | -------------------------------------------------------------------- |
| ConnectModule      | Captura y persistencia de información original proveniente de Cisco. |
| AnalyticsModule    | Definición de KPIs, agregaciones, análisis, ranking y dashboards.    |
| OperationsModule   | Métricas operativas existentes y procesos relacionados con WFM.      |
| ReportingModule    | Generación, consulta y exportación de reportes.                      |
| PersonnelModule    | Información de empleados y relaciones laborales.                     |
| OrganizationModule | Estructura organizativa y unidades operativas.                       |

AnalyticsModule consumirá información de los demás módulos mediante sus modelos, servicios o contratos existentes, respetando las dependencias arquitectónicas del proyecto.

## 2.3. Restricciones

- No modificar ConnectModule salvo que una necesidad técnica demostrada requiera corregir índices o facilitar la extracción de datos.
- No duplicar modelos ni tablas existentes.
- No reorganizar módulos.
- No introducir una arquitectura paralela.
- No implementar fórmulas provisionales como definitivas.
- No modificar cálculos compartidos sin evaluar sus consumidores.
- No introducir nuevas granularidades persistidas sin justificación técnica.

---

# 3. Hallazgos de la auditoría estructural

Los siguientes hallazgos provienen de la auditoría documentada y deberán confirmarse contra el repositorio antes de ejecutar modificaciones.

## 3.1. Fuentes de información

### Fuente A — Transiciones de estado del agente

Modelo:

`app/Modules/ConnectModule/Models/AgentStateTransition.php`

Campos relevantes:

- `agent_login_id`
- `employee_id`
- `transition_time`
- `agent_state`
- `reason_code`
- `duration`

La migración identificada establece una restricción única para los registros de origen.

### Fuente B — Rendimiento de llamadas

Modelo:

`app/Modules/ConnectModule/Models/AgentCallPerformance.php`

Campos relevantes:

- `agent_login_id`
- `employee_id`
- `agent_ext`
- `start_time`
- `end_time`
- `total_duration`
- `talk_time`
- `hold_time`
- `work_time`
- `phone_number`
- `ani`
- `csq_name`
- `call_skill`
- `call_type`
- `raw_agent_name`

No debe confundirse con `CallRecord`, que representa información de otro nivel de granularidad relacionada con IVR/colas.

## 3.2. Persistencia existente

| Estructura                      | Estado        | Decisión inicial                                         |
| ------------------------------- | ------------- | -------------------------------------------------------- |
| `daily_kpis`                    | Existente     | Reutilizar y evaluar extensiones.                        |
| `fact_calls`                    | Existente     | Reutilizar.                                              |
| `fact_agent_interval`           | Existente     | Reutilizar y validar granularidad.                       |
| `fact_schedule`                 | Existente     | Mantener como fuente para análisis de programación.      |
| `fact_quality`                  | Existente     | Mantener como fuente futura de calidad.                  |
| `fact_absence`                  | Existente     | Reutilizar.                                              |
| `dim_*`                         | Existente     | Reutilizar.                                              |
| `dim_organizational_unit`       | Existente     | Reutilizar.                                              |
| `analytics_employee_snapshot`   | Existente     | Reutilizar para contexto histórico.                      |
| Forecast / Capacity / Shrinkage | Existente     | Reutilizar según alcance de cada indicador.              |
| `analytics_agent_daily`         | No localizado | No crear hasta demostrar necesidad.                      |
| `analytics_queue_daily`         | No localizado | No crear hasta demostrar necesidad.                      |
| `analytics_ranking_*`           | No localizado | Crear cuando se diseñe el ranking.                       |
| `analytics_processing_runs`     | No localizado | Crear cuando se diseñe la trazabilidad de procesamiento. |

## 3.3. Procesos existentes

| Archivo                                  | Función                              | Decisión                              |
| ---------------------------------------- | ------------------------------------ | ------------------------------------- |
| `RefreshDataMartJob.php`                 | Actualización del Data Mart          | Reutilizar y evaluar extensiones.     |
| `CalculateDailyKpisCommand.php`          | Cálculo de indicadores diarios       | Reutilizar y evaluar correcciones.    |
| `GenerateAgentIntervalMetricsAction.php` | Generación de métricas de intervalos | Reutilizar como proceso base.         |
| `CalculateDailyKpisAction.php`           | Cálculo de indicadores diarios       | Auditar fórmulas y agregaciones.      |
| `FetchReportDataAction.php`              | Obtención de datos para reportes     | Reutilizar como referencia funcional. |

---

# 4. Auditoría de cálculos existentes

Se identificaron funciones reutilizables y otras que requieren revisión.

## 4.1. Funciones reutilizables

| Archivo                     | Función            | Estado                                         |
| --------------------------- | ------------------ | ---------------------------------------------- |
| `ServiceQualityMetrics.php` | AHT                | Reutilizable, sujeto a validación de entradas. |
| `ServiceQualityMetrics.php` | AHT Components     | Reutilizable.                                  |
| `ServiceQualityMetrics.php` | ASA                | Reutilizable, sujeto a validación.             |
| `ServiceQualityMetrics.php` | FCR                | Reutilizable, sujeto a validación.             |
| `RealtimeMetrics.php`       | Productivity       | Reutilizable, sujeto a validación.             |
| `RealtimeMetrics.php`       | Utilization        | Requiere validar definición.                   |
| `RealtimeMetrics.php`       | Availability Ratio | Evaluar activación.                            |
| `RealtimeMetrics.php`       | Conformance        | Requiere revisar fuente de tiempo programado.  |
| `CapacityMetrics.php`       | Shrinkage          | Reutilizable, sujeto a validación.             |

## 4.2. Cálculos que requieren corrección o validación

| Indicador / proceso  | Hallazgo                                                                       | Acción                                                        |
| -------------------- | ------------------------------------------------------------------------------ | ------------------------------------------------------------- |
| Ocupación            | Hereda promedios existentes y no recalcula desde sus componentes.              | Validar fórmula y denominador.                                |
| Utilización          | Agregación heredada.                                                           | Revisar definición y ponderación.                             |
| Team / Unit / Global | Utiliza `avg()` simple en determinados agregados.                              | Implementar agregación ponderada según la naturaleza del KPI. |
| Abandonment Rate     | La fórmula actual utiliza `abandoned/offered`; el PRD propone otra definición. | Confirmar definición oficial antes de modificar.              |
| Transfer Rate        | Actualmente devuelve `null`.                                                   | Investigar disponibilidad de datos de transferencias.         |
| Conformance          | Utiliza tiempo de login como referencia de tiempo programado.                  | Integrar programación real cuando esté disponible.            |
| Ranking              | Utiliza ponderaciones 50/30/20 hardcodeadas en ReportingModule.                | No reutilizar como motor definitivo.                          |

## 4.3. Política de modificación de fórmulas

Antes de modificar cualquier cálculo compartido se debe documentar:

1. Fórmula actual.
2. Fórmula propuesta.
3. Definición funcional del indicador.
4. Campos de origen utilizados.
5. Unidad de medida.
6. Consumidores actuales de la función.
7. Casos de prueba.
8. Resultado esperado.
9. Comparación con Cisco/CUIC.
10. Impacto sobre reportes existentes.

Los cambios a `Shared/Support/Metrics/` deberán mantener compatibilidad con sus consumidores o incorporar una migración controlada.

`MetricFormulas.php`, identificado como deprecated, no debe utilizarse para desarrollar nuevos cálculos.

---

# 5. FASE 1 — Auditoría semántica de datos reales

**Estado:** Pendiente de validación.

La auditoría estructural está documentada. La siguiente actividad consiste en confirmar el significado real de los datos y sus reglas de negocio.

Esta fase es un bloqueo obligatorio para el diseño definitivo del motor analítico.

## 5.1. Objetivo

Determinar si los datos disponibles permiten calcular correctamente los indicadores definidos en el PRD.

No se crearán tablas ni se modificarán fórmulas durante esta fase.

## 5.2. Aspectos que deben investigarse

### A. Unidades de tiempo

Confirmar la unidad de:

- `duration`
- `total_duration`
- `talk_time`
- `hold_time`
- `work_time`

Determinar si los valores se almacenan en segundos, milisegundos u otra unidad.

### B. Semántica de estados

Identificar:

- Catálogo completo de estados.
- Estados productivos y no productivos.
- Estados de conexión y desconexión.
- Estados de disponibilidad.
- Estados de pausa y sus motivos.
- Comportamiento de transiciones consecutivas.
- Representación de eventos sin cierre.

### C. Sesiones de agente

Confirmar:

- Si `agent_login_id` representa una sesión única.
- Si puede reutilizarse.
- Cómo identificar sesiones incompletas.
- Cómo manejar eventos fuera de orden.
- Cómo resolver sesiones que atraviesan medianoche.
- Cómo identificar reconexiones.

### D. Semántica de llamadas

Identificar:

- Catálogo completo de `call_type`.
- Significado de cada tipo.
- Identificador único de llamada.
- Reglas de duplicación.
- Transferencias.
- Llamadas atendidas y abandonadas.
- Llamadas sin agente.
- Llamadas con múltiples agentes.
- Atribución por CSQ y skill.

### E. Relación entre tiempos

Determinar si:

- Talk, Hold y Work son componentes excluyentes.
- `total_duration` incluye todos esos componentes.
- Existen solapamientos.
- Las llamadas pueden generar varios registros.
- Los tiempos de llamada coinciden con las transiciones de estado.

### F. Atribución histórica

Validar las fuentes de asignación organizacional y sus fechas de vigencia.

Regla obligatoria:

Cada evento debe atribuirse a la unidad organizativa y coordinación correspondientes al momento en que ocurrió.

Se utilizarán, según corresponda:

- `EmployeeOrganizationalAssignment::activeAt(date)`
- `TeamMember.joined_at`
- `TeamMember.left_at`
- `EmployeeSnapshot`

No se utilizará la asignación organizacional actual para reconstruir resultados históricos.

### G. Ventanas de procesamiento

Definir:

- Histórico inicial disponible.
- Frecuencia de actualización.
- Ventana de tolerancia para registros tardíos.
- Estrategia de actualización retroactiva.
- Criterios para considerar un período cerrado.

## 5.3. Entregables

| Entregable                      | Contenido                                           |
| ------------------------------- | --------------------------------------------------- |
| Diccionario de datos Cisco      | Campo, tipo, unidad y significado.                  |
| Catálogo de estados             | Estados, categorías y transiciones.                 |
| Catálogo de llamadas            | Tipos, CSQ, skills y reglas de atribución.          |
| Modelo de sesiones              | Reglas de inicio, cierre y reconstrucción.          |
| Matriz de anomalías             | Registros incompletos, duplicados y fuera de orden. |
| Informe de conciliación inicial | Comparación de muestras con Cisco/CUIC.             |
| Registro de decisiones          | Definiciones confirmadas y pendientes.              |

## 5.4. Criterio de salida

La fase se considera completada cuando los campos críticos tienen semántica confirmada y existe evidencia suficiente para definir las fórmulas y reglas de atribución.

Las incertidumbres no resueltas deben registrarse como bloqueos explícitos, no sustituirse por supuestos.

---

# 6. FASE 2 — Inventario y matriz de persistencia

**Estado:** Pendiente.

## 6.1. Objetivo

Determinar qué estructuras actuales pueden satisfacer las necesidades del BI y cuáles requieren modificaciones o nuevas tablas.

## 6.2. Matriz de decisión

Cada estructura deberá clasificarse como:

- **Reutilizar:** satisface la necesidad sin modificaciones.
- **Extender:** existe, pero requiere nuevos campos, índices o relaciones.
- **Crear:** no existe una estructura equivalente y el requerimiento justifica su incorporación.
- **Descartar:** no aporta valor al alcance actual.

## 6.3. Granularidad

Se priorizará la utilización de los hechos existentes:

- Llamadas.
- Intervalos de agente.
- Indicadores diarios.
- Dimensiones organizacionales.

No se crearán tablas independientes para intervalos de 15, 30 y 60 minutos si pueden obtenerse mediante agregación de los datos existentes.

Se permitirá materializar nuevas granularidades cuando se demuestre:

1. Que la estructura actual no permite obtener el resultado correctamente.
2. Que existe una necesidad de rendimiento.
3. Que el costo de procesamiento justifica la materialización.
4. Que se garantiza la consistencia entre agregados.

## 6.4. Nuevas estructuras candidatas

### Ranking

- `analytics_ranking_models`
- `analytics_ranking_metrics`
- `analytics_ranking_results`
- `analytics_ranking_snapshots`

Se crearán únicamente durante la Fase 6, una vez validados los indicadores.

### Procesamiento

- `analytics_processing_runs`

Se diseñará durante esta fase y se implementará en la Fase 4 para registrar ejecuciones, resultados, errores y reprocesos.

### Intervalos analíticos

`analytics_agent_intervals` será una estructura condicional.

Solo se creará si `fact_agent_interval` no puede representar correctamente los eventos o estados requeridos por el motor temporal.

## 6.5. Entregables

- Inventario actualizado de modelos y migraciones.
- Matriz reutilizar / extender / crear / descartar.
- Diagrama de persistencia.
- Definición de granularidades.
- Propuesta de índices y restricciones.
- Justificación de cada nueva tabla.

**Criterio de salida:** matriz de persistencia aprobada antes de crear migraciones.

---

# 7. FASE 3 — Diseño técnico

**Estado:** Pendiente.

## 7.1. Objetivo

Definir los contratos y responsabilidades de AnalyticsModule antes de implementar el motor y las interfaces.

## 7.2. Estructura propuesta

```text
app/Modules/AnalyticsModule/
├── Actions/
│   ├── ReconstructAgentSessionsAction.php
│   ├── CalculateStateMetricsAction.php
│   ├── DetectDataQualityAction.php
│   └── CalculateRankingAction.php
├── DTOs/
│   └── BiFilterDTO.php
├── Queries/
│   ├── GetExecutiveDashboardQuery.php
│   ├── GetAgentPerformanceQuery.php
│   ├── GetQueuePerformanceQuery.php
│   ├── GetStateDistributionQuery.php
│   └── GetTemporalAnalysisQuery.php
├── Models/
├── Policies/
│   └── BiPolicy.php
├── Providers/
├── Routes/
│   └── web.php
├── Livewire/
│   ├── Executive/
│   ├── Agents/
│   ├── Queues/
│   ├── States/
│   ├── Temporal/
│   ├── Ranking/
│   └── Administration/
└── Resources/
    └── Views/
```

La estructura definitiva se ajustará a las convenciones reales del módulo y a los patrones existentes en OPSIS.

## 7.3. Contratos

Definir:

- DTO de filtros.
- Consultas de lectura.
- Acciones de procesamiento.
- Contratos de métricas.
- Reglas de autorización.
- Contratos de exportación.
- Estrategia de paginación.
- Reglas de caché.
- Tratamiento de errores y datos incompletos.

## 7.4. Seguridad y permisos

Permisos candidatos:

- `bi.view`
- `bi.executive.view`
- `bi.agent.detail.view`
- `bi.ranking.config.manage`
- `bi.reprocess`
- `bi.export`

Antes de crear permisos se verificará si alguno puede mapearse de forma segura a los permisos existentes.

La autorización deberá controlar tanto el acceso a la pantalla como el alcance de los datos consultados.

Se tomará como referencia `ReportPolicy::scopeFilters()`.

## 7.5. Entregables

- Diseño técnico de arquitectura.
- ERD definitivo.
- Contratos DTO/Query/Action.
- Catálogo de KPIs.
- Matriz de permisos.
- Matriz de trazabilidad PRD → implementación.
- Plan de pruebas.

**Criterio de salida:** diseño aprobado antes de comenzar el motor analítico.

---

# 8. FASE 4 — Motor analítico y procesamiento

**Estado:** Pendiente.

## 8.1. Objetivo

Implementar los procesos que transforman los datos originales de Cisco en información analítica confiable.

## 8.2. Reconstrucción de sesiones

Implementar:

`ReconstructAgentSessionsAction`

Responsabilidades:

- Identificar sesiones de agentes.
- Reconstruir inicios y cierres.
- Detectar sesiones incompletas.
- Resolver transiciones fuera de orden.
- Manejar reconexiones.
- Procesar cruces de medianoche.
- Detectar eventos duplicados.
- Mantener trazabilidad con los registros de origen.

La persistencia resultante dependerá de la decisión tomada en la Fase 2.

## 8.3. Cálculo de estados

Implementar:

`CalculateStateMetricsAction`

Responsabilidades:

- Calcular tiempo por estado.
- Identificar disponibilidad.
- Calcular tiempos productivos y no productivos.
- Identificar desconexiones.
- Obtener métricas por intervalo.
- Consolidar resultados diarios.

Se reutilizarán las funciones compartidas cuando sus definiciones hayan sido validadas.

## 8.4. Correcciones de KPIs

Prioridades:

- KPI-001: Login reconstruido.
- KPI-007: Ocupación.
- KPI-008: Call Occupancy.
- KPI-009: Utilización.
- KPI-010: Availability.
- KPI-011: Not Ready Rate.
- KPI-012/013/014: Transiciones, sesiones y desconexiones.
- KPI-029/030: Calls per Hour / Day.
- KPI-031: Abandonment Rate.
- KPI-033: Skill.
- KPI-043/044: Variación y consistencia.

La lista definitiva dependerá del catálogo aprobado en la Fase 3.

## 8.5. Agregaciones

Las métricas agregadas por equipo, unidad y global deberán respetar la naturaleza del indicador.

No se utilizará `avg()` simple indiscriminadamente.

Se deberán distinguir:

- Indicadores aditivos.
- Tasas y porcentajes.
- Promedios ponderados.
- Ratios calculados desde componentes.
- Indicadores que requieren denominadores válidos.

Los resultados agregados deberán poder reconstruirse desde sus componentes.

## 8.6. Procesamiento y trazabilidad

Implementar `analytics_processing_runs` para registrar:

- Tipo de procesamiento.
- Período procesado.
- Fecha de inicio y finalización.
- Estado.
- Cantidad de registros examinados.
- Cantidad de registros procesados.
- Errores.
- Usuario o proceso iniciador.
- Referencia al reproceso.
- Versión de reglas de cálculo cuando corresponda.

Los procesos deben ser idempotentes y permitir reprocesar períodos sin duplicar resultados.

## 8.7. Calidad de datos

Implementar:

`DetectDataQualityAction`

Controles iniciales:

1. Registros duplicados.
2. Fechas inválidas.
3. Duraciones negativas.
4. Duraciones inconsistentes.
5. Sesiones sin cierre.
6. Llamadas sin agente.
7. Estados desconocidos.
8. Relaciones organizacionales inexistentes.
9. Registros fuera de la ventana esperada.
10. Inconsistencias entre llamadas y estados.

## 8.8. Entregables

- Motor de reconstrucción de sesiones.
- Motor de métricas temporales.
- Agregaciones corregidas.
- Registro de procesamiento.
- Detección de anomalías.
- Pruebas unitarias y de integración.
- Conciliación inicial de KPIs.

**Criterio de salida:** los indicadores críticos deben superar las pruebas y conciliaciones definidas antes de alimentar los dashboards como datos oficiales.

---

# 9. FASE 5 — Dashboards y consultas BI

**Estado:** Pendiente.

## 9.1. Objetivo

Construir las interfaces analíticas consumiendo exclusivamente Queries y contratos de lectura.

## 9.2. Funcionalidades

### BI-FUN-001 — Executive Dashboard

Ruta:

`/bi/executive`

Componente:

`Executive/ExecutiveDashboard`

Contenido:

- Volumen de llamadas.
- Ocupación.
- Utilización.
- Disponibilidad.
- AHT.
- ASA.
- Abandono.
- Evolución temporal.
- Comparación contra período anterior.

### BI-FUN-002 — Agent Performance

Rutas:

- `/bi/agents`
- `/bi/agents/{employee}`

Componentes:

`Agents/AgentPerformance`

Contenido:

- Ficha del agente.
- Indicadores individuales.
- Tiempo por estado.
- Sesiones.
- Evolución histórica.
- Comparación contra equipo.
- Historial organizacional.

### BI-FUN-003 — Queue Performance

Ruta:

`/bi/queues`

Componente:

`Queues/QueuePerformance`

Contenido:

- Volumen por cola.
- Llamadas atendidas.
- Llamadas abandonadas.
- AHT.
- ASA.
- Transferencias.
- Rendimiento por skill.
- Distribución por tipo de llamada.

### BI-FUN-004 — State Analysis

Ruta:

`/bi/states`

Componente:

`States/StateDistribution`

Contenido:

- Distribución de estados.
- Tiempo conectado.
- Tiempo disponible.
- Tiempo no disponible.
- Sesiones.
- Desconexiones.
- Línea temporal de estados.

### BI-FUN-005 — Temporal Analysis

Ruta:

`/bi/temporal`

Componente:

`Temporal/TemporalAnalysis`

Contenido:

- Análisis por intervalos.
- Comparación por hora y día.
- Heatmaps.
- Tendencias.
- Detección de anomalías mediante reglas configurables.

El análisis utilizará los intervalos existentes y agregaciones derivadas cuando sea posible.

## 9.3. Diseño visual

Se utilizará el `DESIGN.md` existente como referencia obligatoria.

Se reutilizarán los componentes:

- `x-wfm.*`
- `x-reporting.filters`
- `x-apex-chart`

Lineamientos:

- Paleta navy `#0f172a` y azul `#0284c7`.
- Tablas compactas de 32/34 px.
- KPI cards.
- Barra de filtros consistente.
- Estados Loading, Empty, Error y Denied.
- Diseño responsive.
- Jerarquía visual clara.
- Gráficos con leyendas y unidades explícitas.

## 9.4. Requisitos técnicos

- Sin consultas Eloquent en las vistas.
- Sin lógica de negocio en Livewire.
- Sin N+1.
- Filtros centralizados en `BiFilterDTO`.
- Paginación para conjuntos grandes.
- Autorización en consultas.
- Caché cuando corresponda.
- Objetivo de respuesta inferior a 3 segundos para consultas habituales, sujeto a volumen y entorno de prueba.

## 9.5. Exportaciones

Se reutilizarán las capacidades de ReportingModule.

El BI no duplicará los mecanismos de exportación.

Debe garantizarse que los datos exportados respeten:

- Los filtros aplicados.
- Los permisos del usuario.
- La misma definición de KPI.
- La misma ventana temporal.
- La misma atribución organizacional.

**Criterio de salida:** cada dashboard debe presentar resultados conciliados con el motor analítico y mantener consistencia entre pantalla y exportación.

---

# 10. FASE 6 — Ranking ponderado

**Estado:** Pendiente de validación de KPIs.

No se implementará el ranking hasta que los indicadores que lo alimentan estén definidos y conciliados.

## 10.1. Objetivo

Crear un mecanismo configurable para evaluar el rendimiento de los agentes mediante indicadores ponderados.

## 10.2. Funcionalidades

- Crear modelos de evaluación.
- Definir indicadores.
- Configurar ponderaciones.
- Definir dirección de mejora.
- Establecer umbrales.
- Configurar muestras mínimas.
- Activar y archivar versiones.
- Calcular resultados.
- Consultar históricos.

## 10.3. Reglas

- La suma de ponderaciones debe ser 100%.
- Los modelos activos deben tener una versión identificable.
- Los resultados históricos deben ser inmutables.
- Las muestras insuficientes deben excluirse o marcarse según la política aprobada.
- No se deben comparar agentes con datos incompletos sin advertirlo.
- La normalización debe estar documentada.
- Los cambios de configuración no deben alterar rankings históricos.

## 10.4. Persistencia candidata

- `analytics_ranking_models`
- `analytics_ranking_metrics`
- `analytics_ranking_results`
- `analytics_ranking_snapshots`

## 10.5. Interfaces

- `/bi/ranking`
- `/bi/ranking/models`

Permisos:

- `bi.view`
- `bi.ranking.config.manage`

**Criterio de salida:** ranking reproducible, versionado y validado con muestras reales.

---

# 11. FASE 7 — Conciliación y aseguramiento de calidad

**Estado:** Obligatoria antes de considerar terminado el módulo.

La conciliación no se limitará a esta fase: acompañará las fases 1, 4, 5 y 6.

## 11.1. Objetivo

Comprobar que los resultados analíticos representan correctamente la operación y que las transformaciones no alteran la integridad de los datos.

## 11.2. Conciliación con Cisco/CUIC

Para cada KPI:

1. Seleccionar período.
2. Seleccionar agente, equipo o cola.
3. Obtener resultado desde OPSIS.
4. Obtener resultado de referencia Cisco/CUIC.
5. Comparar valores.
6. Identificar diferencias.
7. Documentar causas.
8. Definir tolerancia.
9. Aprobar o rechazar el indicador.

Las diferencias deben clasificarse, por ejemplo, en:

- Diferencias de definición.
- Diferencias de zona horaria.
- Diferencias de atribución.
- Registros tardíos.
- Duplicados.
- Diferencias de granularidad.
- Redondeo.
- Datos incompletos.

No se establecerán tolerancias arbitrarias: deben justificarse según la fuente y la definición del indicador.

## 11.3. Pruebas

### Unitarias

- Fórmulas de KPIs.
- Normalización.
- Reconstrucción de sesiones.
- Reglas de atribución.
- Agregaciones ponderadas.

### Integración

- Lectura de fuentes.
- Procesamiento de intervalos.
- Consolidación diaria.
- Reprocesos.
- Consistencia de datos.

### Feature

- Dashboard ejecutivo.
- Ficha de agente.
- Rendimiento por cola.
- Análisis temporal.
- Ranking.
- Administración de procesamiento.
- Permisos y alcance de datos.

### Rendimiento

- Consultas con períodos amplios.
- Grandes cantidades de agentes.
- Filtros combinados.
- Exportaciones.
- Ausencia de N+1.

## 11.4. Criterio de salida

El módulo se considerará aceptado cuando:

- Los KPIs críticos estén conciliados.
- Las diferencias estén justificadas.
- Los procesos sean idempotentes.
- Los permisos estén comprobados.
- Los dashboards sean consistentes.
- Los resultados históricos sean reproducibles.
- Se cumplan los requisitos no funcionales aprobados.

---

# 12. Matriz de trazabilidad PRD → implementación

| Funcionalidad         | Estado inicial | Implementación prevista                                          | Fase |
| --------------------- | -------------- | ---------------------------------------------------------------- | ---- |
| BI-FUN-001 Executive  | Parcial        | `GetExecutiveDashboardQuery` + Livewire Dashboard                | 3–5  |
| BI-FUN-002 Agents     | Parcial        | `GetAgentPerformanceQuery` + reconstrucción de sesiones          | 3–5  |
| BI-FUN-003 Queues     | Parcial        | `GetQueuePerformanceQuery`                                       | 3–5  |
| BI-FUN-004 States     | Faltante       | `ReconstructAgentSessionsAction` + `CalculateStateMetricsAction` | 3–4  |
| BI-FUN-005 Ranking    | Faltante       | Modelos versionados + `CalculateRankingAction`                   | 6    |
| BI-FUN-006 Temporal   | Parcial        | `GetTemporalAnalysisQuery`                                       | 3–5  |
| BI-FUN-007 Processing | Parcial        | `analytics_processing_runs` + `DetectDataQualityAction`          | 2–4  |
| Exportaciones         | Parcial        | Reutilización de ReportingModule                                 | 5    |
| RBAC BI               | Parcial        | `BiPolicy` + permisos específicos                                | 3–5  |

La matriz deberá ampliarse durante la Fase 3 con cada KPI del PRD, su fórmula, origen, destino, consulta, vista, permiso y prueba de aceptación.

---

# 13. Archivos afectados

La siguiente relación es una previsión de trabajo, no una autorización para modificar todos los archivos.

## 13.1. Archivos candidatos a creación

```text
app/Modules/AnalyticsModule/
├── DTOs/
│   └── BiFilterDTO.php
├── Queries/
│   ├── GetExecutiveDashboardQuery.php
│   ├── GetAgentPerformanceQuery.php
│   ├── GetQueuePerformanceQuery.php
│   ├── GetStateDistributionQuery.php
│   └── GetTemporalAnalysisQuery.php
├── Actions/
│   ├── ReconstructAgentSessionsAction.php
│   ├── CalculateStateMetricsAction.php
│   ├── DetectDataQualityAction.php
│   └── CalculateRankingAction.php
├── Policies/
│   └── BiPolicy.php
├── Routes/
│   └── web.php
├── Livewire/
│   ├── Executive/
│   ├── Agents/
│   ├── Queues/
│   ├── States/
│   ├── Temporal/
│   ├── Ranking/
│   └── Administration/
└── Resources/
    └── Views/
```

## 13.2. Archivos candidatos a modificación

| Archivo                                                | Motivo                                 | Condición                                      |
| ------------------------------------------------------ | -------------------------------------- | ---------------------------------------------- |
| `AnalyticsModule/Providers/ModuleServiceProvider.php`  | Registrar rutas, políticas y procesos. | Fase 3–5.                                      |
| `Shared/Support/Metrics/ServiceQualityMetrics.php`     | Corregir fórmulas.                     | Solo con evidencia y análisis de consumidores. |
| `Shared/Support/Metrics/RealtimeMetrics.php`           | Validar y ajustar métricas temporales. | Solo con evidencia.                            |
| `AnalyticsModule/Actions/CalculateDailyKpisAction.php` | Corregir agregaciones y cálculos.      | Fase 4.                                        |
| `RolesAndPermissionsSeeder.php`                        | Incorporar permisos BI faltantes.      | Fase 3–5.                                      |

## 13.3. Migraciones candidatas

- `analytics_processing_runs`.
- `analytics_ranking_models`.
- `analytics_ranking_metrics`.
- `analytics_ranking_results`.
- `analytics_ranking_snapshots`.

La creación de `analytics_agent_intervals` queda condicionada al resultado de la auditoría y del inventario de persistencia.

---

# 14. Estrategia de pruebas y aceptación

Cada funcionalidad deberá contar con:

- Prueba unitaria de reglas de negocio.
- Prueba de integración con persistencia.
- Prueba funcional cuando corresponda.
- Validación de permisos.
- Validación de datos históricos.
- Evidencia de conciliación.

## 14.1. Casos críticos

- Sesión completa.
- Sesión sin cierre.
- Reconexión.
- Cruce de medianoche.
- Cambio de coordinación.
- Transiciones con mismo timestamp.
- Eventos fuera de orden.
- Llamadas duplicadas.
- Llamadas transferidas.
- Llamadas sin agente.
- Cambio de CSQ.
- Datos tardíos.
- Reproceso de período.
- Agregaciones con denominadores diferentes.
- Ranking con muestra insuficiente.

## 14.2. Definición de terminado

Una funcionalidad no se considera terminada por tener una vista o una consulta implementada.

Debe cumplir:

1. Requerimiento trazable.
2. Lógica de negocio implementada.
3. Persistencia validada.
4. Permisos aplicados.
5. Pruebas aprobadas.
6. Conciliación cuando corresponda.
7. Documentación actualizada.
8. Integración con el flujo real de la aplicación.

---

# 15. Gestión de riesgos y decisiones pendientes

| Riesgo                                   | Impacto                                    | Tratamiento                    |
| ---------------------------------------- | ------------------------------------------ | ------------------------------ |
| Unidades de tiempo desconocidas          | KPIs incorrectos                           | Auditoría semántica.           |
| Sesiones ambiguas                        | Tiempo conectado incorrecto                | Reconstrucción y validación.   |
| Identificadores de llamada insuficientes | Duplicados y transferencias mal atribuidas | Investigación de claves.       |
| Cambios organizacionales                 | Histórico incorrecto                       | Atribución temporal.           |
| Diferencias Cisco/CUIC                   | Pérdida de confianza                       | Conciliación por KPI.          |
| Fórmulas compartidas                     | Regresiones en otros módulos               | Análisis de impacto y pruebas. |
| Granularidades distintas                 | Comparaciones incorrectas                  | Modelo temporal consistente.   |
| Registros tardíos                        | Indicadores incompletos                    | Ventana de actualización.      |
| Ranking prematuro                        | Evaluaciones injustas                      | Bloquear hasta validar KPIs.   |

## 15.1. Registro de decisiones pendientes

1. Unidad de `duration`, `total_duration`, `talk_time`, `hold_time` y `work_time`.
2. Semántica de los estados Cisco.
3. Unicidad y ciclo de vida de `agent_login_id`.
4. Identificadores para deduplicación de llamadas y transferencias.
5. Relación temporal entre Talk, Hold y Work.
6. Comportamiento de Logged Out.
7. Catálogo completo de `call_type`.
8. Reglas de atribución de llamadas transferidas y multiagente.
9. Fuente oficial del historial de coordinación.
10. Histórico inicial y ventana de registros tardíos.
11. Definición oficial de cada KPI y sus denominadores.
12. Tolerancias de conciliación con Cisco/CUIC.

---

# 16. Secuencia de ejecución y autorizaciones

| Fase | Actividad                  | Entregable de aprobación                             |
| ---- | -------------------------- | ---------------------------------------------------- |
| 1    | Auditoría semántica        | Diccionario de datos y conciliación inicial.         |
| 2    | Inventario de persistencia | Matriz reutilizar/extender/crear.                    |
| 3    | Diseño técnico             | ERD, contratos, KPIs y RBAC.                         |
| 4    | Motor analítico            | Procesamiento, pruebas y métricas conciliadas.       |
| 5    | Dashboards                 | Interfaces funcionales y exportaciones consistentes. |
| 6    | Ranking                    | Modelos versionados y resultados reproducibles.      |
| 7    | Validación integral        | Evidencia de aceptación y cierre técnico.            |

Cada fase requiere revisión de sus entregables antes de autorizar la siguiente.

Se permite preparar documentación y pruebas exploratorias durante las fases previas, pero no se deben introducir cambios funcionales que dependan de decisiones todavía no aprobadas.

---

# 17. Autorización solicitada

Se solicita aprobar:

1. `AnalyticsModule` como propietario del BI del Contact Center.
2. La estrategia de reutilización de modelos, tablas y procesos existentes.
3. La estructura de siete fases.
4. La auditoría semántica como primera actividad ejecutable.
5. La prohibición de modificar código, migraciones y fórmulas hasta aprobar los entregables de auditoría y diseño.

**Primera actividad autorizada propuesta:** preparar y ejecutar la auditoría semántica de las fuentes `AgentStateTransition` y `AgentCallPerformance`, contrastando los resultados con Cisco/CUIC.

**Resultado esperado:** disponer de evidencia suficiente para aprobar la matriz de persistencia y el diseño definitivo del motor analítico.

**Estado final de esta propuesta:** pendiente de aprobación del plan. 
