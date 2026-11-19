He revisado tu menú, el inventario de las 210 vistas Blade y el documento de trazabilidad de módulos y casos de uso de OPSIS.

Mi propuesta es **conservar exactamente la jerarquía de navegación que tienes**, incluyendo los submenús anidados, pero convertir cada opción en una definición funcional de la pantalla.

Utilizaré este patrón:

- **Nombre:** nombre funcional de la pantalla.
- **Ruta:** nombre de la ruta Laravel.
- **Descripción:** propósito de la pantalla.
- **Componentes:** vistas Livewire/Blade que intervienen.
- **Acciones:** operaciones que el usuario puede ejecutar y casos de uso asociados.

Una precisión importante: diferenciaré las Actions existentes de las operaciones funcionales que todavía no tienen una Action identificada. No voy a inventar clases para completar el inventario.

# **Árbol funcional del menú de OPSIS**

## **1. Dashboard**

**Dashboard**

- **Ruta:** `dashboard`
- **Descripción:** Panel principal de OPSIS. Presenta una visión general del sistema, accesos rápidos, notificaciones y datos relevantes según el perfil del usuario.
- **Componentes:** Dashboard principal (vista por confirmar en el inventario).
- **Acciones:**
  - Consultar indicadores generales.
  - Consultar notificaciones.
  - Acceder a módulos y funcionalidades autorizadas.

## **2. Mi Trabajo**

Espacio personal del colaborador para consultar su jornada, horario y gestionar solicitudes.

**Mi Horario**

- **Ruta:** `schedules.my-schedule`
- **Descripción:** Consulta del horario semanal asignado al colaborador, incluyendo turnos, descansos y actividades programadas.
- **Componentes:** `WfmModule/livewire/my-schedule.blade.php`
- **Acciones:**
  - Consultar horario semanal.
  - Consultar turnos asignados.
  - Consultar actividades programadas.

**Mi Jornada**

- **Ruta:** `schedules.my-day`
- **Descripción:** Panel diario del colaborador que presenta su jornada, estado operativo, adherencia y actividad registrada.
- **Componentes:**
  - `WfmModule/livewire/my-day.blade.php`
  - `my-day/header-widget.blade.php`
  - `my-day/kpi-widget.blade.php`
  - `my-day/timeline-widget.blade.php`
  - `my-day/schedule-compliance-widget.blade.php`
  - `my-day/state-distribution-widget.blade.php`
  - `my-day/not-ready-breakdown-widget.blade.php`
  - `my-day/queue-performance-widget.blade.php`
  - `my-day/recent-transitions-widget.blade.php`
- **Acciones:**
  - Consultar jornada diaria.
  - Consultar estado actual.
  - Consultar adherencia al horario.Tu tarea 
  - Consultar transiciones de estados.
  - Consultar indicadores de desempeño.
  - Resolver el estado esperado mediante `GetExpectedAgentStateAction`.

**Solicitar Permiso**

- **Ruta:** `schedules.leave-request`
- **Descripción:** Registro de solicitudes de permisos, ausencias u otras excepciones que requieren autorización.
- **Componentes:** `WfmModule/livewire/request-leave.blade.php`
- **Acciones:**
  - Registrar solicitud de permiso.
  - Consultar información de la solicitud.
  - Enviar solicitud al flujo de aprobación.

**Solicitar Cambio de Turno**

- **Ruta:** `schedules.swap-request`
- **Descripción:** Gestión de solicitudes de intercambio de turnos entre colaboradores.
- **Componentes:** `WfmModule/livewire/request-shift-swap.blade.php`
- **Acciones:**
  - Registrar solicitud de intercambio.
  - Seleccionar turno o colaborador involucrado.
  - Consultar condiciones del intercambio.
  - Enviar solicitud para aprobación.

**Historial de Permisos**

- **Ruta:** `schedules.leave-history`
- **Descripción:** Consulta del historial de solicitudes de permisos, sus fechas, estados y resoluciones.
- **Componentes:** `WfmModule/livewire/leave-request-history.blade.php`
- **Acciones:**
  - Consultar solicitudes anteriores.
  - Filtrar por fechas y estado.
  - Consultar detalle de solicitudes.

**Historial de Cambios**

- **Ruta:** `schedules.swap-history`
- **Descripción:** Consulta del historial de solicitudes de intercambio de turnos y sus resultados.
- **Componentes:** `WfmModule/livewire/swap-request-history.blade.php`
- **Acciones:**
  - Consultar intercambios solicitados.
  - Consultar estado de las solicitudes.
  - Consultar resoluciones.

## **3. Mi Equipo**

Herramientas de supervisión y coordinación para gestionar colaboradores, solicitudes y excepciones del equipo.

**Dashboard del Equipo**

- **Ruta:** `schedules.team-dashboard`
- **Descripción:** Panel consolidado de la situación del equipo, horarios, disponibilidad, solicitudes y cumplimiento operativo.
- **Componentes:** `WfmModule/livewire/team-dashboard.blade.php`
- **Acciones:**
  - Consultar indicadores del equipo.
  - Consultar disponibilidad.
  - Consultar solicitudes pendientes.
  - Consultar cumplimiento de horarios.

**Mi Equipo**

- **Ruta:** `schedules.my-team`
- **Descripción:** Consulta de los colaboradores que pertenecen al ámbito de supervisión del usuario.
- **Componentes:** `WfmModule/livewire/my-team.blade.php`
- **Acciones:**
  - Consultar integrantes.
  - Consultar información de colaboradores.
  - Consultar asignaciones y estructura del equipo.

**Aprobar Permisos**

- **Ruta:** `schedules.manager-approvals`
- **Descripción:** Bandeja de revisión y resolución de solicitudes de permisos de los colaboradores.
- **Componentes:** `WfmModule/livewire/manager-approvals.blade.php`
- **Acciones:**
  - Consultar solicitudes pendientes.
  - Aprobar solicitudes.
  - Rechazar solicitudes.
  - Registrar resolución.

**Aprobaciones Pendientes**

- **Ruta:** `workflows.pending`
- **Descripción:** Bandeja centralizada de tareas y aprobaciones pendientes asignadas al usuario.
- **Componentes:** `WorkflowsModule/livewire/pending-approvals.blade.php`
- **Acciones:**
  - Consultar aprobaciones pendientes.
  - Consultar detalle de solicitudes.
  - Ejecutar decisiones de aprobación o rechazo según el flujo.
  - Consultar estado de los procesos.

**Resumen de Solicitudes**

- **Ruta:** `schedules.request-summary`
- **Descripción:** Vista consolidada de las solicitudes de permisos e intercambios realizadas por los colaboradores.
- **Componentes:** `WfmModule/livewire/request-summary.blade.php`
- **Acciones:**
  - Consultar solicitudes por período.
  - Filtrar por colaborador y estado.
  - Consultar distribución de solicitudes.
  - Consultar resultados de aprobación.

**Excepciones**

- **Ruta:** `schedules.exceptions`
- **Descripción:** Administración y seguimiento de excepciones que afectan la planificación y cumplimiento de los horarios.
- **Componentes:** `WfmModule/livewire/manage-schedule-exceptions.blade.php`
- **Acciones:**
  - Consultar excepciones.
  - Registrar excepciones.
  - Modificar excepciones.
  - Eliminar excepciones.
  - Consultar afectaciones sobre la jornada.

## **4. Planificación**

Herramientas para calcular necesidades operativas, diseñar horarios y administrar los elementos que intervienen en la planificación.

**Planificación Semanal**

- **Ruta:** `schedules.planning`
- **Descripción:** Elaboración, edición y gestión de la planificación semanal de los colaboradores y equipos.
- **Componentes:**
  - `WfmModule/livewire/weekly-planning.blade.php`
  - `WfmModule/livewire/weekly-planning-teams.blade.php`
  - `WfmModule/livewire/employee-weekly-planning.blade.php`
  - `WfmModule/livewire/team-weekly-planning.blade.php`
  - `WfmModule/livewire/import-weekly-schedule.blade.php`
- **Acciones:**
  - Consultar planificación.
  - Crear y modificar asignaciones.
  - Importar horarios.
  - Distribuir colaboradores en turnos.
  - Validar conflictos de planificación.
  - Publicar planificación semanal.

**Forecast**

- **Ruta:** `operations.forecast`
- **Descripción:** Proyección de demanda de contactos a partir de información histórica y parámetros de pronóstico.
- **Componentes:** `OperationsModule/livewire/forecast-manager.blade.php`
- **Acciones:**
  - Consultar históricos de volumen.
  - Configurar parámetros de pronóstico.
  - Calcular proyecciones.
  - Consultar resultados de forecast.
  - Comparar demanda proyectada con resultados reales.

**Dotación**

- **Ruta:** `operations.staffing`
- **Descripción:** Análisis de la cantidad de colaboradores requeridos para atender la demanda proyectada, considerando niveles de servicio y productividad.
- **Componentes:**
  - `OperationsModule/livewire/staffing-dashboard.blade.php`
  - `OperationsModule/livewire/staffing-analysis.blade.php`
- **Acciones:**
  - Calcular agentes requeridos.
  - Analizar cobertura de personal.
  - Comparar dotación requerida y disponible.
  - Evaluar necesidades de personal.

**Capacidad**

- **Ruta:** `operations.capacity`
- **Descripción:** Análisis de capacidad operativa para determinar si los recursos disponibles pueden atender la demanda prevista.
- **Componentes:**
  - `OperationsModule/livewire/capacity-dashboard.blade.php`
  - `OperationsModule/livewire/capacity-analysis.blade.php`
- **Acciones:**
  - Consultar capacidad disponible.
  - Calcular capacidad operativa.
  - Comparar capacidad y demanda.
  - Identificar déficits o excedentes.

**Merma**

- **Ruta:** `operations.shrinkage`
- **Descripción:** Análisis de las pérdidas de capacidad productiva ocasionadas por ausencias, descansos, permisos, actividades no telefónicas y otros factores.
- **Componentes:** `OperationsModule/livewire/shrinkage-dashboard.blade.php`
- **Acciones:**
  - Calcular porcentaje de merma.
  - Consultar distribución de tiempos no productivos.
  - Analizar causas de merma.
  - Comparar resultados por equipo y período.

**Escenarios**

- **Ruta:** `operations.scenarios`
- **Descripción:** Evaluación de diferentes escenarios de demanda, dotación y capacidad para apoyar la toma de decisiones de planificación.
- **Componentes:** `OperationsModule/livewire/scenario-comparison.blade.php`
- **Acciones:**
  - Configurar escenarios.
  - Comparar escenarios.
  - Evaluar impacto sobre la capacidad.
  - Analizar diferencias entre proyecciones.

**Turnos Base**

- **Ruta:** `schedules.shifts`
- **Descripción:** Administración del catálogo de turnos y jornadas que sirven como base para construir las planificaciones semanales.
- **Componentes:** `WfmModule/livewire/manage-schedules.blade.php`
- **Acciones:**
  - Consultar turnos.
  - Crear turnos.
  - Modificar turnos.
  - Administrar horarios y configuraciones de turnos.

**Actividades Intradía**

- **Ruta:** `schedules.intraday-activities.manage`
- **Descripción:** Administración de actividades intradía y su asignación a colaboradores dentro de períodos operativos aprobados.
- **Componentes:** `WfmModule/livewire/manage-intraday-activities.blade.php`
- **Acciones:**
  - Consultar actividades intradía.
  - Crear y modificar períodos aprobados.
  - Asignar actividades.
  - Eliminar asignaciones.
  - Validar disponibilidad y solapamientos.

**Actividades Programadas**

- **Ruta:** `schedules.scheduled-activities`
- **Descripción:** Administración de las definiciones de actividades programadas que pueden incorporarse a los horarios.
- **Componentes:** `WfmModule/livewire/manage-scheduled-activities.blade.php`
- **Acciones:**
  - Consultar actividades.
  - Crear definiciones.
  - Modificar definiciones.
  - Administrar tipos y duraciones.

**Aprobar Cambios**

- **Ruta:** `schedules.wfm-approvals`
- **Descripción:** Administración de las aprobaciones de intercambios de turnos desde la perspectiva del área WFM.
- **Componentes:** `WfmModule/livewire/wfm-swap-approvals.blade.php`
- **Acciones:**
  - Consultar solicitudes de intercambio.
  - Aprobar solicitudes.
  - Rechazar solicitudes.
  - Gestionar resoluciones.

**Catálogos**

- **Ruta:** `schedules.activity-types`
- **Descripción:** Administración de los catálogos operativos utilizados para identificar estados de agentes, tipos de actividades y motivos de ausencia.
- **Componentes:**
  - `WfmModule/livewire/manage-activity-types.blade.php`
  - `WfmModule/livewire/manage-absence-reasons.blade.php`
  - `WfmModule/livewire/manage-agent-states.blade.php`
- **Acciones:**
  - Consultar catálogos.
  - Crear y modificar tipos de actividad.
  - Administrar motivos de ausencia.
  - Administrar estados de agentes.

**Configuración Operativa**

- **Ruta:** `schedules.operational-settings`
- **Descripción:** Administración de los parámetros y configuraciones que regulan el funcionamiento de los procesos WFM.
- **Componentes:** `WfmModule/livewire/operational-settings.blade.php`
- **Acciones:**
  - Consultar configuraciones.
  - Modificar parámetros operativos.
  - Guardar configuraciones.

## **5. Operación**

Herramientas para monitorear la operación del centro de contacto y supervisar su comportamiento en tiempo real.

**Torre de Control**

- **Ruta:** `operations.dashboard`
- **Descripción:** Centro de supervisión operativa que consolida indicadores, alertas, disponibilidad, cumplimiento, colas y rendimiento de los equipos.
- **Componentes:**
  - `OperationsModule/livewire/control-tower/control-tower-dashboard.blade.php`
  - `header-widget.blade.php`
  - `hero-stats-widget.blade.php`
  - `operational-status-widget.blade.php`
  - `coverage-matrix-widget.blade.php`
  - `adherence-heatmap-widget.blade.php`
  - `occupancy-chart-widget.blade.php`
  - `sla-asa-chart-widget.blade.php`
  - `queue-table-widget.blade.php`
  - `team-performance-widget.blade.php`
  - `forecast-comparison-widget.blade.php`
  - `activity-feed-widget.blade.php`
  - `timeline-widget.blade.php`
  - `alert-feed-widget.blade.php`
  - `notification-center-widget.blade.php`
  - `pending-approvals-widget.blade.php`
- **Acciones:**
  - Consultar indicadores generales.
  - Consultar estado operativo.
  - Consultar cobertura de personal.
  - Consultar adherencia.
  - Consultar ocupación y nivel de servicio.
  - Consultar alertas.
  - Consultar aprobaciones pendientes.
  - Consultar actividad reciente.

**Tiempo Real**

- **Ruta:** `operations.realtime`
- **Descripción:** Monitoreo de los colaboradores y sus estados operativos, permitiendo identificar disponibilidad, ocupación y desviaciones respecto a la planificación.
- **Componentes:**
  - `OperationsModule/livewire/realtime-monitoring.blade.php`
  - `agent-realtime-card.blade.php`
  - `agent-timeline.blade.php`
- **Acciones:**
  - Consultar estados actuales.
  - Consultar transiciones de estados.
  - Consultar actividad de agentes.
  - Identificar desviaciones operativas.
  - Calcular adherencia real mediante `CalculateRealAdherenceAction`.

**Disponibilidad**

- **Ruta:** `operations.availability`
- **Descripción:** Consulta de la disponibilidad efectiva de los colaboradores durante la jornada, considerando horarios, estados y actividades intradía.
- **Componentes:** `OperationsModule/livewire/intraday-availability.blade.php`
- **Acciones:**
  - Consultar disponibilidad.
  - Consultar capacidad disponible.
  - Identificar colaboradores disponibles y no disponibles.
  - Consultar distribución de estados.

**Estado de Colas**

- **Ruta:** `operations.queues`
- **Descripción:** Supervisión del comportamiento de las colas de atención, incluyendo volumen, tiempos de espera, nivel de servicio y desempeño.
- **Componentes:** `OperationsModule/livewire/queue-performance-report.blade.php`
- **Acciones:**
  - Consultar estadísticas por cola.
  - Consultar llamadas recibidas y atendidas.
  - Consultar llamadas abandonadas.
  - Consultar ASA, AHT y SLA.
  - Comparar desempeño de colas.

**Intervalos**

- **Ruta:** `operations.intervals`
- **Descripción:** Análisis de la operación segmentada en intervalos de tiempo, permitiendo evaluar demanda, atención, capacidad y cumplimiento.
- **Componentes:** `OperationsModule/livewire/interval-dashboard.blade.php`
- **Acciones:**
  - Consultar métricas por intervalo.
  - Comparar intervalos.
  - Consultar volumen de contactos.
  - Analizar nivel de servicio.
  - Consultar métricas de agentes y colas.

**Llamadas en Vivo**

- **Ruta:** `operations.calls`
- **Descripción:** Consulta de llamadas y registros operativos disponibles para supervisión y seguimiento.
- **Componentes:** `OperationsModule/livewire/call-query.blade.php`
- **Acciones:**
  - Consultar llamadas.
  - Filtrar registros por criterios.
  - Consultar información de llamadas.
  - Consultar registros relacionados.

## **6. Analítica**

Herramientas para transformar los datos operativos en indicadores, tendencias y análisis de desempeño.

**KPIs**

- **Ruta:** `operations.kpis`
- **Descripción:** Panel de indicadores clave de rendimiento del centro de contacto.
- **Componentes:** `OperationsModule/livewire/kpi-dashboard.blade.php`
- **Acciones:**
  - Consultar indicadores.
  - Comparar resultados contra objetivos.
  - Consultar métricas por período.
  - Calcular y consultar métricas diarias mediante `CalculateDailyMetricsAction`.

**Tendencias**

- **Ruta:** `operations.trends`
- **Descripción:** Análisis de la evolución histórica de los indicadores operativos para identificar patrones y variaciones.
- **Componentes:** `OperationsModule/livewire/trends-dashboard.blade.php`
- **Acciones:**
  - Consultar tendencias históricas.
  - Comparar períodos.
  - Identificar variaciones.
  - Analizar evolución de indicadores.

**Skills**

- **Ruta:** `operations.skills`
- **Descripción:** Análisis de competencias de los colaboradores y su cobertura respecto a las necesidades de las colas de atención.
- **Componentes:** `OperationsModule/livewire/skills-heatmap.blade.php`
- **Acciones:**
  - Consultar competencias.
  - Analizar cobertura por cola.
  - Identificar brechas de competencias.
  - Consultar distribución de habilidades.

**Comparativos**

- **Ruta:** `operations.comparison`
- **Descripción:** Comparación de resultados operativos entre diferentes períodos, equipos, colas o indicadores.
- **Componentes:** `OperationsModule/livewire/comparison-dashboard.blade.php`
- **Acciones:**
  - Seleccionar períodos de comparación.
  - Comparar indicadores.
  - Consultar variaciones.
  - Analizar diferencias de rendimiento.

**Explorador de Datos**

- **Ruta:** `operations.explorer`
- **Descripción:** Herramienta para explorar y consultar información operativa mediante filtros y criterios de búsqueda.
- **Componentes:** `OperationsModule/livewire/data-explorer.blade.php`
- **Acciones:**
  - Consultar conjuntos de datos.
  - Aplicar filtros.
  - Explorar registros.
  - Consultar resultados.

**Desempeño**

Agrupa las herramientas para evaluar el rendimiento individual y colectivo.

**Scorecard**

- **Ruta:** `operations.performance`
- **Descripción:** Cuadro de mando de desempeño individual que consolida los principales indicadores de productividad y cumplimiento.
- **Componentes:** `OperationsModule/livewire/performance-scorecard.blade.php`
- **Acciones:**
  - Consultar indicadores individuales.
  - Evaluar cumplimiento de objetivos.
  - Consultar productividad.
  - Consultar adherencia y ocupación.

**Dashboard de Agente**

- **Ruta:** `operations.agent-performance`
- **Descripción:** Panel detallado del rendimiento de un colaborador, con métricas de llamadas, tiempos y productividad.
- **Componentes:** `OperationsModule/livewire/agent-performance-dashboard.blade.php`
- **Acciones:**
  - Consultar desempeño individual.
  - Consultar volumen de llamadas.
  - Consultar AHT.
  - Consultar tiempos de conversación y disponibilidad.
  - Consultar productividad.

**Resumen por Equipo**

- **Ruta:** `operations.team-performance`
- **Descripción:** Análisis consolidado del desempeño de los integrantes de un equipo.
- **Componentes:**
  - `OperationsModule/livewire/team-performance-summary.blade.php`
  - `ConnectModule/livewire/team-performance-summary.blade.php`
- **Acciones:**
  - Consultar desempeño por equipo.
  - Comparar colaboradores.
  - Consultar métricas agregadas.
  - Evaluar adherencia y productividad.

**Productividad**

- **Ruta:** `operations.advanced-analytics`
- **Descripción:** Análisis avanzado de productividad y utilización de los recursos humanos del centro de contacto.
- **Componentes:** `OperationsModule/livewire/advanced-productivity-dashboard.blade.php`
- **Acciones:**
  - Consultar productividad.
  - Analizar ocupación.
  - Comparar tiempos productivos y no productivos.
  - Identificar oportunidades de mejora.

## **7. Calidad**

Gestión y evaluación de la calidad de las interacciones del centro de contacto.

**Evaluaciones**

- **Ruta:** `quality.evaluations.index`
- **Descripción:** Consulta y administración de las evaluaciones de calidad realizadas sobre las interacciones de los colaboradores.
- **Componentes:**
  - `QualityModule/livewire/evaluation-index.blade.php`
  - `QualityModule/livewire/evaluation-detail.blade.php`
- **Acciones:**
  - Consultar evaluaciones.
  - Filtrar evaluaciones.
  - Consultar resultados y puntuaciones.
  - Consultar observaciones y banderas rojas.
  - Consultar detalle de evaluación.

**Nueva Evaluación**

- **Ruta:** `quality.evaluations.create`
- **Descripción:** Registro de una nueva evaluación de calidad utilizando los criterios establecidos para cada cola.
- **Componentes:**
  - `QualityModule/livewire/evaluation-form.blade.php`
  - `QualityModule/livewire/team-evaluation-selector.blade.php`
- **Acciones:**
  - Seleccionar colaborador.
  - Seleccionar interacción.
  - Aplicar criterios de evaluación.
  - Registrar puntuaciones.
  - Calcular resultado.
  - Guardar evaluación mediante `StoreEvaluationAction`.

## **8. Centro de Contacto**

Herramientas de consulta y administración de la actividad telefónica y de las interacciones del centro de contacto.

**Mi Panel**

- **Ruta:** `contact-center.agent-dashboard`
- **Descripción:** Panel individual del agente con información de sus llamadas, desempeño y actividad registrada.
- **Componentes:** `ConnectModule/livewire/agent-dashboard.blade.php`
- **Acciones:**
  - Consultar llamadas registradas.
  - Consultar estadísticas individuales.
  - Consultar desempeño.
  - Consultar actividad personal.

**Panel General**

- **Ruta:** `contact-center.general-dashboard`
- **Descripción:** Panel consolidado del centro de contacto con información general de la actividad y desempeño de la operación.
- **Componentes:** `ConnectModule/livewire/general-dashboard.blade.php`
- **Acciones:**
  - Consultar volumen de llamadas.
  - Consultar estadísticas generales.
  - Consultar desempeño de equipos.
  - Consultar indicadores operativos.

**Llamadas**

- **Ruta:** `contact-center.calls.index`
- **Descripción:** Administración y consulta del registro de llamadas, incluyendo información del contacto, agente, cola y resultado.
- **Componentes:**
  - `ConnectModule/livewire/list-call-records.blade.php`
  - `ConnectModule/livewire/create-call-record.blade.php`
  - `ConnectModule/livewire/edit-call-record.blade.php`
- **Acciones:**
  - Consultar llamadas.
  - Registrar llamadas.
  - Modificar registros.
  - Consultar detalle de llamadas.
  - Filtrar por agente, cola y período.

## **9. Comunicaciones**

Administración de los canales de comunicación interna y publicación de contenido institucional.

**Noticias**

- **Ruta:** `communications.news.index`
- **Descripción:** Gestión y publicación de noticias y comunicados institucionales.
- **Componentes:** `CommunicationsModule/livewire/news-form.blade.php` y `home.blade.php`
- **Acciones:**
  - Crear noticias.
  - Modificar publicaciones.
  - Publicar contenido.
  - Consultar noticias.

**Encuestas**

- **Ruta:** `communications.polls.index`
- **Descripción:** Administración de encuestas dirigidas a los colaboradores para recopilar opiniones y retroalimentación.
- **Componentes:** `CommunicationsModule/livewire/poll-form.blade.php`
- **Acciones:**
  - Crear encuestas.
  - Modificar encuestas.
  - Publicar encuestas.
  - Consultar resultados.

**Reconocimientos**

- **Ruta:** `communications.shoutouts.index`
- **Descripción:** Gestión de reconocimientos y felicitaciones entre colaboradores.
- **Componentes:** `CommunicationsModule/livewire/shoutout-form.blade.php`
- **Acciones:**
  - Crear reconocimientos.
  - Publicar reconocimientos.
  - Consultar reconocimientos.

**Categorías**

- **Ruta:** `communications.admin.categories.index`
- **Descripción:** Administración de las categorías utilizadas para organizar el contenido de comunicaciones.
- **Componentes:** `CommunicationsModule/admin/categories/{index,create,edit,show}.blade.php`
- **Acciones:**
  - Crear categorías.
  - Modificar categorías.
  - Consultar categorías.
  - Eliminar categorías.

**Etiquetas**

- **Ruta:** `communications.admin.tags.index`
- **Descripción:** Administración de etiquetas para clasificar y organizar las publicaciones.
- **Componentes:** `CommunicationsModule/admin/tags/{index,create,edit,show}.blade.php`
- **Acciones:**
  - Crear etiquetas.
  - Modificar etiquetas.
  - Consultar etiquetas.
  - Eliminar etiquetas.

**Moderación de Contenido**

- **Ruta:** `communications.moderation.index`
- **Descripción:** Supervisión y moderación de contenido publicado por los usuarios.
- **Componentes:** `CommunicationsModule/admin/moderation/index.blade.php`
- **Acciones:**
  - Consultar contenido pendiente.
  - Revisar publicaciones.
  - Aprobar o rechazar contenido.
  - Gestionar moderación.

## **10. Soporte**

Gestión de solicitudes de asistencia técnica y seguimiento de incidencias internas.

**Mis Tickets**

- **Ruta:** `helpdesk.my-tickets`
- **Descripción:** Consulta de los tickets de soporte registrados por el colaborador.
- **Componentes:** `HelpdeskModule/livewire/my-tickets.blade.php`
- **Acciones:**
  - Crear ticket mediante `SubmitTicketAction`.
  - Consultar tickets propios.
  - Consultar estados.
  - Consultar detalle y comentarios.

**Bandeja de Soporte**

- **Ruta:** `helpdesk.manage`
- **Descripción:** Bandeja de trabajo para el personal encargado de atender y resolver las solicitudes de soporte.
- **Componentes:**
  - `HelpdeskModule/livewire/manage-tickets.blade.php`
  - `HelpdeskModule/livewire/ticket-detail.blade.php`
- **Acciones:**
  - Consultar tickets.
  - Asignar responsables mediante `AssignTicketAction`.
  - Cambiar estados mediante `ChangeTicketStatusAction`.
  - Agregar comentarios mediante `AddCommentAction`.
  - Consultar historial de atención.

## **11. Base de Conocimiento**

Repositorio de conocimiento operativo para centralizar procedimientos, instrucciones y artículos de consulta.

**Buscar Artículos**

- **Ruta:** `knowledge.index`
- **Descripción:** Buscador y consulta de artículos de conocimiento disponibles para los colaboradores.
- **Componentes:**
  - `KnowledgeModule/livewire/operator-view.blade.php`
  - `KnowledgeModule/livewire/knowledge-article-detail.blade.php`
- **Acciones:**
  - Buscar artículos.
  - Filtrar por categorías y etiquetas.
  - Consultar contenido.
  - Consultar artículos relacionados.

**Nuevo Artículo**

- **Ruta:** `knowledge.create`
- **Descripción:** Creación de artículos para incorporar nuevos conocimientos, procedimientos e instrucciones al repositorio.
- **Componentes:** `KnowledgeModule/livewire/upsert-knowledge-article.blade.php`
- **Acciones:**
  - Crear artículo.
  - Asignar categoría.
  - Asignar etiquetas.
  - Asociar artículo a colas o unidades cuando corresponda.
  - Guardar contenido.

**Administrar Artículos**

- **Ruta:** `knowledge.admin`
- **Descripción:** Administración del ciclo de vida de los artículos existentes en la base de conocimiento.
- **Componentes:** `KnowledgeModule/livewire/manage-knowledge-articles.blade.php`
- **Acciones:**
  - Consultar artículos.
  - Crear y modificar artículos.
  - Publicar y administrar contenido.
  - Eliminar artículos.
  - Consultar versiones cuando corresponda.

## **12. Directorio de Unidades**

Directorio institucional para consultar y administrar información de las unidades organizativas y sus datos de contacto.

**Listar Unidades**

- **Ruta:** `directory.index`
- **Descripción:** Consulta del directorio de unidades institucionales y su información de contacto.
- **Componentes:**
  - `DirectoryModule/livewire/manage-directory-units.blade.php`
  - `DirectoryModule/components/contact-card.blade.php`
- **Acciones:**
  - Consultar unidades.
  - Buscar unidades.
  - Consultar información de contacto.
  - Modificar información existente.

**Nueva Unidad**

- **Ruta:** `directory.create`
- **Descripción:** Registro y actualización de unidades dentro del directorio institucional.
- **Componentes:** `DirectoryModule/livewire/upsert-directory-unit.blade.php`
- **Acciones:**
  - Registrar unidad.
  - Modificar datos de unidad.
  - Registrar información de contacto.
  - Guardar información institucional.

## **13. Reportes**

Centro de consulta y generación de reportes relacionados con la operación, personal, productividad y asistencia.

**Reportes**

- **Ruta:** `reports.index`
- **Descripción:** Catálogo de reportes disponibles para consultar y exportar información del sistema.
- **Componentes:**
  - `ReportingModule/livewire/report-generator.blade.php`
  - Vistas de reportes de `ReportingModule/Resources/Views/reports/`.
- **Acciones:**
  - Seleccionar categoría de reporte.
  - Seleccionar reporte específico.
  - Configurar filtros y períodos.
  - Obtener vista previa mediante `FetchReportDataAction`.
  - Generar PDF mediante `GeneratePdfReportAction`.
  - Generar XLS mediante `GenerateXlsReportAction`.
  - Ejecutar exportaciones específicas por categoría.

**Reporte Diario**

- **Ruta:** `operations.daily-report`
- **Descripción:** Consulta del resumen diario de actividad y desempeño de los colaboradores.
- **Componentes:**
  - `OperationsModule/livewire/daily-report.blade.php`
  - `WfmModule` genera información complementaria en `daily_operator_reports`.
- **Acciones:**
  - Consultar reportes diarios.
  - Consultar métricas por colaborador.
  - Consultar llamadas y tiempos.
  - Consultar adherencia y productividad.
  - Calcular reportes mediante `CalculateDailyOperatorReportAction`.

**Marco de Reportes**

- **Ruta:** `operations.reports`
- **Descripción:** Catálogo y estructura de reportes operativos, con acceso a las distintas consultas especializadas.
- **Componentes:** `OperationsModule/livewire/reporting-framework-index.blade.php`
- **Acciones:**
  - Consultar reportes disponibles.
  - Seleccionar reportes.
  - Acceder a reportes especializados.
  - Consultar información por período.

**Reportes de Personal**

- **Ruta:** `personnel.staffing-summary`
- **Descripción:** Consulta consolidada de la plantilla de personal, su distribución organizativa y composición por equipos y cargos.
- **Componentes:** `PersonnelModule/livewire/staffing-summary.blade.php`
- **Acciones:**
  - Consultar plantilla.
  - Consultar distribución por equipo.
  - Consultar distribución por cargo.
  - Consultar estatus de contratación.
  - Obtener información mediante `GetStaffingSummaryAction`.

## **14. Documentación**

Repositorio de documentación institucional y artículos informativos.

**Artículos**

- **Ruta:** `documentation.index`
- **Descripción:** Consulta de artículos y documentos publicados en la wiki institucional.
- **Componentes:**
  - `DocumentationModule/livewire/public/wiki-article-index.blade.php`
  - `DocumentationModule/livewire/public/wiki-article-detail.blade.php`
- **Acciones:**
  - Consultar artículos.
  - Buscar documentación.
  - Consultar detalle de artículos.
  - Registrar visualizaciones.

**Administrar Artículos**

- **Ruta:** `documentation.admin.articles`
- **Descripción:** Administración de artículos de la wiki, incluyendo su creación, modificación y publicación.
- **Componentes:** `DocumentationModule/livewire/admin/manage-wiki-articles.blade.php`
- **Acciones:**
  - Crear artículos.
  - Modificar artículos.
  - Publicar contenido.
  - Administrar categorías.
  - Eliminar artículos.

## **15. Archivos**

Administración y consulta de archivos almacenados en el sistema.

**Explorador de Archivos**

- **Ruta:** `filesystem.index`
- **Descripción:** Interfaz para navegar por archivos y carpetas, gestionar recursos y compartir contenido.
- **Componentes:**
  - `FilesystemModule/livewire/file-browser.blade.php`
  - `FilesystemModule/partials/tree-node.blade.php`
- **Acciones:**
  - Consultar archivos y carpetas.
  - Crear carpetas.
  - Subir archivos mediante `UploadFileAction`.
  - Compartir recursos mediante `ShareItemAction`.
  - Eliminar archivos y carpetas mediante `DeleteFileSystemItemAction`.
  - Consultar permisos de acceso.

**Centro de Descargas**

- **Ruta:** `filesystem.download-center`
- **Descripción:** Centralización de archivos disponibles para descarga por parte de los usuarios.
- **Componentes:** `FilesystemModule/livewire/download-center.blade.php`
- **Acciones:**
  - Consultar archivos disponibles.
  - Filtrar archivos.
  - Descargar recursos autorizados.

## **16. Administración**

Conjunto de herramientas para administrar los usuarios, personal, estructura organizacional, catálogos y parámetros generales del sistema.

### **Personas y Organización**

**Listar Empleados**

- **Ruta:** `employees.index`
- **Descripción:** Consulta y administración del padrón de colaboradores registrados en OPSIS.
- **Componentes:**
  - `PersonnelModule/livewire/list-employees.blade.php`
  - `PersonnelModule/index.blade.php`
- **Acciones:**
  - Consultar empleados.
  - Buscar y filtrar colaboradores.
  - Crear empleados mediante `CreateEmployeeAction`.
  - Modificar empleados mediante `UpdateEmployeeAction`.
  - Eliminar empleados mediante `DeleteEmployeeAction`.
  - Consultar información individual.

**Crear Empleado**

- **Ruta:** `employees.create`
- **Descripción:** Registro de nuevos colaboradores en el sistema.
- **Componentes:** `PersonnelModule/livewire/create-employee.blade.php`
- **Acciones:**
  - Registrar empleado mediante `CreateEmployeeAction`.
  - Asociar información organizativa.
  - Registrar datos laborales.

**Importar Empleados**

- **Ruta:** `employees.import`
- **Descripción:** Incorporación masiva de colaboradores mediante archivos de importación.
- **Componentes:**
  - `PersonnelModule/livewire/import-employees.blade.php`
  - `PersonnelModule/import.blade.php`
- **Acciones:**
  - Cargar archivo.
  - Validar registros.
  - Procesar importación mediante `ImportEmployeesAction`.
  - Consultar estado del lote.
  - Consultar errores de importación.

**Asignaciones de Equipos**

- **Ruta:** `employees.teams.manage`
- **Descripción:** Administración de la pertenencia de los colaboradores a equipos de trabajo y sus relaciones jerárquicas.
- **Componentes:**
  - `PersonnelModule/livewire/manage-team-members.blade.php`
  - `PersonnelModule/manage-team-assignments.blade.php`
  - `PersonnelModule/livewire/team-member-transfer.blade.php`
- **Acciones:**
  - Asignar empleado mediante `AssignEmployeeToTeamAction`.
  - Asignar empleados en lote mediante `AssignEmployeesToTeamAction`.
  - Retirar empleado mediante `RemoveEmployeeFromTeamAction`.
  - Transferir colaboradores.
  - Consultar integrantes de equipos.

**Direcciones**

- **Ruta:** `organization.directorates.index`
- **Descripción:** Administración de las direcciones que conforman la estructura organizacional.
- **Componentes:**
  - `OrganizationModule/livewire/list-directorates.blade.php`
  - `OrganizationModule/livewire/create-directorate.blade.php`
  - `OrganizationModule/livewire/edit-directorate.blade.php`
  - `OrganizationModule/livewire/show-directorate.blade.php`
- **Acciones:**
  - Consultar direcciones.
  - Crear mediante `CreateDirectorateAction`.
  - Modificar mediante `UpdateDirectorateAction`.
  - Activar o desactivar mediante `ToggleDirectorateStatusAction`.

**Departamentos**

- **Ruta:** `organization.departments.index`
- **Descripción:** Administración de los departamentos y su asociación con las direcciones institucionales.
- **Componentes:**
  - `OrganizationModule/livewire/list-departments.blade.php`
  - `OrganizationModule/livewire/create-department.blade.php`
  - `OrganizationModule/livewire/edit-department.blade.php`
  - `OrganizationModule/livewire/show-department.blade.php`
- **Acciones:**
  - Consultar departamentos.
  - Crear mediante `CreateDepartmentAction`.
  - Modificar mediante `UpdateDepartmentAction`.
  - Activar o desactivar mediante `ToggleDepartmentStatusAction`.

**Cargos**

- **Ruta:** `organization.positions.index`
- **Descripción:** Administración del catálogo de cargos y sus relaciones con los departamentos.
- **Componentes:**
  - `OrganizationModule/livewire/list-positions.blade.php`
  - `OrganizationModule/livewire/create-position.blade.php`
  - `OrganizationModule/livewire/edit-position.blade.php`
  - `OrganizationModule/livewire/show-position.blade.php`
- **Acciones:**
  - Consultar cargos.
  - Crear mediante `CreatePositionAction`.
  - Modificar mediante `UpdatePositionAction`.
  - Activar o desactivar mediante `TogglePositionStatusAction`.

**Equipos**

- **Ruta:** `organization.teams.index`
- **Descripción:** Administración de los equipos operativos y sus datos generales.
- **Componentes:**
  - `PersonnelModule/livewire/list-teams.blade.php`
  - `PersonnelModule/livewire/create-team.blade.php`
  - `PersonnelModule/livewire/edit-team.blade.php`
  - `PersonnelModule/livewire/show-team.blade.php`
- **Acciones:**
  - Consultar equipos.
  - Crear equipos.
  - Modificar equipos.
  - Consultar integrantes.
  - Administrar asignaciones.

**Ubicaciones**

- **Ruta:** `location.index`
- **Descripción:** Consulta del catálogo geográfico de Panamá, organizado jerárquicamente por provincias, distritos y corregimientos.
- **Componentes:** `GeoModule/location_index.blade.php`
- **Acciones:**
  - Consultar provincias.
  - Consultar distritos.
  - Consultar corregimientos.
  - Resolver ubicaciones geográficas.

**Usuarios**

- **Ruta:** `users.index`
- **Descripción:** Administración de las cuentas de acceso de los usuarios de OPSIS.
- **Componentes:**
  - `CoreModule/livewire/users/list-users.blade.php`
  - `CoreModule/livewire/users/create-user.blade.php`
  - `CoreModule/livewire/users/edit-user.blade.php`
- **Acciones:**
  - Consultar usuarios.
  - Crear mediante `CreateUserAction`.
  - Modificar mediante `UpdateUserAction`.
  - Activar o desactivar mediante `ToggleUserStatusAction`.
  - Eliminar mediante `DeleteUserAction`.
  - Administrar roles asignados.

**Roles y Permisos**

- **Ruta:** `roles.index`
- **Descripción:** Administración del modelo de control de acceso basado en roles y permisos.
- **Componentes:**
  - `CoreModule/livewire/roles/list-roles.blade.php`
- **Acciones:**
  - Consultar roles.
  - Crear roles mediante `CreateRoleAction`.
  - Consultar permisos disponibles.
  - Sincronizar permisos mediante `SyncRolePermissionsAction`.
  - Administrar asignaciones de permisos.

### **Catálogos y Sistema**

**Criterios de Evaluación**

- **Ruta:** `quality.criteria.index`
- **Descripción:** Administración de los criterios utilizados para evaluar la calidad de las interacciones.
- **Componentes:**
  - `QualityModule/livewire/criteria-list.blade.php`
  - `QualityModule/livewire/criteria-form.blade.php`
- **Acciones:**
  - Consultar criterios.
  - Crear criterios.
  - Modificar criterios.
  - Administrar versiones de criterios.

**Criterios por Cola**

- **Ruta:** `quality.queues.criteria`
- **Descripción:** Configuración de los criterios de evaluación aplicables a cada cola de atención.
- **Componentes:** `QualityModule/livewire/manage-queue-criteria.blade.php`
- **Acciones:**
  - Consultar criterios por cola.
  - Asociar criterios.
  - Modificar ponderaciones.
  - Administrar asignaciones.

**Colas de Evaluación**

- **Ruta:** `quality.queues.index`
- **Descripción:** Administración de las colas utilizadas para organizar y clasificar las evaluaciones de calidad.
- **Componentes:** `QualityModule/livewire/queue-list.blade.php`
- **Acciones:**
  - Consultar colas.
  - Crear y modificar colas.
  - Administrar criterios asociados.

**Colas del Contact Center**

- **Ruta:** `contact-center.admin.queues.index`
- **Descripción:** Administración del catálogo de colas de atención utilizadas por la operación y las integraciones con Cisco.
- **Componentes:** `ConnectModule/livewire/list-call-queues.blade.php`
- **Acciones:**
  - Consultar colas.
  - Crear mediante `CreateCallQueueAction`.
  - Modificar mediante `UpdateCallQueueAction`.
  - Sincronizar información de colas con Cisco.

**Canales**

- **Ruta:** `contact-center.admin.channels.index`
- **Descripción:** Administración de los canales de atención y sus configuraciones.
- **Componentes:** `ConnectModule/livewire/list-channels.blade.php`
- **Acciones:**
  - Consultar canales.
  - Crear canales.
  - Modificar canales.
  - Administrar su disponibilidad.

**Subtipos de Caso**

- **Ruta:** `contact-center.admin.subtypes.index`
- **Descripción:** Administración de la clasificación secundaria de los casos registrados en el centro de contacto.
- **Componentes:** `ConnectModule/livewire/list-case-subtypes.blade.php`
- **Acciones:**
  - Consultar subtipos.
  - Crear subtipos.
  - Modificar subtipos.
  - Administrar clasificación.

**Cuotas de Almacenamiento**

- **Ruta:** `filesystem.quotas`
- **Descripción:** Administración de los límites de almacenamiento asignados a usuarios y roles.
- **Componentes:** `FilesystemModule/livewire/quota-manager.blade.php`
- **Acciones:**
  - Consultar cuotas.
  - Consultar consumo.
  - Modificar límites.
  - Consultar cuota efectiva mediante `GetUserQuotaAction`.

**Mantenimiento del Sistema**

- **Ruta:** `admin.system.maintenance`
- **Descripción:** Herramientas administrativas para gestionar el estado de mantenimiento y las condiciones generales de funcionamiento del sistema.
- **Componentes:**
  - `CoreModule/livewire/system-maintenance.blade.php`
  - `CoreModule/maintenance.blade.php`
- **Acciones:**
  - Consultar estado del sistema.
  - Activar o desactivar mantenimiento.
  - Administrar parámetros de mantenimiento.

**Auditoría**

- **Ruta:** `audit.index`
- **Descripción:** Consulta de los eventos y registros de auditoría generados por las operaciones realizadas dentro del sistema.
- **Componentes:** `AuditModule/livewire/list-audit-logs.blade.php`
- **Acciones:**
  - Consultar registros de auditoría.
  - Filtrar por usuario.
  - Filtrar por módulo y período.
  - Consultar detalle de eventos.

**Notificaciones del Sistema**

- **Ruta:** `admin.notifications`
- **Descripción:** Administración de las reglas, canales y destinatarios de las notificaciones automáticas del sistema.
- **Componentes:**
  - `CoreModule/livewire/admin/notification-admin.blade.php`
  - `CoreModule/livewire/shared/notification-history.blade.php`
  - `CoreModule/livewire/shared/notification-bell.blade.php`
- **Acciones:**
  - Consultar configuraciones.
  - Administrar canales de notificación.
  - Administrar destinatarios.
  - Consultar historial de notificaciones.
  - Administrar preferencias de notificación.

## **Observaciones importantes del inventario**

Al cruzar tu menú con las vistas y los casos de uso encontré algunos puntos que conviene tener presentes antes de dar por definitivo el diseño.

| Elemento                             | Observación                                                                                                                                                           |
| ------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard                            | No se identifica una vista específica para la ruta raíz en el inventario.                                                                                             |
| Turnos Base                          | El inventario contiene `manage-schedules.blade.php`, pero conviene confirmar que realmente corresponde al catálogo de turnos base.                                    |
| Planificación Semanal                | Hay varias vistas relacionadas: semanal, por equipo, por empleado e importación. Conviene documentar cuál es la vista principal y cuáles son sus subcomponentes.      |
| Disponibilidad                       | Existe `intraday-availability.blade.php` en OperationsModule.                                                                                                         |
| Estado de Colas                      | La vista encontrada es `queue-performance-report.blade.php`; conviene verificar que corresponde a la pantalla de consulta operativa y no exclusivamente a un reporte. |
| Desempeño por Equipo                 | Hay dos componentes con el mismo nombre en OperationsModule y ConnectModule. Conviene definir un único propietario funcional.                                         |
| Reportes                             | ReportingModule es fundamentalmente de lectura y generación de documentos.                                                                                            |
| Documentación y Base de Conocimiento | Son dos módulos diferentes. Recomiendo conservarlos separados mientras sus responsabilidades sigan siendo distintas.                                                  |
| Directorio de Unidades               | Su gestión está implementada en DirectoryModule.                                                                                                                      |
| Administración                       | Reúne funcionalidades de varios módulos, lo cual es correcto desde la perspectiva de navegación.                                                                      |

## **Recomendaciones para cerrar el diseño**

Hay tres aspectos que reforzaría:

**1. Separar pantallas de operaciones.**

Una pantalla puede ejecutar varios casos de uso, y un caso de uso puede ser consumido por diferentes pantallas. No debemos establecer una relación rígida de una vista = una Action.

**2. Identificar las acciones CRUD y las acciones de negocio.**

Por ejemplo, en Planificación Semanal no basta con listar, crear y editar. Hay operaciones de negocio como publicar una planificación, validar conflictos, importar horarios y distribuir colaboradores.

**3. Consolidar componentes compartidos.**

Especialmente los dashboards, indicadores, filtros, tablas, selectores de empleados y componentes de visualización. Evitar duplicar funcionalidades entre OperationsModule, ConnectModule y WfmModule.

**Mi recomendación:** conservar este árbol como el catálogo funcional de navegación de OPSIS y utilizarlo como referencia para documentar las vistas de cada módulo.

La documentación de vistas debería tener una relación explícita con:

`Módulo → Vista → Ruta → Componentes → Casos de uso (Actions/Queries) → Permisos`

Así podrás verificar que cada opción del menú tiene una pantalla real, que cada pantalla tiene un propósito claro y que cada operación está respaldada por un caso de uso identificable.

*Fuentes de referencia: inventario de vistas `VIEWS_INVENTORY.md` y trazabilidad `modulos-casos-de-uso.md`.*&#x20;

VIEWS_INVENTORY.md

modulos-casos-de-uso.md
