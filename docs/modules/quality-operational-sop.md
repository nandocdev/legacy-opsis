# SOP Operacional — QualityModule (HorariosWFM / OPSIS)

## 1. Propósito y Alcance
Guía operativa estándar para la operación controlada de Calidad (QA) sobre el ciclo:
`Interacción → Evaluación → Hallazgo → Feedback / Coaching → Plan de Mejora → Seguimiento → Verificación → Calibración → Inteligencia`.

---

## 2. Guías por Rol

### 2.1 Evaluadores (`quality-evaluator`)
- **Selección Manual (`/quality/evaluaciones/crear`):**
  1. Filtrar por cola evaluable (`Manual`). Solo aparecen llamadas cerradas elegibles dentro de tu alcance y fuera de exclusiones.
  2. Hacer clic en **Evaluar** para reservar e iniciar la evaluación (`in_progress`, plazo `due_at`: 5 días calendario).
- **Muestreo Aleatorio (`/quality/evaluaciones/crear`):**
  1. En colas configuradas con estrategia `Aleatorio`, indicar la cantidad (o usar el pendiente por iniciar) y pulsar **Ejecutar muestreo aleatorio**.
  2. Si ocurre un conflicto concurrente o resultado parcial, revisar el resumen mostrado y continuar desde **Tus evaluaciones en progreso**.
- **Estación de Evaluación (`/quality/evaluaciones/{id}`):**
  1. Registrar respuestas (`Cumple`, `Parcial`, `No cumple`, `No aplica` cuando esté habilitado), comentarios/evidencias obligatorias y hallazgos críticos.
  2. Guardar borrador en cualquier momento o **Finalizar** para congelar el score y clasificación.

### 2.2 Supervisores (`quality-supervisor` / `supervisor`)
- **Bandeja y Recuperación (`/quality/evaluaciones`):**
  1. Usar los filtros `Pendientes de inicio` y `Vencidas` para identificar evaluaciones que requieren intervención.
  2. Si un evaluador no puede completar una evaluación activa (`pending` o `in_progress`), usar **Acciones → Reasignar** dentro de tu equipo (el plazo `due_at` original se conserva).
- **Coaching y Planes de Mejora (`/quality/coaching`):**
  1. Crear sesión de coaching desde evaluaciones completadas con hallazgos, definir compromisos con fecha límite y registrar seguimiento (`Seguimiento`).
  2. Para planes de mejora, diferenciar el **Seguimiento** (avance operacional) de la **Verificación** (evidencia formal de eficacia contra evaluación operativa completada).

### 2.3 Coordinadores (`quality-coordinator`) y Administradores (`quality-admin` / `admin`)
- **Configuración de Colas y Muestreo (`/quality/colas/criterios`):**
  1. Asignar únicamente formularios **publicados** y definir vigencia (`Vigente desde / hasta`).
  2. Seleccionar estrategia soportada (`Manual` o `Aleatorio`; `Estratificado` y `Por riesgo` permanecen bloqueadas).
  3. Mantener consistencia entre la estrategia de la cola y la meta de muestreo activa; configurar exclusiones estructuradas (agentes, subtipos de caso, teléfonos).
- **Panel e Inteligencia (`/quality/panel` y `/quality/inteligencia`):**
  1. Monitorear `Completadas`, `En progreso`, `Por iniciar`, `Disponibles`, `Sobrecumplimiento` y `Vencidas`.
  2. En **Inteligencia de Calidad**, validar siempre el tamaño de muestra (`n`) y limitaciones antes de tomar decisiones; las señales son apoyo a revisión humana y nunca disparan acciones automáticas.

### 2.4 Calibración (`/quality/calibraciones`)
1. Crear sesión sobre una evaluación operativa completada y asignar participantes.
2. Iniciar evaluación ciega; una vez completas las entregas, habilitar comparación, documentar discrepancias, acuerdos y recomendaciones.
3. Cerrar la sesión para congelar el resultado (`CalibrationResult` inmutable). La calibración nunca altera el score de la evaluación operativa original.

---

## 3. Reglas de Escalamiento y Soporte
- **Incidencia de datos (`CallRecord` sin `closed_at` / cola sin formulario):** Escalar a Coordinador QA / Administrador de Contact Center para verificar cierre de llamadas o publicación de formulario.
- **Evaluación vencida (`due_at` expirado):** El sistema no anula ni reasigna automáticamente; el Supervisor debe reasignar explícitamente o anular si corresponde.
- **Conflicto de estrategia contradictoria:** Revisar `/quality/colas/criterios` y alinear `QueueConfiguration` y `SamplingTarget` activo.
