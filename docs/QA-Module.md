Rediseño del módulo QA — OPSIS
Propongo rediseñar el módulo de Quality Assurance (QA) de OPSIS para que deje de ser simplemente un módulo de evaluaciones y criterios, y se convierta en un sistema de gestión integral de calidad del Contact Center.

Objetivo: pasar de evaluar llamadas a gestionar el ciclo completo de calidad.

El módulo debería conectar evaluaciones, formularios, interacciones, calibración, feedback, planes de mejora y analítica, sin convertirse en una herramienta excesivamente compleja.

La propuesta toma como punto de partida el módulo QualityModule existente, sus vistas y los 14 casos de uso identificados en la documentación de OPSIS, evitando asumir que funcionalidades no documentadas ya están implementadas. 
modulos-casos-de-uso.md
 VIEWS_INVENTORY.md


1. El cambio conceptual
QA tradicional
- Lista de evaluaciones
- Criterios
- Formularios
- Calibraciones
- Feedback


QA estratégico
- Control de calidad continuo
- Detección de riesgos
- Identificación de patrones
- Coaching y mejora
- Trazabilidad
- Impacto operativo


La evaluación individual pasa a ser una pieza de un flujo mucho más amplio de mejora operacional.

El QA debe responder cinco preguntas fundamentales:
Pregunta	Capacidad del módulo
¿Cómo estamos?	Dashboard de calidad y tendencias
¿Qué debemos evaluar?	Plan de muestreo y selección de interacciones
¿Cómo evaluamos?	Formularios, criterios y scoring
¿Qué hacemos con los resultados?	Feedback, coaching y planes de mejora
¿Cómo garantizamos consistencia?	Calibración, auditoría y seguimiento

2. Arquitectura funcional propuesta
Árbol de navegación
Mi propuesta es organizar QA en seis áreas, con un menú que refleje el flujo de trabajo y no la estructura técnica de las tablas.
1. Centro de Calidad

Visión global, alertas, indicadores y prioridades.
2. Evaluaciones

Evaluaciones pendientes, en curso, completadas, asignaciones y resultados.
3. Formularios & Criterios

Formularios de QA, versiones, criterios, ponderaciones y reglas críticas.
4. Coaching & Feedback

Retroalimentación, compromisos, sesiones y seguimiento de mejora.
5. Calibración

Sesiones grupales, discrepancias, acuerdos y consistencia entre evaluadores.
6. Analítica & Reportes

Tendencias, distribución, ranking, criterios problemáticos y calidad por equipo.

Menú sugerido
Quality Assurance
│
├── Centro de Calidad
│
├── Evaluaciones
│   ├── Bandeja de evaluaciones
│   ├── Mis evaluaciones
│   ├── Resultados
│   └── Plan de muestreo
│
├── Formularios & Criterios
│   ├── Formularios de evaluación
│   ├── Criterios
│   ├── Criterios críticos (Red Flags)
│   └── Configuración por cola
│
├── Coaching & Feedback
│   ├── Feedback pendiente
│   ├── Sesiones de coaching
│   └── Planes de mejora
│
├── Calibración
│   ├── Sesiones
│   ├── Comparación de evaluaciones
│   └── Acuerdos de calibración
│
└── Analítica & Reportes
    ├── Calidad general
    ├── Por agente
    ├── Por equipo
    ├── Por cola
    ├── Tendencias
    └── Exportaciones


No recomiendo añadir todas estas rutas de inmediato. Este es el mapa funcional objetivo, no una lista de tareas de implementación inmediata.

3. Diseño de cada vista
3.1 Centro de Calidad
La vista de entrada del módulo.






















12











Esta vista debe ofrecer al coordinador o responsable de QA una lectura rápida del estado de calidad.
Nombre
quality.dashboard
Propósito
Identificar el estado general de calidad, los principales riesgos y dónde debe concentrarse la atención del equipo.
Contenido
Calidad promedio92.4%
Promedio del período

Evaluaciones186
Completadas

Red Flags8
Casos detectados

Feedback pendiente24
Requieren seguimiento


Los números son ilustrativos, no datos reales de OPSIS.
Componentes
- KPI de calidad promedio.
- Total de evaluaciones realizadas.
- Cumplimiento de la meta de muestreo.
- Evaluaciones con Red Flags.
- Feedback pendiente.
- Distribución de calidad por equipo.
- Tendencia de calidad mensual/semanal.
- Top criterios con mayor incumplimiento.
- Ranking de agentes (con contexto, no solo posición).
- Alertas y tareas prioritarias.
Filtros globales
- Período.
- Equipo.
- Cola.
- Agente.
- Evaluador.
- Canal.
Acciones
- Abrir evaluaciones pendientes.
- Abrir agentes con bajo desempeño.
- Consultar casos críticos.
- Crear una evaluación.
- Navegar a reportes.

3.2 Bandeja de evaluaciones
Nombre
quality.evaluations.index
Propósito
Centralizar el ciclo de evaluación y permitir que los evaluadores gestionen sus tareas.






















10











Contenido
Una tabla operativa:
Interacción	Agente	Cola	Evaluador	Fecha	Estado	Score
ID 10241	Agente A	Información	QA 1	25 Nov	Completada	95%
ID 10242	Agente B	Reclamos	QA 2	25 Nov	En curso	—
ID 10243	Agente C	Información	QA 1	25 Nov	Pendiente	—

Datos de ejemplo para ilustrar la interfaz.
Filtros
- Estado.
- Fecha.
- Agente.
- Equipo.
- Cola.
- Evaluador.
- Canal.
- Resultado.
- Red Flag.
Acciones
- Evaluar interacción.
- Continuar evaluación.
- Ver evaluación.
- Reasignar evaluador.
- Cancelar asignación (según permisos).
- Abrir feedback asociado.
Estados propuestos
Pendiente
En curso
Completada

Feedback pendiente
En calibración
Anulada


No todos los estados deben ser mutuamente excluyentes. Por ejemplo, una evaluación completada puede tener feedback pendiente. Por eso, en el diseño definitivo, separar el estado de la evaluación del estado del feedback sería preferible.

3.3 Evaluación de interacción
Nombre
quality.evaluations.show

Esta sería la vista más importante del módulo.

No la diseñaría como un formulario tradicional con 30 campos en una página interminable. La diseñaría como una estación de trabajo para el evaluador.






















11











Distribución propuesta
Cabecera de evaluación
Agente · Cola · Fecha · Canal · ID de interacción · Estado

Panel izquierdo
Contexto de la interacción
- Datos de llamada
- Agente
- Cola
- Fecha
- Duración
- Grabación / recurso
- Notas del evaluador


Panel derecho
Formulario QA
- Secciones
- Criterios
- Puntajes
- Evidencias
- Red Flags
- Comentarios



Barra inferior persistente
Score: 94%

Progreso: 12/15 criterios

Guardar borrador · Completar evaluación · Enviar feedback

Estructura del formulario
Los criterios agrupados por categorías:
Categoría	Ejemplo de criterios
Apertura	Saludo, identificación, tono
Comunicación	Escucha activa, claridad, empatía
Gestión	Dominio del procedimiento, resolución
Cumplimiento	Validación, protocolo, seguridad
Cierre	Resumen, despedida, próximos pasos

Cada criterio
- Nombre.
- Descripción / instrucción para evaluar.
- Peso.
- Resultado.
- Comentario opcional u obligatorio según regla.
- Evidencia.
- Indicador crítico.
Modelo de respuesta por criterio
No recomiendo que todos los criterios sean simplemente Sí / No.
Ejemplo: Empatía y escucha activa
El agente demuestra interés genuino en el problema del usuario.

 Cumple
 — 100% del puntaje

 Parcial
 — 50% del puntaje

 No cumple
 — 0% del puntaje

 No aplica
 — Excluido del denominador


Este es un ejemplo ilustrativo. El formulario definitivo debe permitir configurar las escalas por formulario y versión, sin hardcodearlas.
Cálculo de puntaje
Para una evaluación ponderada:
\[
\text{Score} =
\frac{\sum \text{Puntos obtenidos}}
{\sum \text{Puntos aplicables}}
\times 100
\]

Los criterios N/A deben excluirse de forma coherente de los puntos obtenidos y posibles.
Red Flags
Los criterios críticos deben funcionar de manera independiente del score.

Ejemplo:
- Violación de seguridad.
- Información incorrecta que compromete al usuario.
- Incumplimiento de protocolo obligatorio.
- Tratamiento inadecuado.
- Omisión de una validación crítica.
Red Flag activado

La evaluación registra un incumplimiento crítico, aunque el score ponderado sea alto.

La regla de impacto debe ser configurable. No necesariamente todos los Red Flags deben llevar el score a 0%; algunos pueden generar una clasificación crítica, una alerta o una revisión obligatoria.
Acciones
- Guardar borrador.
- Finalizar evaluación.
- Reabrir (solo con permiso y trazabilidad).
- Solicitar revisión.
- Iniciar feedback.
- Crear seguimiento.

3.4 Resultados de evaluación
Nombre
quality.evaluations.result
Propósito
Mostrar el resultado de una evaluación de forma comprensible para evaluadores, supervisores y agentes, según los permisos.






















9











Componentes
- Score global.
- Clasificación.
- Estado de Red Flags.
- Score por categoría.
- Criterios incumplidos.
- Fortalezas.
- Oportunidades de mejora.
- Comentarios del evaluador.
- Historial.
- Feedback asociado.
- Evidencia de interacción (cuando disponible).
Acciones
- Iniciar feedback.
- Generar plan de mejora.
- Solicitar revisión.
- Descargar informe.
- Consultar historial del agente.

3.5 Formularios de evaluación
Nombre
quality.forms.index






















9











Propósito
Administrar los instrumentos con los que se evalúa la calidad.

En lugar de manejar únicamente criterios sueltos, recomiendo introducir el concepto de Formulario de evaluación.

Un formulario define:
- Nombre.
- Descripción.
- Canal.
- Colas a las que aplica.
- Categorías.
- Criterios.
- Ponderaciones.
- Escalas de evaluación.
- Reglas de N/A.
- Red Flags.
- Puntaje mínimo de calidad.
- Versionado.
- Estado.
Vistas
Vista	Nombre	Propósito
Listado	quality.forms.index	Administrar formularios
Crear	quality.forms.create	Crear instrumento
Editar borrador	quality.forms.edit	Modificar una versión no publicada
Detalle	quality.forms.show	Consultar configuración
Editor	quality.forms.builder	Construir estructura y criterios

Ciclo de vida
Borrador
En revisión
Publicado

Obsoleto
Archivado


Un formulario publicado no debería alterarse retroactivamente. Las evaluaciones deben conservar la versión de formulario y criterio que utilizaron.

3.6 Criterios
Nombre
quality.criteria.index
Propósito
Administrar el catálogo de criterios reutilizables de calidad.
Contenido
- Código.
- Nombre.
- Categoría.
- Descripción.
- Tipo de criterio.
- Escala.
- Peso predeterminado.
- Indicador crítico.
- Estado.
- Versión.
Vistas
Vista	Nombre
Listado	quality.criteria.index
Crear	quality.criteria.create
Editar	quality.criteria.edit
Detalle	quality.criteria.show

Tipos sugeridos
- Cumplimiento.
- Comportamiento.
- Procedimiento.
- Resolución.
- Seguridad.
- Experiencia del usuario.
Las categorías deben ser configurables, no una taxonomía rígida del código.

3.7 Configuración por cola
Nombre
quality.queue-configuration.index
Propósito
Determinar qué instrumentos, criterios y reglas aplican a cada cola o servicio.






















10











Contenido
Cola	Formulario	Muestreo	Red Flags	Estado
Información	Formulario general	5 por agente	3	Activa
Reclamos	Reclamos V2	8 por agente	5	Activa
WEB	Atención digital	4 por agente	2	Activa

Valores de ejemplo. No representan la configuración actual de OPSIS.
Acciones
- Asignar formulario.
- Configurar meta de evaluaciones.
- Definir criterios críticos.
- Activar / desactivar configuración.
- Definir vigencia.
Nota arquitectónica importante
En la auditoría de OPSIS se detectó un catálogo duplicado entre ConnectModule (call_queues) y QualityModule (quality_queues). No recomiendo perpetuar esta duplicación en el rediseño.

La cola debe tener un único propietario funcional. QA consume el identificador y los datos necesarios, pero no debe recrear el catálogo de colas.
modulos-casos-de-uso.md

3.8 Coaching & Feedback
Nombre
quality.coaching.index






















9











Propósito
Convertir el resultado de la evaluación en una acción de mejora observable.

El feedback no debería ser un comentario aislado en una evaluación. Debe ser un proceso rastreable.
Flujo
#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).blue :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#deefff;stroke:#9cc4fc}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).blue [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).blue [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).blue :where(text,.label,.nodeLabel) {fill:#2c67c5;color:#2c67c5}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).orange :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#fee7db;stroke:#f6b48d}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).orange [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).orange [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).orange :where(text,.label,.nodeLabel) {fill:#87401d;color:#87401d}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).purple :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#efe5fe;stroke:#c1a3f7}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).purple [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).purple [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).purple :where(text,.label,.nodeLabel) {fill:#4e2f88;color:#4e2f88}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).green :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#daf4e4;stroke:#9dd8a5}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).green [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).green [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1ld_ :is(.node,.pele-node).green :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-_r_1ld_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-_r_1ld_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1ld_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1ld_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-_r_1ld_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-_r_1ld_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-_r_1ld_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-_r_1ld_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-_r_1ld_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-_r_1ld_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1ld_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1ld_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-_r_1ld_ p{margin:0;}#chatgpt-mermaid-_r_1ld_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-_r_1ld_ .label text,#chatgpt-mermaid-_r_1ld_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .node rect,#chatgpt-mermaid-_r_1ld_ .node circle,#chatgpt-mermaid-_r_1ld_ .node ellipse,#chatgpt-mermaid-_r_1ld_ .node polygon,#chatgpt-mermaid-_r_1ld_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .rough-node .label text,#chatgpt-mermaid-_r_1ld_ .node .label text,#chatgpt-mermaid-_r_1ld_ .image-shape .label,#chatgpt-mermaid-_r_1ld_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-_r_1ld_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .rough-node .label,#chatgpt-mermaid-_r_1ld_ .node .label,#chatgpt-mermaid-_r_1ld_ .image-shape .label,#chatgpt-mermaid-_r_1ld_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-_r_1ld_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-_r_1ld_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1ld_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1ld_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-_r_1ld_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1ld_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1ld_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1ld_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-_r_1ld_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-_r_1ld_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1ld_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-_r_1ld_ .icon-shape,#chatgpt-mermaid-_r_1ld_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1ld_ .icon-shape p,#chatgpt-mermaid-_r_1ld_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-_r_1ld_ .icon-shape .label rect,#chatgpt-mermaid-_r_1ld_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1ld_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-_r_1ld_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-_r_1ld_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node rect,#chatgpt-mermaid-_r_1ld_ [data-look="neo"].cluster rect,#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-_r_1ld_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-_r_1ld_-gradient);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-_r_1ld_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-_r_1ld_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1ld_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-_r_1ld_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1ld_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1ld_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1ld_ .node tspan[font-weight="normal"],#chatgpt-mermaid-_r_1ld_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-_r_1ld_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .node rect,#chatgpt-mermaid-_r_1ld_ .node circle,#chatgpt-mermaid-_r_1ld_ .node ellipse,#chatgpt-mermaid-_r_1ld_ .node polygon,#chatgpt-mermaid-_r_1ld_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1ld_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-_r_1ld_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-_r_1ld_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-_r_1ld_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1ld_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}Evaluación completada¿Requiere feedback?Feedback asignadoSesión con agenteCompromisos y planSeguimientoMejora verificadaSíNo





Contenido
- Agente.
- Evaluación relacionada.
- Evaluador / supervisor responsable.
- Fecha de feedback.
- Hallazgo.
- Fortalezas.
- Oportunidades de mejora.
- Compromisos.
- Fecha de seguimiento.
- Estado.
Vistas
Vista	Nombre
Listado	quality.coaching.index
Detalle	quality.coaching.show
Crear sesión	quality.coaching.create
Seguimiento	quality.coaching.follow-up

Estados
- Pendiente.
- Programado.
- Realizado.
- Seguimiento pendiente.
- Cerrado.
- Cancelado.
Acciones
- Programar feedback.
- Registrar sesión.
- Crear compromiso.
- Establecer seguimiento.
- Marcar compromiso cumplido.
- Cerrar seguimiento.
Plan de mejora
Cuando un agente presenta patrones recurrentes de incumplimiento, debería poder abrirse un plan de mejora.

Este plan no debe ser simplemente una colección de feedbacks. Debe definir:
- Problema identificado.
- Objetivo de mejora.
- Indicador medible.
- Acciones.
- Responsable.
- Fecha límite.
- Evaluaciones de seguimiento.
- Resultado.

3.9 Calibración
Nombre
quality.calibration.index






















11











Propósito
Garantizar que diferentes evaluadores interpreten los criterios de manera consistente.
Flujo
1. Se selecciona una interacción.
2. Se asigna a varios evaluadores.
3. Cada evaluador realiza su evaluación independiente.
4. Se comparan los resultados.
5. Se identifican discrepancias.
6. Se discuten los criterios.
7. Se registran acuerdos.
8. Se documenta la calibración.
Vistas
Vista	Nombre
Listado	quality.calibration.index
Crear sesión	quality.calibration.create
Detalle	quality.calibration.show
Comparación	quality.calibration.compare
Resultado	quality.calibration.result

Comparación
Comparación de evaluadores
Criterio	QA 1	QA 2	QA 3
Empatía	100	50	100
Validación	100	100	100
Resolución	50	100	50

Representación ilustrativa de una discrepancia.
Indicadores de calibración
- Diferencia de score entre evaluadores.
- Porcentaje de criterios con consenso.
- Criterios con mayor discrepancia.
- Consistencia individual de evaluadores.
- Discrepancias recurrentes.
Acciones
- Registrar acuerdo.
- Definir criterio de interpretación.
- Crear minuta.
- Actualizar guía de evaluación.
- Generar seguimiento.
Una calibración no debería sobrescribir silenciosamente evaluaciones originales.

Los resultados individuales deben preservar su trazabilidad. Si existe un resultado consensuado, debe quedar documentado como resultado de calibración, con sus participantes, acuerdos y decisiones.

3.10 Analítica & Reportes
Nombre
quality.analytics.dashboard






















13











Esta área no debería duplicar ReportingModule. QA debe ser dueño de la interpretación y consulta de calidad, mientras Reporting puede actuar como infraestructura o servicio transversal de reportes.
Vistas propuestas
Vista	Nombre	Propósito
General	quality.analytics.dashboard	Tendencia y distribución de calidad
Agentes	quality.analytics.agents	Calidad individual
Equipos	quality.analytics.teams	Comparación por equipo
Colas	quality.analytics.queues	Comparación por servicio
Criterios	quality.analytics.criteria	Incumplimientos por criterio
Tendencias	quality.analytics.trends	Evolución histórica
Reportes	quality.reports.index	Reportes y exportaciones

Indicadores
Indicador	Descripción
Score promedio	Calidad ponderada del período
Evaluaciones realizadas	Volumen evaluado
Cumplimiento de muestreo	Evaluaciones realizadas vs meta
Red Flags	Incumplimientos críticos
Calidad por equipo	Comparativa de equipos
Calidad por agente	Desempeño individual
Calidad por cola	Desempeño por servicio
Tendencia	Evolución del score
Incumplimientos	Criterios con mayor frecuencia de fallos
Reincidencia	Hallazgos recurrentes
Coaching realizado	Feedback ejecutado
Mejora	Evolución posterior al coaching

Ejemplo de análisis de criterios
En lugar de mostrar únicamente un ranking de agentes, QA debe poder identificar problemas sistémicos.
Principales oportunidades de mejora
Ejemplo ilustrativo

0%5%10%15%20%ValidaciónEmpatíaResoluciónCierreIdentificación
















Esto permite que la gestión de QA identifique problemas de formación, procedimientos, herramientas, información o procesos, y no atribuya todos los problemas al agente.

4. Arquitectura del módulo
El rediseño funcional no debería exigir una reconstrucción completa del módulo desde cero.

El módulo actual tiene estructuras relacionadas con evaluaciones, criterios, versiones, criterios por cola, Red Flags, scores, feedback y calibración. La propuesta busca evolucionar estas capacidades, no descartarlas. 
modulos-casos-de-uso.md

Estructura conceptual
#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).blue :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#deefff;stroke:#9cc4fc}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).blue [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).blue [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).blue :where(text,.label,.nodeLabel) {fill:#2c67c5;color:#2c67c5}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).purple :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#efe5fe;stroke:#c1a3f7}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).purple [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).purple [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).purple :where(text,.label,.nodeLabel) {fill:#4e2f88;color:#4e2f88}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).orange :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#fee7db;stroke:#f6b48d}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).orange [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).orange [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).orange :where(text,.label,.nodeLabel) {fill:#87401d;color:#87401d}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).green :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#daf4e4;stroke:#9dd8a5}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).green [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).green [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o2_ :is(.node,.pele-node).green :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-_r_1o2_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-_r_1o2_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1o2_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1o2_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-_r_1o2_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-_r_1o2_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-_r_1o2_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-_r_1o2_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-_r_1o2_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-_r_1o2_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o2_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o2_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-_r_1o2_ p{margin:0;}#chatgpt-mermaid-_r_1o2_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-_r_1o2_ .label text,#chatgpt-mermaid-_r_1o2_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .node rect,#chatgpt-mermaid-_r_1o2_ .node circle,#chatgpt-mermaid-_r_1o2_ .node ellipse,#chatgpt-mermaid-_r_1o2_ .node polygon,#chatgpt-mermaid-_r_1o2_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .rough-node .label text,#chatgpt-mermaid-_r_1o2_ .node .label text,#chatgpt-mermaid-_r_1o2_ .image-shape .label,#chatgpt-mermaid-_r_1o2_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-_r_1o2_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .rough-node .label,#chatgpt-mermaid-_r_1o2_ .node .label,#chatgpt-mermaid-_r_1o2_ .image-shape .label,#chatgpt-mermaid-_r_1o2_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-_r_1o2_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-_r_1o2_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o2_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o2_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-_r_1o2_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1o2_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o2_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o2_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-_r_1o2_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-_r_1o2_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o2_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-_r_1o2_ .icon-shape,#chatgpt-mermaid-_r_1o2_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1o2_ .icon-shape p,#chatgpt-mermaid-_r_1o2_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-_r_1o2_ .icon-shape .label rect,#chatgpt-mermaid-_r_1o2_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o2_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-_r_1o2_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-_r_1o2_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node rect,#chatgpt-mermaid-_r_1o2_ [data-look="neo"].cluster rect,#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-_r_1o2_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-_r_1o2_-gradient);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-_r_1o2_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-_r_1o2_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o2_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-_r_1o2_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o2_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1o2_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1o2_ .node tspan[font-weight="normal"],#chatgpt-mermaid-_r_1o2_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-_r_1o2_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .node rect,#chatgpt-mermaid-_r_1o2_ .node circle,#chatgpt-mermaid-_r_1o2_ .node ellipse,#chatgpt-mermaid-_r_1o2_ .node polygon,#chatgpt-mermaid-_r_1o2_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1o2_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-_r_1o2_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-_r_1o2_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-_r_1o2_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o2_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}QualityModuleQuality ManagementEvaluation EngineCoachingCalibrationAnalyticsFormsCriteriaQueue ConfigurationEvaluationScoreCritical FindingsFeedbackImprovement PlansFollow-upsCalibration SessionsComparisonConsensusQuality KPIsTrendsReports





Es una división conceptual del dominio, no una recomendación de crear submódulos Laravel independientes.
Entidades conceptuales
Entidad	Responsabilidad
EvaluationForm	Instrumento de evaluación
FormVersion	Versión inmutable del formulario
QualityCriterion	Definición del criterio
CriterionVersion	Definición versionada
FormSection	Categoría del formulario
FormCriterion	Criterio vinculado al formulario
QueueQualityConfiguration	Configuración de QA por cola
Evaluation	Evaluación de una interacción
EvaluationScore	Resultado por criterio
EvaluationCriticalFinding	Hallazgo crítico
Feedback	Retroalimentación
CoachingSession	Sesión de coaching
ImprovementPlan	Plan de mejora
ImprovementAction	Acción de mejora
CalibrationSession	Sesión de calibración
CalibrationParticipant	Participante
CalibrationResult	Acuerdo o resultado consensuado

Esta lista es un modelo conceptual inicial. No implica que todas las entidades deban convertirse inmediatamente en tablas.

5. Flujo de trabajo integral
#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).blue :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#deefff;stroke:#9cc4fc}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).blue [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).blue [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).blue :where(text,.label,.nodeLabel) {fill:#2c67c5;color:#2c67c5}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).purple :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#efe5fe;stroke:#c1a3f7}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).purple [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).purple [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).purple :where(text,.label,.nodeLabel) {fill:#4e2f88;color:#4e2f88}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).orange :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#fee7db;stroke:#f6b48d}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).orange [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).orange [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).orange :where(text,.label,.nodeLabel) {fill:#87401d;color:#87401d}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).green :is(rect,circle,ellipse,polygon,path):where(:not(.label *)) {fill:#daf4e4;stroke:#9dd8a5}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).green [fill="none"]:where(:not(.label *)) {fill:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).green [stroke="none"]:where(:not(.label *)) {stroke:none}#chatgpt-mermaid-_r_1o9_ :is(.node,.pele-node).green :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-_r_1o9_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-_r_1o9_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1o9_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_1o9_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-_r_1o9_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-_r_1o9_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-_r_1o9_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-_r_1o9_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-_r_1o9_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-_r_1o9_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o9_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o9_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-_r_1o9_ p{margin:0;}#chatgpt-mermaid-_r_1o9_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-_r_1o9_ .label text,#chatgpt-mermaid-_r_1o9_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .node rect,#chatgpt-mermaid-_r_1o9_ .node circle,#chatgpt-mermaid-_r_1o9_ .node ellipse,#chatgpt-mermaid-_r_1o9_ .node polygon,#chatgpt-mermaid-_r_1o9_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .rough-node .label text,#chatgpt-mermaid-_r_1o9_ .node .label text,#chatgpt-mermaid-_r_1o9_ .image-shape .label,#chatgpt-mermaid-_r_1o9_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-_r_1o9_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .rough-node .label,#chatgpt-mermaid-_r_1o9_ .node .label,#chatgpt-mermaid-_r_1o9_ .image-shape .label,#chatgpt-mermaid-_r_1o9_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-_r_1o9_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-_r_1o9_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o9_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o9_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-_r_1o9_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1o9_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o9_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o9_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-_r_1o9_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-_r_1o9_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-_r_1o9_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-_r_1o9_ .icon-shape,#chatgpt-mermaid-_r_1o9_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-_r_1o9_ .icon-shape p,#chatgpt-mermaid-_r_1o9_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-_r_1o9_ .icon-shape .label rect,#chatgpt-mermaid-_r_1o9_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-_r_1o9_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-_r_1o9_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-_r_1o9_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node rect,#chatgpt-mermaid-_r_1o9_ [data-look="neo"].cluster rect,#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-_r_1o9_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-_r_1o9_-gradient);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-_r_1o9_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-_r_1o9_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o9_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-_r_1o9_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_1o9_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1o9_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-_r_1o9_ .node tspan[font-weight="normal"],#chatgpt-mermaid-_r_1o9_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-_r_1o9_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .node rect,#chatgpt-mermaid-_r_1o9_ .node circle,#chatgpt-mermaid-_r_1o9_ .node ellipse,#chatgpt-mermaid-_r_1o9_ .node polygon,#chatgpt-mermaid-_r_1o9_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_1o9_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-_r_1o9_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-_r_1o9_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-_r_1o9_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-_r_1o9_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}InteracciónSelección para evaluaciónAsignación a evaluadorEvaluaciónResultado¿Hallazgo?FeedbackPlan de mejoraSeguimientoAnalíticaCalibraciónSíNo





Este flujo es el que debería conectar QA con la operación real.

6. Roles y permisos
Rol	Capacidades
Administrador QA	Configuración general, formularios, criterios, asignaciones, permisos
Evaluador QA	Evaluar, consultar evaluaciones asignadas, participar en calibración
Coordinador QA	Supervisar evaluaciones, métricas, calibración, feedback y planes
Supervisor	Consultar evaluaciones de su equipo, feedback y seguimiento
Agente	Consultar sus evaluaciones y feedback autorizado
Auditor	Consultar evidencias, resultados e historial sin modificar

Los permisos deben aplicarse por acción y por alcance de datos. No basta con permitir el acceso al módulo.

Por ejemplo:
- quality.evaluations.view
- quality.evaluations.create
- quality.evaluations.evaluate
- quality.evaluations.reopen
- quality.evaluations.review
- quality.forms.manage
- quality.criteria.manage
- quality.coaching.manage
- quality.calibration.manage
- quality.analytics.view
- quality.reports.export
También deben existir restricciones de alcance: propio, equipo, cola o global.

7. Propuesta de rediseño de las vistas actuales
La inventario actual contiene 10 vistas del módulo QA. Mi propuesta no es multiplicar las vistas indiscriminadamente, sino reorganizar las existentes y añadir las que verdaderamente hacen falta.

Propuesta de inventario final objetivo.
Vista	Nombre	Tipo
1	quality.dashboard	Dashboard
2	quality.evaluations.index	Listado
3	quality.evaluations.show	Detalle / estación de evaluación
4	quality.evaluations.result	Resultado
5	quality.forms.index	Listado
6	quality.forms.builder	Editor
7	quality.forms.show	Detalle
8	quality.criteria.index	Listado
9	quality.criteria.show	Detalle
10	quality.queue-configuration.index	Configuración
11	quality.coaching.index	Listado
12	quality.coaching.show	Detalle
13	quality.coaching.create	Formulario
14	quality.coaching.follow-up	Seguimiento
15	quality.calibration.index	Listado
16	quality.calibration.show	Detalle
17	quality.calibration.compare	Comparación
18	quality.calibration.create	Formulario
19	quality.analytics.dashboard	Analítica
20	quality.analytics.agents	Reporte
21	quality.analytics.teams	Reporte
22	quality.analytics.queues	Reporte
23	quality.analytics.criteria	Reporte
24	quality.analytics.trends	Reporte
25	quality.reports.index	Reportes

25 rutas lógicas objetivo, no necesariamente 25 archivos Blade. Listados, formularios, detalles y widgets pueden reutilizar componentes y patrones.
Vistas que consolidaría
Actual	Propuesta
evaluation-index.blade.php	evaluations.index
evaluation-form.blade.php	Estación de evaluación, integrada con detalle
evaluation-detail.blade.php	Resultado / detalle
criteria-list.blade.php	criteria.index
criteria-form.blade.php	Editor del criterio
manage-queue-criteria.blade.php	Configuración por cola
feedback-form.blade.php	Feedback y coaching
calibration-form.blade.php	Crear sesión / registrar calibración
team-evaluation-selector.blade.php	Selector reutilizable, no necesariamente una vista independiente
queue-list.blade.php	Revisar su propósito; probablemente configuración o selección reutilizable


8. Diseño visual
Dirección estética

Teal / Quality
#0F766E · Identidad visual QA


Slate 900
#0F172A · Texto principal


Slate 50
#F8FAFC · Fondo


Red
#DC2626 · Incumplimientos críticos


Amber
#D97706 · Advertencias


Blue
#2563EB · Acciones y navegación


QA podría utilizar el color teal como identidad de área dentro de OPSIS, manteniendo la coherencia con la interfaz global del sistema.
Principios visuales
- Dashboards orientados a decisiones.
- Tablas operativas con filtros persistentes.
- Evaluaciones en layouts de dos paneles.
- Indicadores con significado y contexto.
- No utilizar rankings sin información contextual.
- Feedback con timeline.
- Red Flags visualmente prominentes.
- Componentes reutilizables.
- Responsive, pero priorizando escritorio.

9. Plan de implementación
No implementaría las 25 vistas en una sola entrega.

Lo dividiría en cuatro incrementos, cada uno con un resultado usable.
Fase 1 · Core QA
Evaluar y medir
- Dashboard QA.
- Evaluaciones.
- Formulario de evaluación.
- Criterios.
- Red Flags.
- Configuración por cola.
- Resultado.
  
  Resultado: QA operativo y trazable.


Fase 2 · Mejora
Feedback y coaching
- Feedback.
- Sesiones.
- Compromisos.
- Planes de mejora.
- Seguimiento.
  
  Resultado: QA deja de ser únicamente evaluativo.


Fase 3 · Consistencia
Calibración
- Sesiones.
- Comparación.
- Discrepancias.
- Acuerdos.
- Historial.
  
  Resultado: consistencia del proceso de evaluación.


Fase 4 · Inteligencia
Analítica avanzada
- Tendencias.
- Reincidencias.
- Análisis por criterio.
- Comparación de equipos.
- Impacto del coaching.
- Identificación de patrones.
  
  Resultado: gestión de calidad basada en evidencia.



10. Mi recomendación final
QA debe convertirse en un ciclo de mejora continua.
Interacción → Evaluación → Hallazgo → Feedback → Mejora → Seguimiento → Analítica

No construiría un módulo de QA lleno de CRUDs. Construiría una estación de trabajo para evaluadores, una herramienta de seguimiento para supervisores y una fuente de información para la toma de decisiones del Contact Center.

La prioridad que establecería para OPSIS sería:
1. Rediseñar la estación de evaluación — es el corazón del módulo.
2. Consolidar formularios, criterios y configuración por cola.
3. Construir un dashboard útil, no solamente decorativo.
4. Incorporar un ciclo de feedback y coaching rastreable.
5. Implementar calibración.
6. Evolucionar hacia analítica de calidad y detección de patrones.
La primera entrega debe permitir evaluar una interacción de principio a fin, obtener un resultado confiable, identificar hallazgos y dar seguimiento a la mejora.

Ese sería el punto de partida más sólido para rediseñar QA en OPSIS sin volver a caer en una reconstrucción extensa que no llegue a un producto operativo.

Si seguimos este diseño, el siguiente paso lógico es definir el PRD funcional del módulo QA y el inventario definitivo de vistas, casos de uso, entidades y permisos, antes de modificar código.

---

Si QA (`QualityModule`) es una entrada desplegable del sidebar, no deberíamos convertir cada una de las 25 vistas propuestas en una opción del menú. Eso generaría un menú demasiado extenso y dificultaría la navegación.

**El sidebar debe representar áreas de trabajo, no el inventario completo de vistas del módulo.**

Diseñaría QA con una jerarquía de navegación que responda a las tareas del usuario: monitorear calidad, evaluar interacciones, gestionar mejoras y administrar el sistema.

# **1. Propuesta de sidebar para QA**

# **Calidad (QA)**

Gestión y aseguramiento de calidad

**Centro de Calidad**

**Evaluaciones**

&#x20;Bandeja de evaluaciones

&#x20;Mis evaluaciones

**Coaching & Feedback**

**Calibración**

**Analítica**

&#x20;Calidad por agente

&#x20;Calidad por equipo

&#x20;Calidad por cola

&#x20;Tendencias y criterios

**Configuración**

&#x20;Formularios

&#x20;Criterios

&#x20;Configuración por cola

Representación conceptual del menú desplegable, no una captura real de OPSIS.

# **2. Estructura definitiva del menú**

Mi propuesta sería mantener **6 entradas de navegación principales** dentro de QA, con submenús únicamente donde aportan valor.

| Entrada                   | Ruta sugerida                 | Propósito                                            |
| ------------------------- | ----------------------------- | ---------------------------------------------------- |
| &#x20;Centro de Calidad   | `quality.dashboard`           | Visión general, alertas, KPIs y prioridades.         |
| &#x20;Evaluaciones        | `quality.evaluations.index`   | Administrar, ejecutar y consultar evaluaciones.      |
| &#x20;Coaching & Feedback | `quality.coaching.index`      | Gestionar retroalimentación, sesiones y mejoras.     |
| &#x20;Calibración         | `quality.calibration.index`   | Alinear criterios y consistencia entre evaluadores.  |
| &#x20;Analítica           | `quality.analytics.dashboard` | Analizar resultados, tendencias y desempeño.         |
| &#x20;Configuración       | `quality.forms.index`         | Configurar formularios, criterios y reglas por cola. |

## **3. ¿Qué vistas se esconden detrás de cada entrada?**

No todas las vistas necesitan estar visibles en el sidebar. Algunas son vistas de contexto que se acceden desde una tabla, detalle, botón o acción.

### **01. Centro de Calidad**

**Entrada directa, sin submenú.**

Ruta: `quality.dashboard`

Contenido:

- KPI de calidad general.
- Evaluaciones realizadas y pendientes.
- Red Flags.
- Distribución de calidad por equipo.
- Tendencia histórica.
- Criterios con mayores fallos.
- Alertas de trabajo prioritario.
- Seguimiento del cumplimiento de muestreo.

Accesos contextuales:

Desde el dashboard, el usuario puede ir directamente a las evaluaciones pendientes, agentes con oportunidades de mejora, sesiones de coaching pendientes o tendencias.

### **02. Evaluaciones**

**Entrada con submenú opcional.**

Ruta principal: `quality.evaluations.index`

| Subentrada              | Ruta                        | Descripción                                                   |
| ----------------------- | --------------------------- | ------------------------------------------------------------- |
| Bandeja de evaluaciones | `quality.evaluations.index` | Evaluaciones asignadas, pendientes, en proceso y completadas. |
| Mis evaluaciones        | `quality.evaluations.mine`  | Trabajo asignado al evaluador actual.                         |

Vistas de contexto (no menú):

- `quality.evaluations.show` — estación de evaluación.
- `quality.evaluations.result` — resultado detallado.
- `quality.evaluations.review` — revisión, si se implementa como proceso independiente.
- Historial de evaluación — sección dentro del resultado.

**Mi recomendación**

No crearía un submenú separado para Resultados. Los resultados deben consultarse desde la bandeja, el agente, el equipo, la interacción o el dashboard. La bandeja puede tener filtros por estado, periodo y evaluador.

### **03. Coaching & Feedback**

**Entrada directa a la gestión de mejora.**

Ruta: `quality.coaching.index`

Esta sección es la bandeja de trabajo para supervisores, coordinadores y responsables de seguimiento.

Vistas de contexto:

| Vista               | Ruta                         | Propósito                                                |
| ------------------- | ---------------------------- | -------------------------------------------------------- |
| Bandeja de coaching | `quality.coaching.index`     | Feedback pendiente, programado, realizado y seguimiento. |
| Detalle de coaching | `quality.coaching.show`      | Consulta de sesión, acuerdos, historial y resultados.    |
| Crear sesión        | `quality.coaching.create`    | Registrar una nueva sesión.                              |
| Seguimiento         | `quality.coaching.follow-up` | Revisar compromisos y avances.                           |

No incluiría Crear sesión como subentrada del sidebar. Es una acción de la bandeja, de una evaluación o de un perfil de agente.

### **04. Calibración**

**Entrada directa a las sesiones de calibración.**

Ruta: `quality.calibration.index`

| Vista                   | Ruta                          | Propósito                                             |
| ----------------------- | ----------------------------- | ----------------------------------------------------- |
| Sesiones de calibración | `quality.calibration.index`   | Historial, próximas sesiones y sesiones en curso.     |
| Detalle de sesión       | `quality.calibration.show`    | Participantes, interacción, acuerdos y observaciones. |
| Crear sesión            | `quality.calibration.create`  | Programar y preparar una sesión.                      |
| Comparación             | `quality.calibration.compare` | Comparar evaluaciones de una misma interacción.       |
| Resultado               | `quality.calibration.result`  | Registrar consenso, discrepancias y conclusiones.     |

Las vistas de comparación y resultado se acceden desde una sesión, no desde el sidebar.

### **05. Analítica**

**Entrada con submenú.**

Ruta principal: `quality.analytics.dashboard`

| Subentrada | Ruta                          |
| ---------- | ----------------------------- |
| Resumen    | `quality.analytics.dashboard` |
| Por agente | `quality.analytics.agents`    |
| Por equipo | `quality.analytics.teams`     |
| Por cola   | `quality.analytics.queues`    |
| Criterios  | `quality.analytics.criteria`  |
| Tendencias | `quality.analytics.trends`    |

Reportes y exportaciones:

No los separaría necesariamente como una entrada independiente. Los reportes exportables deberían estar disponibles dentro de los dashboards y vistas analíticas.

Si en el futuro existe un catálogo de reportes parametrizados, entonces sí tendría sentido añadir `quality.reports.index` como vista independiente, sin necesidad de que sea otra entrada del menú.

### **06. Configuración**

**Entrada con submenú, restringida a permisos administrativos.**

Ruta principal: `quality.forms.index`

| Subentrada             | Ruta                                | Propósito                                        |
| ---------------------- | ----------------------------------- | ------------------------------------------------ |
| Formularios            | `quality.forms.index`               | Gestionar scorecards y versiones.                |
| Criterios              | `quality.criteria.index`            | Catálogo reutilizable de criterios.              |
| Configuración por cola | `quality.queue-configuration.index` | Definir formularios, muestreo y reglas por cola. |

Vistas de contexto:

| Vista                 | Ruta                      |
| --------------------- | ------------------------- |
| Crear formulario      | `quality.forms.create`    |
| Editar formulario     | `quality.forms.edit`      |
| Detalle de formulario | `quality.forms.show`      |
| Editor de formulario  | `quality.forms.builder`   |
| Detalle de criterio   | `quality.criteria.show`   |
| Crear criterio        | `quality.criteria.create` |
| Editar criterio       | `quality.criteria.edit`   |

Estas acciones se ejecutan desde las respectivas listas y detalles.

# **4. Cómo se vería el árbol de navegación técnico**

Este sería el árbol que propondría para el `MenuHelper`, manteniendo una estructura compacta y coherente con OPSIS.

```
Quality
├── Centro de Calidad
│   └── quality.dashboard
│
├── Evaluaciones
│   ├── Bandeja de evaluaciones
│   │   └── quality.evaluations.index
│   └── Mis evaluaciones
│       └── quality.evaluations.mine
│
├── Coaching & Feedback
│   └── quality.coaching.index
│
├── Calibración
│   └── quality.calibration.index
│
├── Analítica
│   ├── Resumen
│   │   └── quality.analytics.dashboard
│   ├── Por agente
│   │   └── quality.analytics.agents
│   ├── Por equipo
│   │   └── quality.analytics.teams
│   ├── Por cola
│   │   └── quality.analytics.queues
│   ├── Criterios
│   │   └── quality.analytics.criteria
│   └── Tendencias
│       └── quality.analytics.trends
│
└── Configuración
    ├── Formularios
    │   └── quality.forms.index
    ├── Criterios
    │   └── quality.criteria.index
    └── Configuración por cola
        └── quality.queue-configuration.index
```

Las vistas show, create, edit, builder, compare y result no son entradas de navegación, sino páginas de contexto.

# **5. Organización visual y comportamiento**

Aplicaría estas reglas al sidebar:

| Regla                      | Comportamiento                                      |
| -------------------------- | --------------------------------------------------- |
| &#x20;Centro de Calidad    | Acceso directo.                                     |
| &#x20;Entradas con submenú | Expandir/contraer.                                  |
| &#x20;Vista activa         | Resaltar subentrada y mantener grupo expandido.     |
| &#x20;Configuración        | Mostrar según permisos.                             |
| &#x20;Permisos             | Ocultar opciones no autorizadas.                    |
| &#x20;Vistas de detalle    | Navegar desde acciones contextuales.                |
| &#x20;Pendientes           | Mostrar badges solo cuando aporten valor operativo. |

# **6. Decisión arquitectónica que tomaría**

**QA debe tener una navegación de 6 áreas, no de 25 vistas.**

**Monitorear**

Centro de Calidad

**Evaluar**

Evaluaciones

**Mejorar**

Coaching & Feedback

**Alinear**

Calibración

**Analizar**

Analítica

**Configurar**

Formularios, criterios y colas

Esta estructura es la que usaría como **propuesta definitiva de navegación para QualityModule**. Es suficientemente compacta para el sidebar, pero permite que el módulo evolucione sin convertir la navegación en un catálogo de páginas.

El siguiente paso sería mapear este árbol contra las vistas, rutas, componentes y casos de uso que ya existen en OPSIS, para determinar exactamente qué reutilizamos, qué rediseñamos y qué debemos implementar.
