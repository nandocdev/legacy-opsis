# **PRD — Contact Center BI & Workforce Analytics**

Documento de requisitos de producto

# **Contact Center BI**

**Business Intelligence & Workforce Performance Analytics**

| Atributo              | Definición                                    |
| --------------------- | --------------------------------------------- |
| Producto              | OPSIS                                         |
| Módulo                | AnalyticsModule                               |
| Versión del documento | 1.0                                           |
| Estado                | Propuesta para elaboración                    |
| Metodología           | RUP (Rational Unified Process)                |
| Backend               | PHP / Laravel                                 |
| Frontend              | Livewire + Blade + Alpine.js                  |
| Base de datos         | PostgreSQL                                    |
| Fuente operativa      | ConnectModule / Cisco UCCX                    |
| Usuarios objetivo     | Administradores, coordinadores y supervisores |

## **1. Resumen ejecutivo**

### **1.1. Propósito**

El módulo Contact Center BI tiene como propósito transformar los registros operativos generados por la infraestructura de telefonía y atención del Centro de Contactos 199 en información analítica estructurada, indicadores de gestión y herramientas de apoyo a la toma de decisiones.

La solución utilizará dos conjuntos principales de datos:

1. Transiciones de estados de agentes: permiten reconstruir las sesiones de conexión, disponibilidad, ocupación y distribución temporal de actividades.
2. Registros de llamadas: permiten analizar el volumen de interacciones, tiempos de atención, desempeño por cola, habilidades y productividad individual.

A partir de estas fuentes se desarrollará una capa analítica capaz de generar indicadores individuales, grupales y organizacionales, así como comparaciones históricas y rankings ponderados de desempeño.

El sistema deberá permitir pasar de una supervisión basada principalmente en reportes aislados a un modelo de gestión sustentado en datos verificables, comparables y trazables.

### **1.2. Visión del producto**

Construir una plataforma de inteligencia operativa que permita conocer:

- Cuánto tiempo trabajan los operadores y cómo distribuyen ese tiempo.
- Qué proporción del tiempo conectado se dedica a atender interacciones.
- Cuál es la eficiencia de atención por operador y cola.
- Cómo se comportan las llamadas durante diferentes períodos.
- Qué equipos presentan mayor productividad y eficiencia.
- Cuáles son las oportunidades de mejora individuales y colectivas.
- Cómo evoluciona el desempeño de la operación a lo largo del tiempo.

### **1.3. Objetivos de negocio**

| ID     | Objetivo                                                                     |
| ------ | ---------------------------------------------------------------------------- |
| OBJ-01 | Centralizar los indicadores operativos del Contact Center.                   |
| OBJ-02 | Medir ocupación, utilización y disponibilidad de agentes.                    |
| OBJ-03 | Medir productividad y eficiencia por operador.                               |
| OBJ-04 | Evaluar el rendimiento de las colas y habilidades.                           |
| OBJ-05 | Identificar desconexiones y anomalías operativas.                            |
| OBJ-06 | Facilitar comparaciones entre operadores y coordinaciones.                   |
| OBJ-07 | Implementar un sistema de ranking basado en ponderaciones configurables.     |
| OBJ-08 | Proporcionar información histórica para planificación y gestión de recursos. |
| OBJ-09 | Reducir la dependencia de reportes manuales y cálculos en hojas de cálculo.  |

### **1.4. Alcance del producto**

El alcance inicial comprende cinco áreas funcionales:

1. Dashboard ejecutivo.
2. Analítica de agentes.
3. Analítica de llamadas y colas.
4. Analítica de estados y conexiones.
5. Ranking y evaluación ponderada del desempeño.

Adicionalmente, se contempla una sexta área transversal de procesamiento, configuración, calidad y administración de los datos analíticos.

## **2. Contexto y fuentes de información**

### **2.1. Fuente A: transiciones de estados de agentes**

Esta fuente contiene eventos asociados a los cambios de estado de los operadores.

Estructura disponible:

| Campo             | Tipo lógico       | Descripción                                            |
| ----------------- | ----------------- | ------------------------------------------------------ |
| `id`              | Identificador     | Identificador del registro.                            |
| `agent_login_id`  | Identificador     | Identificador de sesión o inicio de sesión del agente. |
| `employee_id`     | Identificador     | Identificador del empleado.                            |
| `transition_time` | Timestamp         | Momento de transición del estado.                      |
| `agent_state`     | String / Enum     | Estado del agente.                                     |
| `reason_code`     | String / Integer  | Código de motivo del estado.                           |
| `duration`        | Numeric / Integer | Duración registrada por Cisco.                         |
| `created_at`      | Timestamp         | Fecha de inserción.                                    |
| `updated_at`      | Timestamp         | Fecha de actualización.                                |

Estados conocidos para el modelo inicial:

- Ready.
- Not Ready.
- Talking.
- Work.
- Hold.
- Logged Out.

El catálogo deberá ser configurable y permitir incorporar estados adicionales sin modificar la lógica principal de los indicadores.

### **2.2. Fuente B: registros de llamadas**

Esta fuente representa las interacciones telefónicas gestionadas por los agentes.

| Campo            | Tipo lógico   | Descripción                         |
| ---------------- | ------------- | ----------------------------------- |
| `id`             | Identificador | Identificador del registro.         |
| `agent_login_id` | Identificador | Sesión asociada al agente.          |
| `employee_id`    | Identificador | Empleado que gestionó la llamada.   |
| `agent_ext`      | String        | Extensión telefónica.               |
| `start_time`     | Timestamp     | Inicio de la interacción.           |
| `end_time`       | Timestamp     | Finalización de la interacción.     |
| `total_duration` | Numeric       | Duración total.                     |
| `talk_time`      | Numeric       | Tiempo de conversación.             |
| `hold_time`      | Numeric       | Tiempo en espera.                   |
| `work_time`      | Numeric       | Tiempo de trabajo posterior.        |
| `phone_number`   | String        | Número telefónico registrado.       |
| `ani`            | String        | Identificador de origen de llamada. |
| `csq_name`       | String        | Nombre de la cola.                  |
| `call_skill`     | String        | Habilidad asociada.                 |
| `call_type`      | String / Enum | Clasificación de la llamada.        |
| `raw_agent_name` | String        | Nombre original del agente.         |
| `created_at`     | Timestamp     | Fecha de inserción.                 |
| `updated_at`     | Timestamp     | Fecha de actualización.             |

Valores conocidos de `call_type`:

- Answered.
- Abandoned.
- Missed.

Se deberá verificar el catálogo completo y su semántica antes de establecer las reglas definitivas de clasificación.

### **2.3. Principios de integración**

El módulo deberá respetar los siguientes principios:

1. Las tablas operativas originales serán consideradas fuentes de verdad.
2. El módulo analítico no deberá modificar los registros originales.
3. Los procesos de normalización y cálculo se ejecutarán de forma independiente de las consultas de presentación.
4. Cada resultado deberá conservar su período de referencia y fecha de procesamiento.
5. Las correcciones y reprocesamientos deberán ser trazables.
6. La información deberá poder desglosarse desde el indicador agregado hasta los registros que lo originaron, cuando los permisos lo permitan.

### **2.4. Consideraciones de integración**

Se deberá establecer una relación entre:

- `employee_id`.
- `agent_login_id`.
- `agent_ext`.
- Identidad del empleado en OPSIS.
- Coordinación y unidad organizativa.
- Cola y skill.

La pertenencia de un empleado a una coordinación deberá poder resolverse históricamente. No se debe utilizar exclusivamente la asignación organizacional actual para recalcular períodos pasados, porque los operadores pueden cambiar de equipo.

# **3. Usuarios y actores del sistema**

### **3.1. Actores principales**

| Actor                     | Responsabilidad                                               |
| ------------------------- | ------------------------------------------------------------- |
| Administrador del sistema | Configuración general, permisos y parámetros.                 |
| Administrador analítico   | Administración de indicadores y modelos de ranking.           |
| Coordinador               | Seguimiento del rendimiento de su equipo.                     |
| Supervisor                | Análisis de operadores y comportamiento operativo.            |
| Dirección                 | Consulta de indicadores ejecutivos y tendencias.              |
| Analista WFM              | Evaluación de productividad, ocupación y capacidad operativa. |

### **3.2. Matriz de permisos propuesta**

| Funcionalidad            | Dirección     | Admin BI | Coordinador   | Supervisor    |
| ------------------------ | ------------- | -------- | ------------- | ------------- |
| Dashboard ejecutivo      | Sí            | Sí       | Según permiso | Según permiso |
| Indicadores globales     | Sí            | Sí       | No            | No            |
| Indicadores por equipo   | Sí            | Sí       | Sí            | Según alcance |
| Detalle individual       | Según permiso | Sí       | Sí            | Sí            |
| Analítica por cola       | Sí            | Sí       | Según permiso | Sí            |
| Ranking global           | Sí            | Sí       | Según permiso | Según permiso |
| Ranking de equipo        | Sí            | Sí       | Sí            | Sí            |
| Configurar ponderaciones | No            | Sí       | No            | No            |
| Administrar metas        | No            | Sí       | No            | No            |
| Reprocesar datos         | No            | Sí       | No            | No            |
| Exportar información     | Según permiso | Sí       | Según permiso | Según permiso |

La autorización deberá implementarse mediante el sistema RBAC existente de OPSIS y no mediante verificaciones de rol dispersas en las vistas.

# **4. Arquitectura funcional**

## **4.1. Mapa de módulos**

El producto se organizará en las siguientes áreas:

**CONTACT CENTER BI**

Capa de inteligencia operativa

**Executive BI**

Indicadores globales

**Agent Analytics**

Productividad individual

**Queue Analytics**

Colas y habilidades

**State Analytics**

Estados y conexiones

**Performance Ranking**

Evaluación ponderada

**Data Management**

Procesamiento y calidad

## **4.2. Filtros globales**

Todos los dashboards deberán compartir un sistema de filtros consistente.

| Filtro          | Descripción                                                    |
| --------------- | -------------------------------------------------------------- |
| Fecha inicial   | Inicio del período de consulta.                                |
| Fecha final     | Fin del período de consulta.                                   |
| Período rápido  | Hoy, ayer, semana, quincena, mes y personalizado.              |
| Coordinación    | Unidad organizativa a consultar.                               |
| Operador        | Empleado específico.                                           |
| Operación       | Voz, Web o salientes, cuando esté disponible su clasificación. |
| Cola            | CSQ asociada a la interacción.                                 |
| Skill           | Habilidad de atención.                                         |
| Tipo de llamada | Answered, Abandoned, Missed.                                   |
| Intervalo       | 15, 30 o 60 minutos, hora, día o mes.                          |

**Reglas de comportamiento:**

- Los filtros deberán ser combinables.
- Los filtros globales se conservarán al navegar entre dashboards cuando sean compatibles.
- Las métricas deberán recalcularse utilizando el mismo conjunto de filtros.
- Las comparaciones deberán utilizar períodos equivalentes.
- El usuario deberá visualizar claramente el período y las condiciones aplicadas.
- Los resultados deberán indicar cuándo la información está incompleta o no disponible.

# **5. Especificación funcional por módulo**

## **5.1. Módulo A: Dashboard ejecutivo**

**Identificador:** BI-FUN-001

**Objetivo:** proporcionar una visión consolidada del estado y rendimiento del Centro de Contactos durante un período determinado.

### **5.1.1. Indicadores principales**

El dashboard deberá mostrar tarjetas KPI para:

| KPI                    | Definición                                              |
| ---------------------- | ------------------------------------------------------- |
| Total de llamadas      | Número total de registros de interacciones.             |
| Llamadas atendidas     | Interacciones clasificadas como Answered.               |
| Llamadas abandonadas   | Interacciones clasificadas como Abandoned.              |
| Llamadas no atendidas  | Interacciones clasificadas como Missed.                 |
| AHT global             | Tiempo promedio de gestión de llamadas atendidas.       |
| Ocupación              | Tiempo productivo respecto al tiempo Ready.             |
| Utilización            | Tiempo productivo respecto al tiempo conectado.         |
| Disponibilidad         | Tiempo Ready respecto al tiempo conectado.              |
| Agentes activos        | Cantidad de empleados con actividad durante el período. |
| Tiempo total conectado | Suma de las sesiones de conexión reconstruidas.         |

Cada tarjeta deberá mostrar:

- Valor actual.
- Unidad de medida.
- Variación frente al período anterior.
- Indicador visual de tendencia.
- Descripción de la fórmula.
- Acceso al desglose correspondiente.

### **5.1.2. Visualizaciones**

El dashboard incluirá:

**A. Volumen de llamadas**

Gráfico de barras o líneas con el volumen de interacciones por intervalo.

**B. Distribución por tipo**

Gráfico circular con llamadas atendidas, abandonadas y no atendidas.

**C. Evolución del AHT**

Serie temporal del AHT global.

**D. Distribución de estados**

Gráfico que represente la distribución del tiempo de los agentes.

**E. Rendimiento por cola**

Tabla comparativa de colas con volumen, atendidas, AHT y participación.

**F. Rendimiento por coordinación**

Tabla comparativa de equipos con ocupación, utilización, productividad y AHT.

### **5.1.3. Comparación temporal**

El usuario podrá comparar:

- Día actual contra día anterior.
- Semana actual contra semana anterior.
- Quincena actual contra quincena anterior.
- Mes actual contra mes anterior.
- Períodos personalizados.

Las comparaciones deberán considerar la misma cantidad de días y, cuando corresponda, las mismas franjas horarias.

### **5.1.4. Criterios de aceptación**

- El dashboard presenta los indicadores correspondientes a los filtros seleccionados.
- Las tarjetas y gráficos utilizan las mismas reglas de agregación.
- Las variaciones se calculan correctamente.
- Se puede acceder al detalle de cada indicador.
- Los datos no disponibles se muestran como tales, sin sustituirlos por cero.
- Se identifica la fecha de última actualización de la información.

## **5.2. Módulo B: Analítica de agentes**

**Identificador:** BI-FUN-002

**Objetivo:** proporcionar una evaluación detallada del comportamiento, productividad y eficiencia de cada operador.

### **5.2.1. Vista general de operadores**

El sistema deberá presentar una tabla con:

| Indicador          | Descripción                            |
| ------------------ | -------------------------------------- |
| Operador           | Identidad del empleado.                |
| Coordinación       | Equipo al que pertenece en el período. |
| Tiempo conectado   | Tiempo total de conexión.              |
| Tiempo Ready       | Tiempo disponible.                     |
| Tiempo Talking     | Tiempo conversando.                    |
| Tiempo Hold        | Tiempo en espera.                      |
| Tiempo Work        | Tiempo de trabajo posterior.           |
| Tiempo Not Ready   | Tiempo no disponible.                  |
| Llamadas atendidas | Total de llamadas Answered.            |
| AHT                | Tiempo promedio de gestión.            |
| Ocupación          | Porcentaje de ocupación.               |
| Utilización        | Porcentaje de utilización.             |
| Disponibilidad     | Porcentaje de disponibilidad.          |

La tabla deberá soportar:

- Ordenamiento ascendente y descendente.
- Búsqueda por nombre.
- Filtrado por coordinación.
- Filtrado por volumen de actividad.
- Paginación.
- Exportación autorizada.
- Acceso al detalle individual.

### **5.2.2. Ficha individual del operador**

Al seleccionar un operador se abrirá una vista detallada.

**Sección 1. Resumen**

- Nombre.
- Identificador del empleado.
- Coordinación histórica.
- Extensión.
- Período consultado.
- Total de llamadas.
- AHT.
- Ocupación.
- Utilización.
- Disponibilidad.

**Sección 2. Distribución de tiempo**

Representación gráfica de:

- Tiempo conectado.
- Ready.
- Not Ready.
- Talking.
- Hold.
- Work.
- Logged Out.

**Sección 3. Rendimiento de llamadas**

- Llamadas atendidas.
- Llamadas por hora.
- AHT.
- Average Talk Time.
- Average Hold Time.
- Average Work Time.
- Distribución por CSQ.
- Distribución por skill.
- Distribución por tipo.

**Sección 4. Historial de conexiones**

Cada sesión deberá presentar:

- Identificador de sesión.
- Inicio.
- Finalización.
- Duración.
- Estados registrados.
- Motivos de indisponibilidad.
- Cantidad de reconexiones.

**Sección 5. Evolución temporal**

Gráficos de evolución diaria y por intervalo de:

- Ocupación.
- Utilización.
- Productividad.
- AHT.
- Tiempo conectado.

**Sección 6. Comparación**

Comparación del operador contra:

- Promedio de su coordinación.
- Promedio de su operación.
- Promedio global.
- Su propio rendimiento del período anterior.

Las comparaciones deberán advertir cuando las poblaciones no sean equivalentes.

### **5.2.3. Criterios de aceptación**

- Se puede localizar cualquier operador autorizado.
- Los indicadores individuales coinciden con los resultados agregados del período.
- El detalle de sesiones permite identificar los períodos de conexión.
- Se pueden identificar cambios de coordinación.
- Los resultados respetan las autorizaciones de acceso.

## **5.3. Módulo C: Analítica de llamadas y colas**

**Identificador:** BI-FUN-003

**Objetivo:** evaluar la demanda, distribución y eficiencia de las interacciones telefónicas.

### **5.3.1. Dashboard de colas**

La vista deberá presentar una tabla de rendimiento por `csq_name`.

| Indicador               | Descripción                              |
| ----------------------- | ---------------------------------------- |
| CSQ                     | Nombre de la cola.                       |
| Total de llamadas       | Interacciones registradas.               |
| Atendidas               | Llamadas Answered.                       |
| Abandonadas             | Llamadas Abandoned.                      |
| No atendidas            | Llamadas Missed.                         |
| AHT                     | Tiempo promedio de gestión.              |
| Average Talk Time       | Conversación promedio.                   |
| Average Hold Time       | Espera promedio durante la interacción.  |
| Average Work Time       | Trabajo posterior promedio.              |
| Tiempo total de gestión | Suma de Talk, Hold y Work.               |
| Participación           | Porcentaje de volumen respecto al total. |

### **5.3.2. Análisis de AHT por cola**

El sistema calculará:

\\[ AHT\_{CSQ} = \frac{\sum(TalkTime+HoldTime+WorkTime)} {AnsweredCalls} \\]

El usuario podrá consultar:

- AHT por día.
- AHT por hora.
- AHT por intervalo.
- AHT por skill.
- AHT por operador dentro de una cola.
- Evolución histórica.
- Comparación entre colas.

El sistema deberá permitir descomponer el AHT en sus componentes para determinar si el incremento proviene de conversación, espera o trabajo posterior.

### **5.3.3. Análisis por tipo de llamada**

Se desarrollará una clasificación de interacciones:

- Answered.
- Abandoned.
- Missed.
- Otros tipos que posteriormente se incorporen.

Se calcularán las participaciones y tendencias de cada clasificación.

La tasa de abandono inicial podrá expresarse como:

\\[ AbandonRate = \frac{Abandoned}{Answered+Abandoned} \times100 \\]

Esta fórmula deberá etiquetarse como tasa de abandono sobre llamadas clasificadas en esas dos categorías, no como abandono oficial del sistema de colas. Para un abandono operativo completo se necesitará validar el universo de llamadas ofrecidas.

### **5.3.4. Análisis por skill**

Se deberá permitir:

- Identificar las habilidades con mayor volumen.
- Comparar AHT por habilidad.
- Comparar volumen de atención.
- Identificar operadores asociados a cada habilidad.
- Analizar cambios de demanda por período.

### **5.3.5. Criterios de aceptación**

- El AHT se calcula exclusivamente sobre las interacciones atendidas elegibles.
- Los registros sin CSQ se identifican como no clasificados.
- Las agrupaciones por cola y skill respetan el período seleccionado.
- Las llamadas no se duplican al consolidar indicadores.
- Los indicadores agregados pueden desglosarse hasta las interacciones de origen.

## **5.4. Módulo D: Analítica de estados y conexiones**

**Identificador:** BI-FUN-004

**Objetivo:** reconstruir y analizar el tiempo operativo de los agentes a partir de sus transiciones de estado.

### **5.4.1. Reconstrucción de sesiones**

El sistema deberá interpretar las transiciones de estado y construir una línea de tiempo para cada sesión.

La identificación se realizará utilizando:

- `agent_login_id`.
- `employee_id`.
- `transition_time`.
- `agent_state`.

La duración deberá validarse contra `duration`, dado que se ha indicado que este campo contiene una duración calculada por Cisco.

El proceso deberá resolver:

- Estados consecutivos.
- Transiciones repetidas.
- Sesiones incompletas.
- Registros duplicados.
- Cambios de día.
- Desconexiones sin evento de cierre.
- Datos recibidos fuera de orden.

El motor deberá conservar tanto la duración original reportada como la duración reconstruida, para facilitar auditorías y conciliaciones.

### **5.4.2. Indicadores de tiempo**

| Indicador         | Definición                                        |
| ----------------- | ------------------------------------------------- |
| Login Time        | Tiempo total de sesión conectada.                 |
| Ready Time        | Tiempo en estado disponible.                      |
| Talking Time      | Tiempo conversando.                               |
| Hold Time         | Tiempo en espera.                                 |
| Work Time         | Tiempo de trabajo posterior.                      |
| Not Ready Time    | Tiempo no disponible.                             |
| Logged Out        | Tiempo o evento fuera de sesión, según la fuente. |
| State Transitions | Cantidad de cambios de estado.                    |

### **5.4.3. Ocupación**

Se implementarán dos variantes.

**Ocupación con trabajo posterior:**

\\[ Occupancy = \frac{Talking+Hold+Work}{Ready} \times100 \\]

**Ocupación telefónica:**

\\[ CallOccupancy = \frac{Talking+Hold}{Ready} \times100 \\]

Se deberán validar las reglas de contabilización para evitar duplicar tiempos entre estados de agente y registros de llamadas.

### **5.4.4. Utilización**

\\[ Utilization = \frac{ProductiveTime}{LoginTime} \times100 \\]

La definición de ProductiveTime será configurable. El modelo inicial utilizará Talking + Hold + Work, sujeto a la validación de correspondencia temporal.

### **5.4.5. Disponibilidad**

\\[ Availability = \frac{ReadyTime}{LoginTime} \times100 \\]

### **5.4.6. Tiempo no disponible**

\\[ NotReadyRate = \frac{NotReadyTime}{LoginTime} \times100 \\]

El sistema deberá proporcionar un desglose por `reason_code`, permitiendo identificar los principales motivos de indisponibilidad.

### **5.4.7. Desconexiones**

El módulo deberá identificar:

- Eventos Logged Out.
- Sesiones finalizadas.
- Sesiones interrumpidas.
- Reconexiones.
- Duración de las sesiones.
- Desconexiones por operador.
- Desconexiones por coordinación.
- Desconexiones por intervalo.

Se deberá distinguir entre una desconexión observada y una desconexión inesperada. La segunda no podrá determinarse únicamente por un evento Logged Out; requerirá reglas adicionales y datos de contexto.

### **5.4.8. Línea de tiempo de estados**

La interfaz deberá ofrecer una representación visual cronológica.

**Ejemplo ilustrativo de línea de tiempo**

08:00

09:00

10:00

11:00

Ready

Talking

Hold

Work

Representación conceptual, no corresponde a una sesión real.

Al seleccionar un segmento se deberá mostrar:

- Estado.
- Hora de inicio.
- Hora de finalización.
- Duración.
- Código de motivo.
- Registro de origen.

### **5.4.9. Criterios de aceptación**

- Las sesiones se reconstruyen sin sumar dos veces los intervalos.
- Los tiempos se concilian con los registros disponibles de Cisco.
- Se identifican las sesiones incompletas.
- Los cambios de día se procesan correctamente.
- Los filtros permiten consultar estados por operador y período.
- Las desconexiones observadas pueden rastrearse hasta su registro original.

## **5.5. Módulo E: Ranking y desempeño ponderado**

**Identificador:** BI-FUN-005

**Objetivo:** implementar un sistema configurable de evaluación y comparación del rendimiento de operadores y coordinaciones, mediante una puntuación compuesta basada en múltiples indicadores.

Este módulo tendrá dos objetivos:

1. Ordenar y comparar el desempeño.
2. Explicar los factores que determinan la puntuación obtenida.

### **5.5.1. Ranking individual**

El sistema generará una clasificación de operadores según el resultado ponderado de sus indicadores.

La tabla incluirá:

| Campo          | Descripción                            |
| -------------- | -------------------------------------- |
| Posición       | Puesto dentro del ranking.             |
| Operador       | Identidad del empleado.                |
| Coordinación   | Equipo correspondiente.                |
| Puntuación     | Resultado total de 0 a 100.            |
| Productividad  | Puntuación del indicador.              |
| Ocupación      | Puntuación del indicador.              |
| AHT            | Puntuación del indicador.              |
| Disponibilidad | Puntuación del indicador.              |
| Consistencia   | Puntuación del indicador.              |
| Variación      | Diferencia frente al período anterior. |

Se podrán consultar:

- Top 5.
- Top 10.
- Top 20.
- Ranking completo.
- Ranking por coordinación.
- Ranking por operación.
- Ranking por CSQ o skill, cuando la muestra sea suficiente.

### **5.5.2. Modelo inicial de ponderación**

Se propone el siguiente modelo estándar para voz:

| Dimensión      | Indicador                   | Peso     |
| -------------- | --------------------------- | -------- |
| Productividad  | Llamadas por hora conectada | 25%      |
| Eficiencia     | Ocupación                   | 25%      |
| Eficiencia     | AHT                         | 20%      |
| Disponibilidad | Ready / Login               | 15%      |
| Consistencia   | Regularidad diaria          | 15%      |
| **Total**      |                             | **100%** |

Los pesos serán configurables y deberán sumar exactamente 100%.

### **5.5.3. Normalización de indicadores**

Todos los indicadores deberán convertirse a una escala de 0 a 100.

Se contemplarán tres estrategias:

**A. Mayor es mejor**

Ejemplo: productividad.

\\[ Score = \min(100,\frac{Real}{Meta}\times100) \\]

**B. Menor es mejor**

Ejemplo: AHT, sujeto a condiciones de complejidad y calidad.

\\[ Score = \min(100,\frac{Meta}{Real}\times100) \\]

**C. Rango objetivo**

Ejemplo: ocupación.

La puntuación será máxima dentro del rango configurado y disminuirá progresivamente fuera de él.

La implementación deberá permitir definir curvas o bandas de evaluación en vez de depender exclusivamente de fórmulas lineales.

### **5.5.4. Consistencia**

La consistencia medirá la estabilidad del desempeño diario del operador.

Se podrá calcular a partir de la variación de la productividad diaria o de un conjunto de indicadores normalizados.

La metodología definitiva deberá:

- Exigir un número mínimo de días evaluables.
- Excluir jornadas con actividad insuficiente.
- Evitar premiar resultados artificialmente bajos o constantes.
- Diferenciar días con carga operativa extraordinaria.

### **5.5.5. Fórmula del resultado final**

\\[ FinalScore = \sum\_{i=1}^{n} \left(Score_i \times Weight_i\right) \\]

Los pesos se almacenarán como proporciones o porcentajes normalizados y el resultado se expresará entre 0 y 100.

### **5.5.6. Modalidades de ranking**

**A. Ranking general**

Compara los operadores elegibles de toda la operación mediante un modelo de evaluación compatible.

**B. Ranking por coordinación**

Compara operadores dentro de una misma coordinación.

**C. Ranking por operación**

Permite separar las modalidades de voz, Web y llamadas salientes, una vez que exista una clasificación de operación confiable.

**D. Ranking por cola o skill**

Compara operadores con una población de interacciones similar y muestra el nivel de representatividad de la muestra.

### **5.5.7. Umbrales de participación**

El administrador podrá definir:

- Mínimo de horas conectadas.
- Mínimo de llamadas atendidas.
- Mínimo de días con actividad.
- Mínimo de observaciones para cada indicador.
- Reglas de exclusión.

Los operadores que no cumplan los umbrales aparecerán como `Muestra insuficiente`.

No deberán aparecer artificialmente en las últimas posiciones.

### **5.5.8. Detalle de puntuación**

Al seleccionar un operador se mostrará una ficha de evaluación con:

- Puntuación global.
- Posición.
- Indicadores incluidos.
- Valores originales.
- Metas.
- Puntuaciones normalizadas.
- Pesos aplicados.
- Aporte individual al resultado.
- Comparación con el período anterior.
- Historial de puntuaciones.

La puntuación deberá poder explicarse y reproducirse.

### **5.5.9. Ranking de coordinaciones**

Se desarrollará una clasificación de equipos utilizando agregaciones de sus indicadores.

La comparación deberá ponderar adecuadamente la cantidad de operadores y actividad. No se permitirá comparar simplemente la suma de las puntuaciones individuales cuando los tamaños de los equipos sean diferentes.

Se utilizará una metodología de agregación configurable, preferiblemente basada en los indicadores agregados de cada equipo y no en la suma de sus resultados individuales.

### **5.5.10. Administrador de modelos**

El administrador analítico podrá crear y configurar modelos de evaluación.

Cada modelo deberá contener:

- Nombre.
- Descripción.
- Operación a la que aplica.
- Indicadores incluidos.
- Peso.
- Dirección del indicador: mayor, menor o rango objetivo.
- Meta.
- Límites.
- Curva de normalización.
- Umbrales mínimos de participación.
- Período de vigencia.
- Versión.
- Estado.

Estados:

- Draft.
- Active.
- Archived.

Los modelos activos no podrán modificarse retroactivamente. Una modificación deberá generar una nueva versión.

### **5.5.11. Histórico de rankings**

Cada ejecución conservará:

- Período evaluado.
- Modelo y versión.
- Población evaluada.
- Resultados por indicador.
- Pesos aplicados.
- Puntuación final.
- Posición.
- Fecha de cálculo.
- Estado de calidad de datos.

Esto permitirá reproducir un ranking anterior sin que un cambio posterior en las metas o ponderaciones modifique su resultado histórico.

### **5.5.12. Criterios de aceptación**

- Las ponderaciones suman 100%.
- Los indicadores se normalizan correctamente.
- Los operadores sin muestra suficiente quedan excluidos de la clasificación.
- Se puede consultar el desglose de cada puntuación.
- El histórico conserva el modelo y versión utilizados.
- Los cambios de configuración no alteran rankings históricos publicados.
- Se puede comparar el desempeño entre períodos equivalentes.
- Los modelos incompatibles entre operaciones no se mezclan.

## **5.6. Módulo F: Análisis temporal y patrones operativos**

**Identificador:** BI-FUN-006

**Objetivo:** identificar patrones de demanda, carga de trabajo y comportamiento operativo a lo largo del tiempo.

### **5.6.1. Análisis por intervalo**

El sistema permitirá consultar información agrupada por:

- 15 minutos.
- 30 minutos.
- 60 minutos.
- Día.
- Semana.
- Mes.

### **5.6.2. Indicadores temporales**

- Volumen de llamadas.
- Llamadas atendidas.
- AHT.
- Ocupación.
- Utilización.
- Disponibilidad.
- Tiempo Not Ready.
- Tiempo Talking.
- Tiempo Hold.
- Tiempo Work.
- Desconexiones.

### **5.6.3. Mapa de calor**

Se generará un mapa de calor que permita identificar:

- Horas de mayor volumen.
- Horas de mayor ocupación.
- Horas de mayor indisponibilidad.
- Días de mayor actividad.
- Diferencias entre coordinaciones.
- Distribución de la carga por operador.

El usuario podrá cambiar la métrica representada y el período.

### **5.6.4. Comparación de demanda**

Se podrá comparar:

- Lunes contra lunes.
- Semana contra semana.
- Mes contra mes.
- Períodos equivalentes.
- Franjas horarias equivalentes.

### **5.6.5. Detección de anomalías**

Como funcionalidad evolutiva, se podrán detectar:

- Aumentos atípicos de AHT.
- Disminuciones de disponibilidad.
- Cambios inusuales en la distribución de estados.
- Volúmenes anormales de desconexiones.
- Caídas abruptas de productividad.

En la primera versión se implementarán reglas estadísticas sencillas y umbrales configurables, sin depender de modelos de inteligencia artificial.

## **5.7. Módulo G: Administración y calidad de datos**

**Identificador:** BI-FUN-007

**Objetivo:** garantizar que los indicadores se calculen con datos íntegros, consistentes y verificables.

### **5.7.1. Procesamiento analítico**

Se implementarán procesos mediante Laravel Jobs para:

1. Detectar registros nuevos o modificados.
2. Validar integridad.
3. Normalizar estados y tipos.
4. Reconstruir sesiones.
5. Calcular intervalos.
6. Calcular métricas de llamadas.
7. Generar agregaciones.
8. Calcular rankings.
9. Registrar el resultado de la ejecución.

### **5.7.2. Control de calidad**

El sistema deberá identificar:

| Control                 | Descripción                                                   |
| ----------------------- | ------------------------------------------------------------- |
| Registros duplicados    | Duplicidad de identificadores o eventos.                      |
| Empleado desconocido    | `employee_id` sin correspondencia.                            |
| Estado desconocido      | Valor de `agent_state` no configurado.                        |
| Tipo desconocido        | `call_type` no reconocido.                                    |
| Duración inválida       | Duraciones negativas o inconsistentes.                        |
| Fecha inválida          | Inicio posterior a finalización.                              |
| Sesión incompleta       | Falta de transición de cierre.                                |
| Llamada incompleta      | Falta de inicio o finalización.                               |
| Cola no identificada    | CSQ nula o no catalogada.                                     |
| Inconsistencia temporal | Diferencias relevantes entre duración calculada y registrada. |

### **5.7.3. Panel de procesamiento**

El administrador podrá visualizar:

- Última ejecución.
- Estado de procesamiento.
- Cantidad de registros procesados.
- Cantidad de registros rechazados.
- Cantidad de registros corregidos.
- Duración del proceso.
- Errores.
- Advertencias.
- Próxima ejecución.
- Períodos pendientes de procesamiento.

### **5.7.4. Reprocesamiento**

El administrador podrá solicitar:

- Reprocesamiento diario.
- Reprocesamiento de un período.
- Reprocesamiento de un operador.
- Reprocesamiento de una cola.
- Reprocesamiento de rankings.

El proceso deberá ser idempotente: ejecutar nuevamente el mismo cálculo no debe duplicar resultados ni alterar información fuera del alcance solicitado.

# **6. Diccionario de indicadores y reglas de cálculo**

Esta sección constituye el contrato funcional y matemático del BI. Los nombres y fórmulas deberán mantenerse centralizados para que los dashboards, exportaciones y rankings utilicen exactamente las mismas definiciones.

## **6.1. Indicadores de tiempo y estados**

| Código  | Indicador                   | Fórmula                                |
| ------- | --------------------------- | -------------------------------------- |
| KPI-001 | Login Time                  | Suma de intervalos conectados.         |
| KPI-002 | Ready Time                  | Suma de duración en Ready.             |
| KPI-003 | Talking Time                | Suma de duración en Talking.           |
| KPI-004 | Hold Time                   | Suma de duración en Hold.              |
| KPI-005 | Work Time                   | Suma de duración en Work.              |
| KPI-006 | Not Ready Time              | Suma de duración en Not Ready.         |
| KPI-007 | Ocupación                   | (Talking + Hold + Work) / Ready × 100. |
| KPI-008 | Ocupación telefónica        | (Talking + Hold) / Ready × 100.        |
| KPI-009 | Utilización                 | Tiempo productivo / Login × 100.       |
| KPI-010 | Disponibilidad              | Ready / Login × 100.                   |
| KPI-011 | No disponibilidad           | Not Ready / Login × 100.               |
| KPI-012 | Cantidad de transiciones    | Conteo de cambios de estado.           |
| KPI-013 | Duración promedio de sesión | Login Time / sesiones.                 |
| KPI-014 | Desconexiones               | Conteo de eventos de salida.           |

**Regla fundamental:** Login Time no deberá calcularse sumando los estados de manera indiscriminada. Se reconstruirá a partir de las sesiones y sus intervalos temporales.

Asimismo, las fórmulas de ocupación y utilización deberán verificar que los componentes temporales no se solapen. Cuando Cisco registre tiempos de conversación, espera y trabajo de manera diferente a los estados del agente, deberá establecerse una fuente de referencia para cada indicador.

## **6.2. Indicadores de llamadas**

| Código  | Indicador             | Fórmula                                   |
| ------- | --------------------- | ----------------------------------------- |
| KPI-020 | Total Calls           | Conteo de interacciones.                  |
| KPI-021 | Answered Calls        | Conteo de Answered.                       |
| KPI-022 | Abandoned Calls       | Conteo de Abandoned.                      |
| KPI-023 | Missed Calls          | Conteo de Missed.                         |
| KPI-024 | AHT                   | (Talk + Hold + Work) / Answered.          |
| KPI-025 | Average Talk Time     | Talk / Answered.                          |
| KPI-026 | Average Hold Time     | Hold / Answered.                          |
| KPI-027 | Average Work Time     | Work / Answered.                          |
| KPI-028 | Total Handling Time   | Suma de Talk + Hold + Work.               |
| KPI-029 | Calls per Hour        | Answered / horas conectadas.              |
| KPI-030 | Average Calls per Day | Answered / días con actividad.            |
| KPI-031 | Abandon Rate          | Abandoned / (Answered + Abandoned) × 100. |
| KPI-032 | Calls by Queue        | Conteo agrupado por CSQ.                  |
| KPI-033 | Calls by Skill        | Conteo agrupado por skill.                |

Las fórmulas deberán aplicarse a registros elegibles y contemplar datos nulos, registros duplicados y duraciones inválidas.

La tasa de abandono de KPI-031 deberá conservar su denominación específica para no confundirla con el abandono oficial sobre llamadas ofrecidas por la plataforma telefónica.

## **6.3. Indicadores de productividad y consistencia**

| Código  | Indicador                    | Definición                                              |
| ------- | ---------------------------- | ------------------------------------------------------- |
| KPI-040 | Productividad horaria        | Llamadas atendidas por hora conectada.                  |
| KPI-041 | Productividad diaria         | Llamadas atendidas por jornada evaluable.               |
| KPI-042 | Participación individual     | Llamadas del operador / llamadas totales.               |
| KPI-043 | Variación de productividad   | Diferencia porcentual frente al período anterior.       |
| KPI-044 | Consistencia                 | Estabilidad de indicadores normalizados entre jornadas. |
| KPI-045 | Rendimiento por coordinación | Agregación de métricas de sus integrantes.              |

## **6.4. Indicadores no disponibles en la primera versión**

Los siguientes indicadores se contemplan en el catálogo futuro, pero no deberán presentarse como calculados hasta disponer de sus fuentes.

| Indicador                 | Información adicional necesaria                              |
| ------------------------- | ------------------------------------------------------------ |
| Service Level (SL)        | Eventos de entrada a cola y tiempo de respuesta.             |
| ASA                       | Tiempo de espera previo a la respuesta.                      |
| FCR                       | Identificador de caso o seguimiento de resolución.           |
| Calidad QA                | Evaluaciones de calidad.                                     |
| CSAT                      | Encuestas de satisfacción.                                   |
| Adherencia                | Horarios planificados y estados reales.                      |
| Ocupación por CSQ         | Relación temporal confiable entre agente e interacción/cola. |
| Desconexiones inesperadas | Causa de cierre y telemetría de plataforma.                  |

# **7. Arquitectura técnica y modelo de datos**

## **7.1. Arquitectura de software**

El módulo se implementará como un contexto de negocio independiente dentro de OPSIS, siguiendo la arquitectura modular existente.

Se utilizará:

- PHP y Laravel.
- Livewire para los componentes interactivos.
- Blade para presentación.
- Alpine.js para interacciones locales.
- Tailwind CSS para estilos.
- PostgreSQL para persistencia.
- Laravel Queue para procesos de cálculo.
- Scheduler para tareas programadas.
- Sistema RBAC existente para autorizaciones.

Se mantendrán las reglas arquitectónicas del proyecto:

- Controllers y Livewire como adaptadores de presentación.
- Actions para operaciones de negocio.
- Queries para consultas.
- DTOs para transportar resultados.
- Domain para reglas y conceptos propios del negocio.
- Infrastructure para persistencia y procesamiento.
- Sin consultas Eloquent de negocio directamente desde vistas Livewire.
- Sin duplicar lógica de cálculo entre dashboards.

## **7.2. Estructura de directorios**

```
src/
└── AnalyticsModule/
    ├── Domain/
    │   ├── Metrics/
    │   │   ├── AgentMetrics.php
    │   │   ├── CallMetrics.php
    │   │   ├── QueueMetrics.php
    │   │   └── WorkforceMetrics.php
    │   ├── Ranking/
    │   │   ├── RankingModel.php
    │   │   ├── RankingMetric.php
    │   │   ├── PerformanceScore.php
    │   │   └── ScoreNormalizer.php
    │   ├── ValueObjects/
    │   ├── Enums/
    │   └── Exceptions/
    │
    ├── Application/
    │   ├── Contracts/
    │   ├── DTOs/
    │   ├── Actions/
    │   │   ├── ReconstructAgentSessions.php
    │   │   ├── CalculateAgentMetrics.php
    │   │   ├── CalculateCallMetrics.php
    │   │   ├── CalculateQueueMetrics.php
    │   │   └── CalculateWorkforceMetrics.php
    │   ├── Queries/
    │   │   ├── GetExecutiveDashboard.php
    │   │   ├── GetAgentPerformance.php
    │   │   ├── GetQueuePerformance.php
    │   │   ├── GetStateDistribution.php
    │   │   └── GetTemporalAnalysis.php
    │   └── Ranking/
    │       ├── Actions/
    │       └── Queries/
    │
    ├── Infrastructure/
    │   ├── Models/
    │   ├── Persistence/
    │   ├── Aggregations/
    │   ├── Jobs/
    │   ├── Repositories/
    │   └── Providers/
    │
    └── Presentation/
        ├── Controllers/
        ├── Livewire/
        │   ├── Executive/
        │   ├── Agents/
        │   ├── Queues/
        │   ├── States/
        │   ├── Temporal/
        │   ├── Ranking/
        │   └── Administration/
        ├── Views/
        └── Routes/
```

## **7.3. Modelo de persistencia analítica**

Se mantendrán separadas las tablas de origen de las estructuras analíticas.

### **A. Agregaciones de agentes**

`analytics_agent_intervals`

Representará los intervalos reconstruidos de estados.

Campos conceptuales:

- `id`.
- `employee_id`.
- `agent_login_id`.
- `state`.
- `reason_code`.
- `started_at`.
- `ended_at`.
- `duration_seconds`.
- `source_transition_id`.
- `is_reconstructed`.
- `quality_status`.
- `processed_at`.

`analytics_agent_daily`

Contendrá los indicadores diarios consolidados por empleado.

Campos:

- `employee_id`.
- `organization_unit_id`.
- `activity_date`.
- `login_seconds`.
- `ready_seconds`.
- `talk_seconds`.
- `hold_seconds`.
- `work_seconds`.
- `not_ready_seconds`.
- `answered_calls`.
- `aht_seconds`.
- `occupancy`.
- `utilization`.
- `availability`.
- `data_quality_status`.

`analytics_agent_15m`

Permitirá almacenar indicadores por intervalos de 15 minutos para construir análisis intradía.

### **B. Agregaciones de llamadas**

`analytics_queue_daily`

- `activity_date`.
- `csq_name`.
- `call_skill`.
- `answered_calls`.
- `abandoned_calls`.
- `missed_calls`.
- `talk_seconds`.
- `hold_seconds`.
- `work_seconds`.
- `aht_seconds`.

`analytics_queue_hourly`

Almacenará las mismas métricas agrupadas por hora.

### **C. Agregaciones organizacionales**

`analytics_team_daily`

Permitirá consolidar indicadores por unidad organizativa y fecha, conservando la cantidad de agentes y el volumen de actividad.

### **D. Configuración de rankings**

`analytics_ranking_models`

Almacenará los modelos y sus versiones.

`analytics_ranking_metrics`

Almacenará los indicadores, ponderaciones, metas y configuraciones de normalización.

`analytics_ranking_results`

Almacenará las puntuaciones calculadas por operador, período y versión del modelo.

`analytics_ranking_snapshots`

Conservará las ejecuciones publicadas y su estado de procesamiento.

### **E. Procesamiento**

`analytics_processing_runs`

Permitirá registrar:

- Tipo de proceso.
- Período.
- Fecha de inicio.
- Fecha de finalización.
- Estado.
- Registros procesados.
- Errores.
- Advertencias.
- Identificador de ejecución.

## **7.4. Estrategia de procesamiento**

Se propone un proceso incremental y otro de conciliación histórica.

**Pipeline analítico**

1. **Ingesta y detección de cambios**

   Identificar registros nuevos o modificados en las fuentes.
2. **Normalización**

   Estandarizar estados, tipos, empleados, colas y fechas.
3. **Reconstrucción temporal**

   Reconstruir sesiones e intervalos de actividad.
4. **Cálculo de métricas**

   Calcular indicadores individuales, de llamadas y de colas.
5. **Agregación**

   Consolidar resultados por agente, equipo, cola y período.
6. **Evaluación ponderada**

   Ejecutar modelos de ranking vigentes.
7. **Publicación**

   Habilitar los resultados para los dashboards y exportaciones.

### **Reglas de procesamiento**

- Los cálculos deberán ejecutarse mediante Jobs.
- Los resultados deberán ser idempotentes.
- Se deberá permitir reprocesamiento de períodos.
- Las modificaciones de registros históricos deberán invalidar las agregaciones afectadas.
- Se deberá establecer una ventana de conciliación para datos tardíos.
- Los procesos no deberán bloquear la operación telefónica.
- Los dashboards deberán consultar las agregaciones en lugar de reconstruir los cálculos en cada petición.

## **7.5. Rendimiento y optimización**

Se recomienda:

- Índices compuestos por fecha y empleado.
- Índices para `agent_login_id`, `employee_id`, `csq_name` y `call_type`.
- Particionamiento temporal de tablas analíticas de alto volumen cuando las mediciones lo justifiquen.
- Agregaciones materializadas cuando aporten una ventaja demostrable.
- Consultas agrupadas y paginadas.
- Caché para indicadores ejecutivos.
- Procesamiento asíncrono de exportaciones.
- Evitar N+1 queries.
- Limitar el volumen de información que Livewire transporta al cliente.

# **8. Requisitos de interfaz y experiencia de usuario**

## **8.1. Principios de diseño**

El módulo deberá respetar la identidad visual de OPSIS y su concepto de Control Tower WFM.

Se aplicarán los siguientes criterios:

- Interfaz de inteligencia operativa.
- Jerarquía visual clara.
- Alta densidad de información sin saturación.
- Tarjetas KPI compactas.
- Tablas analíticas con buena legibilidad.
- Gráficos interactivos.
- Filtros persistentes.
- Indicadores de tendencia.
- Colores semánticos consistentes.
- Diseño adaptable a diferentes resoluciones.

## **8.2. Componentes visuales reutilizables**

Se deberán desarrollar componentes para:

| Componente              | Responsabilidad              |
| ----------------------- | ---------------------------- |
| `KpiCard`               | Presentación de indicadores. |
| `KpiComparison`         | Comparación de períodos.     |
| `AnalyticsChart`        | Visualización gráfica.       |
| `RankingTable`          | Clasificación de operadores. |
| `AgentProfile`          | Resumen individual.          |
| `StateTimeline`         | Línea de tiempo de estados.  |
| `QueuePerformanceTable` | Rendimiento por cola.        |
| `AnalyticsFilters`      | Filtros compartidos.         |
| `DataFreshness`         | Última actualización.        |
| `DataQualityIndicator`  | Estado de calidad de datos.  |
| `MetricDefinition`      | Explicación de fórmulas.     |

## **8.3. Estados de interfaz**

Todas las vistas deberán contemplar:

- Cargando.
- Sin resultados.
- Datos incompletos.
- Error de procesamiento.
- Sin permisos.
- Período inválido.
- Información desactualizada.
- Procesamiento pendiente.

Los estados no deberán confundirse con valores numéricos reales.

## **8.4. Exportaciones**

Se contemplan:

- CSV.
- Excel.
- PDF.

Las exportaciones deberán respetar los filtros y permisos de la consulta original.

Los informes deberán incluir:

- Nombre del informe.
- Fecha de generación.
- Período evaluado.
- Filtros aplicados.
- Indicadores y definiciones.
- Fuente de información.
- Advertencias de calidad de datos.

# **9. Requisitos no funcionales**

| ID      | Requisito      | Descripción                                                   |
| ------- | -------------- | ------------------------------------------------------------- |
| RNF-001 | Seguridad      | Control de acceso mediante RBAC.                              |
| RNF-002 | Integridad     | Los datos originales no se modifican.                         |
| RNF-003 | Trazabilidad   | Todo resultado debe poder rastrearse.                         |
| RNF-004 | Rendimiento    | Los dashboards consultan datos agregados.                     |
| RNF-005 | Escalabilidad  | Procesamiento preparado para crecimiento histórico.           |
| RNF-006 | Disponibilidad | Fallos de analítica no deben afectar la operación telefónica. |
| RNF-007 | Mantenibilidad | Lógica de indicadores centralizada.                           |
| RNF-008 | Auditabilidad  | Se conservan modelos y ejecuciones históricas.                |
| RNF-009 | Precisión      | Los cálculos deben tener reglas explícitas.                   |
| RNF-010 | Usabilidad     | Los indicadores incluyen definiciones y contexto.             |
| RNF-011 | Privacidad     | La información telefónica sensible tiene acceso restringido.  |
| RNF-012 | Recuperación   | Los procesos pueden reanudarse o reprocesarse.                |

### **9.1. Seguridad y privacidad**

Los campos `phone_number` y `ani` contienen información potencialmente sensible.

Por tanto:

- No deberán mostrarse en dashboards generales.
- Su acceso deberá limitarse a perfiles autorizados.
- Las exportaciones deberán aplicar controles adicionales.
- Los registros analíticos agregados deberán evitar exponer información innecesaria.
- Se deberá registrar la consulta de información detallada cuando corresponda.
- Los tiempos de retención deberán respetar las políticas institucionales.

### **9.2. Rendimiento objetivo**

Como objetivos iniciales de aceptación, sujetos a validación mediante pruebas de carga:

| Operación                    | Objetivo                         |
| ---------------------------- | -------------------------------- |
| Carga de dashboard ejecutivo | Menos de 3 segundos              |
| Consulta de ranking paginado | Menos de 3 segundos              |
| Consulta individual          | Menos de 3 segundos              |
| Consulta histórica agregada  | Menos de 5 segundos              |
| Procesamiento diario         | Sin afectar servicios operativos |
| Exportación extensa          | Ejecución asíncrona              |

Los objetivos se medirán con volúmenes representativos de producción y concurrencia definida.

# **10. Reglas de negocio**

Estas reglas son obligatorias para garantizar consistencia entre las diferentes vistas.

| ID     | Regla                                                                                                    |
| ------ | -------------------------------------------------------------------------------------------------------- |
| RN-001 | Un empleado se identifica mediante su relación con `employee_id`.                                        |
| RN-002 | Una sesión se reconstruye utilizando `agent_login_id` y las transiciones temporales.                     |
| RN-003 | Las duraciones deben expresarse en una unidad interna uniforme: segundos.                                |
| RN-004 | Las llamadas atendidas se identifican mediante `call_type = Answered`, sujeto a validación del catálogo. |
| RN-005 | El AHT solo considera interacciones elegibles y atendidas.                                               |
| RN-006 | Los indicadores porcentuales no deben dividir entre cero.                                                |
| RN-007 | Los períodos se interpretan usando la zona horaria institucional configurada.                            |
| RN-008 | Los datos incompletos deben identificarse y no ocultarse.                                                |
| RN-009 | Los rankings utilizan modelos de evaluación versionados.                                                 |
| RN-010 | Los rankings históricos no cambian por modificaciones posteriores del modelo.                            |
| RN-011 | La asignación organizacional se resuelve según la fecha evaluada.                                        |
| RN-012 | Los cálculos deben evitar duplicidad temporal y de interacciones.                                        |
| RN-013 | Las llamadas de distintas CSQ se agrupan según las reglas de atribución establecidas.                    |
| RN-014 | Los operadores sin muestra suficiente no participan en el ranking.                                       |
| RN-015 | Los resultados agregados deben conservar su trazabilidad.                                                |

## **10.1. Reglas especiales de atribución**

Se deberá definir cómo tratar:

- Transferencias.
- Llamadas con múltiples agentes.
- Conferencias.
- Consultas internas.
- Llamadas sin agente.
- Interacciones con duración cero.
- Llamadas que cruzan la medianoche.
- Llamadas que cambian de cola.
- Múltiples registros asociados a una misma interacción.

No se deberá asumir que cada fila representa una llamada única de negocio hasta confirmar que el identificador disponible permite esa deduplicación.

## **10.2. Reglas para el ranking**

El ranking deberá cumplir estas condiciones:

1. Los indicadores deben pertenecer al mismo período.
2. Los indicadores deben tener datos suficientes.
3. Las ponderaciones deben sumar 100%.
4. Las metas deben ser aplicables a la operación evaluada.
5. Los operadores deben cumplir los mínimos de participación.
6. Los valores extremos deben tratarse mediante reglas explícitas.
7. Las puntuaciones deben poder reproducirse.
8. La posición debe calcularse sobre una población comparable.
9. Las diferencias entre modelos deben quedar documentadas.
10. La clasificación no deberá presentar precisión artificial cuando falten indicadores.

Cuando un indicador no esté disponible, el modelo deberá definir expresamente si excluye al operador, utiliza una redistribución autorizada de pesos o declara la evaluación como incompleta. Nunca deberá redistribuir ponderaciones silenciosamente.

# **11. Plan de desarrollo — Metodología RUP**

Se propone desarrollar el producto siguiendo las cuatro fases de RUP: Inicio, Elaboración, Construcción y Transición.

## **11.1. Fase I — Inicio (Inception)**

**Objetivo:** establecer la visión, alcance, actores y viabilidad.

Actividades:

- Identificación de necesidades operativas.
- Inventario de fuentes de datos.
- Identificación de actores.
- Definición de objetivos.
- Delimitación del alcance.
- Identificación de riesgos.
- Definición de casos de uso principales.

Entregables:

- Documento de visión.
- PRD.
- Catálogo inicial de indicadores.
- Mapa de actores.
- Registro inicial de riesgos.

## **11.2. Fase II — Elaboración (Elaboration)**

**Objetivo:** definir y validar la arquitectura y los principales riesgos técnicos.

Actividades:

1. Auditoría de tablas originales.
2. Identificación de catálogos de estados.
3. Validación de `duration`.
4. Validación de `call_type`.
5. Reconstrucción de sesiones de prueba.
6. Definición de fórmulas.
7. Diseño de persistencia analítica.
8. Diseño de la arquitectura modular.
9. Diseño de permisos.
10. Prototipado de dashboards.
11. Pruebas de rendimiento iniciales.

Entregables:

- Diccionario de datos definitivo.
- Modelo de dominio.
- Modelo entidad-relación.
- Documento de arquitectura.
- Contrato de indicadores.
- Prototipos de interfaz.
- Prueba de concepto del motor analítico.



Hito E1

&#x20;Validación de que las dos fuentes permiten reconstruir correctamente los principales indicadores de tiempo, llamadas y productividad.



## **11.3. Fase III — Construcción (Construction)**

**Objetivo:** implementar los módulos y sus pruebas.

| Iteración | Funcionalidades                                      | Resultado              |
| --------- | ---------------------------------------------------- | ---------------------- |
| Sprint 1  | Estructura AnalyticsModule, contratos y persistencia | Base técnica           |
| Sprint 2  | Normalización y reconstrucción de sesiones           | Motor temporal         |
| Sprint 3  | Métricas de estados y conexiones                     | State Analytics        |
| Sprint 4  | Métricas de llamadas y colas                         | Call & Queue Analytics |
| Sprint 5  | Agregaciones por agente y coordinación               | Agent Analytics        |
| Sprint 6  | Dashboard ejecutivo                                  | Executive BI           |
| Sprint 7  | Ranking y normalización                              | Performance Ranking    |
| Sprint 8  | Configuración de modelos e histórico                 | Ranking Administration |
| Sprint 9  | Análisis temporal y exportaciones                    | Temporal BI            |
| Sprint 10 | Calidad de datos, auditoría y optimización           | Release Candidate      |

Los sprints son una planificación de referencia y deberán ajustarse a la capacidad real de desarrollo y resultados de la elaboración.

## **11.4. Fase IV — Transición (Transition)**

**Objetivo:** poner el módulo en producción y validar su funcionamiento con usuarios reales.

Actividades:

- Migración de estructuras.
- Procesamiento del histórico.
- Conciliación con reportes de Cisco.
- Pruebas de aceptación.
- Validación de resultados con supervisores.
- Capacitación.
- Documentación operativa.
- Liberación progresiva.
- Monitoreo posterior.

Entregables:

- Versión de producción.
- Manual de usuario.
- Manual de administración.
- Informe de validación.
- Registro de incidencias.
- Plan de mantenimiento.

# **12. Casos de uso principales**

Se establecen los siguientes casos de uso para la especificación funcional.

| ID     | Caso de uso                         | Actor principal    |
| ------ | ----------------------------------- | ------------------ |
| UC-001 | Consultar dashboard ejecutivo       | Dirección          |
| UC-002 | Comparar períodos operativos        | Dirección          |
| UC-003 | Consultar rendimiento de operadores | Coordinador        |
| UC-004 | Consultar detalle de un operador    | Supervisor         |
| UC-005 | Analizar distribución de estados    | Supervisor         |
| UC-006 | Consultar historial de conexiones   | Supervisor         |
| UC-007 | Consultar rendimiento de colas      | Supervisor         |
| UC-008 | Analizar AHT por CSQ                | Coordinador        |
| UC-009 | Consultar análisis temporal         | Analista WFM       |
| UC-010 | Consultar ranking individual        | Coordinador        |
| UC-011 | Consultar ranking de equipos        | Dirección          |
| UC-012 | Consultar desglose de puntuación    | Supervisor         |
| UC-013 | Crear modelo de ranking             | Administrador BI   |
| UC-014 | Modificar versión de ranking        | Administrador BI   |
| UC-015 | Consultar histórico de rankings     | Administrador BI   |
| UC-016 | Consultar calidad de datos          | Administrador BI   |
| UC-017 | Ejecutar reprocesamiento            | Administrador BI   |
| UC-018 | Exportar informes                   | Usuario autorizado |

## **12.1. Caso de uso detallado UC-010: Consultar ranking individual**

**Actor:** Coordinador.

**Precondiciones:**

- El usuario tiene permiso para consultar rankings.
- Existe un modelo activo aplicable.
- Los datos del período han sido procesados.

**Flujo principal:**

1. El usuario accede a Ranking y desempeño.
2. Selecciona el período.
3. Selecciona la operación.
4. Selecciona una coordinación o el ranking general.
5. El sistema valida la disponibilidad de resultados.
6. El sistema recupera la ejecución correspondiente.
7. Se presenta la clasificación.
8. El usuario selecciona un operador.
9. El sistema muestra el desglose de puntuación.
10. El usuario puede comparar con otro período.

**Flujos alternativos:**

- No existe procesamiento para el período: se informa que los datos están pendientes.
- El operador no cumple los umbrales: se presenta como muestra insuficiente.
- El modelo no está vigente: se informa que no existe un modelo aplicable.
- Hay datos incompletos: se muestra una advertencia de calidad.

**Postcondiciones:**

- Se registra la consulta cuando corresponda a las políticas de auditoría.
- No se modifican datos ni resultados publicados.

# **13. Estrategia de pruebas y validación**

El módulo deberá tener pruebas en diferentes niveles.

## **13.1. Pruebas unitarias**

Se deberán validar:

- Cálculo de AHT.
- Cálculo de ocupación.
- Cálculo de utilización.
- Cálculo de disponibilidad.
- Normalización de indicadores.
- Cálculo de puntuación ponderada.
- Aplicación de metas.
- Cálculo de consistencia.
- Reglas de participación en rankings.
- Manejo de valores nulos y cero.

## **13.2. Pruebas de integración**

Se validará:

- Lectura de las fuentes originales.
- Relaciones entre empleado y agente.
- Reconstrucción de sesiones.
- Procesamiento de llamadas.
- Persistencia de agregaciones.
- Reprocesamiento de períodos.
- Integración con RBAC.
- Consulta de datos históricos.

## **13.3. Pruebas de conciliación**

Los resultados se compararán contra:

- Reportes originales de Cisco.
- Reportes de CUIC disponibles.
- Registros de Finesse.
- Cálculos manuales sobre muestras controladas.

La conciliación deberá documentar diferencias esperadas, tolerancias y causas identificadas.

## **13.4. Escenarios críticos**

| Escenario                            | Resultado esperado                                 |
| ------------------------------------ | -------------------------------------------------- |
| Agente con una sesión completa       | Duración correctamente reconstruida.               |
| Agente con sesión incompleta         | Advertencia y regla de cierre controlado.          |
| Llamada sin duración                 | No participa en métricas de duración.              |
| Llamada sin CSQ                      | Se clasifica como no identificada.                 |
| Dos transiciones con mismo timestamp | Se aplica regla determinística de ordenamiento.    |
| Operador cambia de coordinación      | Se respeta su asignación histórica.                |
| Llamada cruza medianoche             | Se atribuye temporalmente según la regla definida. |
| Reprocesamiento del mismo día        | No genera duplicaciones.                           |
| Modelo de ranking modificado         | No altera resultados históricos publicados.        |
| Indicador sin muestra                | Se marca como no evaluable.                        |

## **13.5. Pruebas de aceptación del producto**

El producto podrá considerarse funcionalmente aceptado cuando:

- Los indicadores centrales estén conciliados con muestras verificables.
- Los dashboards respondan correctamente a los filtros.
- Se puedan consultar operadores, equipos y colas.
- El motor de ranking produzca resultados reproducibles.
- Los modelos de evaluación puedan configurarse.
- Se conserve el histórico de resultados.
- Las exportaciones respeten los filtros y permisos.
- Los procesos puedan reprocesarse sin duplicar datos.
- Los usuarios autorizados puedan utilizar las funcionalidades sin depender de consultas SQL manuales.

# **14. Indicadores de éxito del producto**

El éxito del módulo no se medirá únicamente por la cantidad de gráficos implementados.

Se propone evaluar:

| Indicador de éxito | Objetivo                                              |
| ------------------ | ----------------------------------------------------- |
| Cobertura de KPI   | Todos los indicadores de primera versión disponibles. |
| Conciliación       | Resultados verificables contra fuentes originales.    |
| Trazabilidad       | Indicadores con posibilidad de identificar su origen. |
| Automatización     | Reducción de cálculos manuales.                       |
| Rendimiento        | Cumplimiento de objetivos de respuesta.               |
| Adopción           | Uso periódico por coordinadores y supervisores.       |
| Confiabilidad      | Ausencia de duplicaciones en reprocesamientos.        |
| Ranking            | Evaluaciones reproducibles y explicables.             |

Las metas cuantitativas definitivas deberán establecerse después de medir la línea base de la operación.

# **15. Riesgos y decisiones pendientes**

Esta sección es especialmente importante porque condiciona la precisión del producto.

| ID    | Riesgo o incertidumbre                                  | Impacto | Acción                                  |
| ----- | ------------------------------------------------------- | ------- | --------------------------------------- |
| R-001 | Duración Cisco no coincide con intervalos reconstruidos | Alto    | Conciliar muestras.                     |
| R-002 | Ambigüedad en el significado de estados                 | Alto    | Documentar catálogo.                    |
| R-003 | Llamadas transferidas pueden generar duplicaciones      | Alto    | Validar identificadores.                |
| R-004 | Falta de atribución temporal por CSQ                    | Alto    | Establecer modelo de atribución.        |
| R-005 | Ausencia de horarios planificados                       | Medio   | Posponer adherencia.                    |
| R-006 | Cambios históricos de coordinación                      | Medio   | Integrar historial organizacional.      |
| R-007 | Datos incompletos de desconexión                        | Alto    | Definir reglas de inferencia.           |
| R-008 | Ranking injusto entre operaciones diferentes            | Alto    | Modelos independientes.                 |
| R-009 | AHT artificialmente bajo                                | Alto    | Definir límites y controles de calidad. |
| R-010 | Crecimiento del volumen histórico                       | Medio   | Optimización y particionamiento.        |

## **15.1. Decisiones técnicas y funcionales pendientes**

Antes de cerrar la fase de elaboración debemos confirmar:

1. Unidad de medida de `duration`, `total_duration`, `talk_time`, `hold_time` y `work_time`.
2. Si los tiempos de los estados representan duraciones de intervalos o duraciones reportadas por Cisco.
3. Si `agent_login_id` identifica de forma única una sesión.
4. Si existen identificadores de interacción adicionales en la tabla de llamadas.
5. Cómo se registran transferencias y llamadas atendidas por múltiples agentes.
6. Si los estados Talking, Hold y Work son mutuamente excluyentes.
7. Si el evento Logged Out contiene una duración o representa solamente una transición.
8. Si `call_type` identifica correctamente los tres tipos y si existen otros.
9. Cómo se relacionan los operadores con las coordinaciones históricas.
10. Qué período histórico estará disponible para el procesamiento inicial.

# **16. Alcance por versiones**

Para evitar que el módulo crezca indefinidamente, recomiendo establecer versiones funcionales.

**Versión 1.0 — Core BI**

Prioridad alta

- Procesamiento de las dos fuentes.
- Reconstrucción de sesiones.
- Ocupación, utilización y disponibilidad.
- AHT y métricas de llamadas.
- Rendimiento de agentes y colas.
- Dashboard ejecutivo.
- Ranking ponderado.
- Configuración de modelos.
- Exportaciones básicas.

**Versión 1.1 — Advanced Analytics**

Evolución

- Análisis intradía avanzado.
- Mapas de calor.
- Comparaciones históricas.
- Detección de anomalías.
- Alertas de rendimiento.
- Análisis avanzado por skill.
- Ranking de coordinaciones.

**Versión 2.0 — Workforce Intelligence**

Futuro

- Integración de horarios planificados.
- Adherencia.
- Service Level.
- ASA.
- Integración de evaluaciones QA.
- CSAT.
- FCR.
- Pronósticos de demanda.
- Indicadores de dimensionamiento.
- Modelos predictivos.

# **17. Definición de terminado (Definition of Done)**

Una funcionalidad no se considerará terminada únicamente porque su vista esté implementada.

Deberá cumplir con los siguientes criterios:

- Tiene requerimiento funcional documentado.
- Tiene fórmula o regla de negocio definida.
- Tiene Action o Query correspondiente.
- Respeta la arquitectura modular.
- Cuenta con pruebas unitarias.
- Cuenta con pruebas de integración cuando corresponde.
- Utiliza consultas optimizadas.
- Respeta los permisos RBAC.
- Contempla estados vacíos y errores.
- Presenta información verificable.
- Tiene trazabilidad hacia los datos originales.
- Incluye documentación técnica y funcional.
- Ha superado las pruebas de aceptación.

# **18. Recomendación de ejecución: siguiente etapa RUP**

Considero que el alcance funcional del producto está suficientemente definido para iniciar la elaboración técnica, pero todavía no debemos pasar directamente a construir todos los dashboards.

La prioridad es validar el motor de datos, especialmente porque de él dependerán la ocupación, utilización y el ranking.

Propongo este orden de trabajo:

**Roadmap inmediato**

1. **Auditoría de datos**

   Examinar valores reales, unidades, relaciones, duplicaciones y períodos disponibles.

   Primero
2. **Especificación matemática**

   Cerrar las fórmulas, reglas temporales, normalización y atribución de llamadas.
3. **Diseño de arquitectura**

   Definir entidades, tablas analíticas, Jobs, Actions, Queries y contratos.
4. **Prueba de concepto**

   Procesar una muestra real de agentes y verificar los resultados contra Cisco.
5. **Construcción del Core BI**

   Implementar primero estados, conexiones, llamadas y agregaciones.
6. **Dashboards y Ranking**

   Construir las interfaces sobre una capa analítica ya validada.

## **19. Decisión de producto recomendada**

Hay una decisión arquitectónica que considero importante: **AnalyticsModule debe ser propietario de las definiciones de los indicadores, pero no de los datos operativos originales.**

ConnectModule seguirá siendo responsable de la integración y persistencia de la información procedente de Cisco. AnalyticsModule será responsable de interpretarla, procesarla y convertirla en información de negocio.

Esto mantiene una separación clara:

| Contexto          | Responsabilidad                                   |
| ----------------- | ------------------------------------------------- |
| ConnectModule     | Integración con Cisco y datos originales.         |
| Identity / People | Identidad y relación con empleados.               |
| Organization      | Estructura organizacional e historial de equipos. |
| AnalyticsModule   | Métricas, agregaciones, BI y rankings.            |
| WorkforcePlanning | Uso futuro de indicadores para planificación.     |
| Quality           | Integración futura de evaluaciones QA.            |

De esta manera, el BI podrá evolucionar sin acoplar su lógica a la infraestructura telefónica y podrá incorporar posteriormente otras fuentes de información.

**Resultado esperado:** una plataforma de inteligencia operativa para el Centro de Contactos 199, capaz de medir, comparar, explicar y monitorear el rendimiento de agentes, coordinaciones y colas, utilizando datos históricos verificables y modelos de evaluación configurables.

**Siguiente entregable recomendado:** el documento de arquitectura técnica (TAD) y el modelo entidad-relación (ERD) del AnalyticsModule, derivados de este PRD. Estos documentos permitirán convertir los requisitos en migraciones PostgreSQL, contratos, Actions, Queries y tareas de implementación concretas.