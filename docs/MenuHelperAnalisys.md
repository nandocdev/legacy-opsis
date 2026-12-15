 He revisado app/Shared/Helpers/MenuHelper.php, las rutas registradas y los componentes Livewire/Controladores detrás de cada entrada. El menú
  actual tiene 17 secciones principales y varios casos donde distintas entradas apuntan al mismo componente, duplican métricas o fragmentan un
  mismo flujo.
  ──────
  1. Duplicados en esencia (candidatos directos a suprimir)

   Entradas actuales │ Componentes reales                                     │ Por qué son duplicados / Qué suprimir
  ───────────────────┼────────────────────────────────────────────────────────┼─────────────────────────────────────────────────────────────────
   Comunicaciones →  │ Las 3 apuntan a                                        │ Es exactamente el mismo componente leyendo el segmento de URL
   Noticias,         │ app/Modules/CommunicationsModule/Livewire/ManageConten │ (news, polls, shoutouts) para listar, buscar y eliminar.
   Encuestas,        │ t.php                                                  │ Suprimir 2 y dejar 1 sola entrada (Gestionar Contenido) con
   Reconocimientos   │                                                        │ tabs internos, o mantenerlas solo si se quiere acceso directo.
   Operación →       │ app/Modules/OperationsModule/Livewire/RealtimeMonitori │ Ambos consumen TelemetryRealtimeRepositoryInterface y
   Tiempo Real vs    │ ng.php vs                                              │ ExpectedAgentStateInterface para mostrar el estado en vivo vs.
   Disponibilidad    │ app/Modules/OperationsModule/Livewire/IntradayAvailabi │ horario planificado, adherencia y desglose por equipo/estado.
                     │ lity.php                                               │ Disponibilidad es un subconjunto de Tiempo Real. Suprimir
                     │                                                        │ Disponibilidad.
   Analítica →       │ app/Modules/OperationsModule/Livewire/PerformanceScore │ Scorecard ya permite filtrar por date, periodType, teamId y
   Desempeño →       │ card.php,                                              │ employeeId. Productividad (AgentDailyMetric por fecha y equipo)
   Scorecard,        │ app/Modules/OperationsModule/Livewire/AgentPerformance │ y Dashboard de Agente (5 días por empleado) repiten la misma
   Dashboard de      │ Dashboard.php,                                         │ dimensión individual/equipo. Suprimir Productividad y Dashboard
   Agente, Resumen   │ app/Modules/OperationsModule/Livewire/TeamPerformanceS │ de Agente (dejando Scorecard + Resumen por Equipo, o enlazando
   por Equipo,       │ ummary.php,                                            │ al detalle de agente desde ahí).
   Productividad     │ app/Modules/OperationsModule/Livewire/AdvancedProducti │
                     │ vityDashboard.php                                      │
   Mi Equipo →       │ app/Modules/WfmModule/Livewire/TeamDashboard.php vs    │ Ambos muestran el roster del equipo, estados en vivo,
   Dashboard del     │ app/Modules/WfmModule/Livewire/MyTeam.php              │ cobertura, solicitudes y excepciones. La diferencia es que
   Equipo vs         │                                                        │ TeamDashboard es solo lectura (KPIs/gráfico AHT) y MyTeam tiene
   Integrantes y     │                                                        │ las acciones reales (registrar/eliminar incidencias y
   Asistencia        │                                                        │ exportar). Suprimir Dashboard del Equipo (moviendo los KPIs
                     │                                                        │ superiores a MyTeam) o fusionarlos.
   Base de           │ app/Modules/KnowledgeModule/Livewire/OperatorView.php  │ Ambos replican el mismo patrón de 2 entradas (Buscar/Wiki +
   Conocimiento vs   │ vs                                                     │ Administrar Artículos). KnowledgeModule filtra por colas
   Documentación     │ app/Modules/DocumentationModule/Livewire/Public/WikiAr │ (knowledge_queues) para operadores en llamada;
                     │ ticleIndex.php                                         │ DocumentationModule es una wiki general. Si no se justifica
                     │                                                        │ mantener dos wikis paralelas, suprimir una de las dos secciones
                     │                                                        │ del menú principal.
  ──────
  2. Redundancias de flujo / candidatos a consolidar

  • Mi Trabajo (Mi Dashboard / Mi Horario / Mi Jornada):
      • app/Modules/WfmModule/Livewire/MyDashboard.php (resumen 30 días) se solapa con el Dashboard principal
      (app/Modules/OperationsModule/Livewire/Dashboard.php), que ya adapta el scope al empleado actual.
      • app/Modules/WfmModule/Livewire/MySchedule.php ya incluye la semana, excepciones y actividades intradía, mientras
      app/Modules/WfmModule/Livewire/MyDay.php muestra solo el día puntual. Se pueden consolidar en 2 entradas (Mi Horario con vista
      diaria/semanal + Mis Solicitudes si se desea, o mantener Mi Jornada y quitar Mi Dashboard).
  • Reportes → Reportes de Personal (app/Modules/PersonnelModule/Livewire/StaffingSummary.php):
      • Es un conteo estático de empleados activos por equipo/cargo/estado ("Inventario de Staffing"), no un reporte exportable como
      app/Modules/ReportingModule/Livewire/ReportGenerator.php (que ya cubre 13 tipos de reportes de personal/asistencia/desempeño). Conviene
      suprimirlo de Reportes (o moverlo como resumen dentro de Empleados).
  • Planificación (11 entradas):
      • Mezcla la operación WFM (Planificación Semanal, Turnos Base, Actividades Intradía, Actividades Programadas, Catálogos WFM, Configuración
      Operativa) con 5 pantallas de OperationsModule (Forecast, Dotación, Capacidad, Merma, Escenarios). No son duplicados técnicos, pero
      conviene agrupar esas 5 bajo un submenú Dimensionamiento o unificarlas por tabs para reducir ruido visual.

  ──────
  3. Falsos duplicados (no suprimir, solo renombrar)

  • Ubicaciones (Inventario) vs Ubicaciones (Administración):
      • app/Modules/InventoryModule/Livewire/ListLocations.php gestiona AssetLocation (ubicaciones físicas de bienes).
      • app/Modules/GeoModule/Http/Controllers/LocationController.php muestra la división geográfica (Province, District, Township).
      • Acción: Renombrar a Ubicaciones de Bienes y División Geográfica.
  • Comunicaciones (en Mi Trabajo → home) vs Comunicaciones (raíz → admin/communications/*):
      • La primera es la vista de lectura del colaborador (/), la segunda es la gestión administrativa.
      • Acción: Renombrar la de Mi Trabajo a Cartelera o Muro y la raíz a Gestión de Comunicaciones.

  ──────
  Resumen propuesto para depurar MenuHelper

  Si aplicamos los recortes más claros (suprimir sin perder funcionalidad real):

  1. Operación → Disponibilidad (operations.availability)
  2. Analítica → Desempeño → Productividad (operations.advanced-analytics)
  3. Analítica → Desempeño → Dashboard de Agente (operations.agent-performance)
  4. Mi Trabajo → Mi Dashboard (schedules.my-dashboard)
  5. Mi Equipo → Dashboard del Equipo (schedules.team-dashboard) (integrando sus KPIs en Integrantes y Asistencia)
  6. Reportes → Reportes de Personal (personnel.staffing-summary)
  7. Opcional según negocio: unificar las 3 de Comunicaciones (ManageContent) en 1, y decidir entre Base de Conocimiento vs Documentación.

  ¿Cuáles de estos puntos quieres que suprimamos/renombremos en app/Shared/Helpers/MenuHelper.php?
