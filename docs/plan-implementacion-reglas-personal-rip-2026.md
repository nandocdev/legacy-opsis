# Plan de Implementación: Reglas de Personal (RIP CSS 2026)

> **Fuentes normativas:** [LEY462.md](file:///home/nandocdev/Dev/work/legacy-opsis/docs/LEY462.md) · [Reglamento-Interno-de-Personal-2026.md](file:///home/nandocdev/Dev/work/legacy-opsis/docs/Reglamento-Interno-de-Personal-2026.md) (Resolución No. 58,568-2026-J.D., Gaceta Oficial 30510 de 2026).  
> **Contexto técnico:** Monolito modular Laravel (`legacy-opsis`) sobre PostgreSQL + Livewire + FluxUI (`PersonnelModule`, `WfmModule`, `WorkflowsModule`, `OrganizationModule`, `AuditModule`, `CommunicationsModule`, `ReportingModule`, `CoreModule`).

---

## 1. Mapa de Reglas Aplicables al Sistema

| Dominio | Reglas Clave Extraídas | Artículos RIP 2026 | Módulos Impactados |
| :--- | :--- | :--- | :--- |
| **Asistencia, Pausas y Tardanzas** | Registro personal obligatorio (entrada/salida/almuerzo ≤ 45 min); máx. 3 tardanzas justificables/mes por jefe; 4.ª tardanza pasa directo a reporte; compensación al final de jornada o descuento; reporte mensual primeros 5 días del mes siguiente. | Arts. 6–12, 22.3, Cuadro #2–#3 | `WfmModule`, `OperationsModule`, `ReportingModule` |
| **Ausencias y Umbrales Críticos** | Aviso dentro de las primeras 2 h; incapacidad ≤ 2 días hábiles post-reincorporación (obligatoria siempre en lunes, viernes, previo/posterior a libre, feriado o quincena); > 3 días consecutivos injustificados o > 4 lunes/viernes en 12 meses = abandono/destitución directa. | Arts. 13–16, 136.1–2, Cuadro #4–#9 | `WfmModule`, `PersonnelModule`, `AuditModule` |
| **Permisos y Licencias** | Fondo enfermedad no profesional (1 día / 24 días calendario trabajados, tope 15/año); duelo (5/3/1 días hábiles); matrimonio (5 días hábiles, 15 días aviso); paternidad (3 días hábiles); permiso jefe (8 h cada 4 meses); gremial (5 días aviso + constancia retorno); licencias (30 días aviso previo; extraordinaria 30 días tras agotar vacaciones/compensatorio). | Arts. 14, 17–20, 53–65 | `WfmModule`, `WorkflowsModule`, `CommunicationsModule` |
| **Vacaciones y Continuidad** | 30 días tras 11 meses continuos (1 por cada 11 servidos); máx. acumulación 2 meses; inicio en día hábil; resolución día 1 o 16; aviso ≥ 30 días (posposición jefe ≥ 15 días hábiles, máx. 3 meses); fraccionamiento ≥ 7 días; suspensión de continuidad por ausencias no cubiertas; liquidación ≤ 30 días al retiro. | Arts. 42–47 | `WfmModule`, `PersonnelModule`, `WorkflowsModule` |
| **Tiempo Extraordinario y Viáticos** | Autorización previa escrita obligatoria; tope diario < jornada regular; tope pago 25% salario mensual (50% excepcional DG); tarifas administrativas (B/.5.50 ≤ B/.1,000; B/.6.00 > B/.1,000); viáticos sobretiempo (B/.4.00 comida + hasta B/.10.00 transporte); compensatorio expira en año fiscal (último trimestre hasta Q1 siguiente); reclamo prescribe en 1 año. | Arts. 96–104 | `WfmModule`, `WorkflowsModule`, `ReportingModule` |
| **Ciclo de Vida y Movimientos** | Nombramientos (permanente, eventual, interino, definido ≤ 1 año, libre nombramiento); rotaciones (6 meses, prórroga máx. 1 año, aviso 5 días hábiles); traslados (evaluación RRHH ≤ 30 días, nunca disciplinario); renuncia (aviso 15 días hábiles, silencio positivo a los 15 días). | Arts. 35–41, 48–52, 66–67 | `PersonnelModule`, `OrganizationModule`, `WorkflowsModule` |
| **Nepotismo y Conflicto de Interés** | Declaración jurada de parentesco obligatoria al ingreso y ante vínculo sobreviniente (3.º consanguinidad / 2.º afinidad); bloqueo de asignación en misma sección/unidad o relación de supervisión/fiscalización; declaración de impedimento en trámites/aprobaciones; omisión/falsedad = destitución directa. | Arts. 22.29, 105–112, 136.17–18, 136.27 | `PersonnelModule`, `WorkflowsModule`, `AuditModule` |
| **Capacitación y Desempeño** | Inducción obligatoria + funciones por escrito; mínimo 40 h/año de capacitación certificadas por jefe antes de fin de año; entrega de constancia ≤ 1 mes; permanencia obligatoria 2x duración patrocinada; evaluaciones (ordinaria anual mín. 3 meses, especial prueba, extraordinaria 6 meses); 2 insatisfactorias seguidas = destitución directa. | Arts. 21.2, 22.36, 68–74, 78–87, 136.25–26 | `PersonnelModule`, `WorkflowsModule`, `ReportingModule` |
| **Régimen Disciplinario y JATS** | Escala (verbal privada sin expediente, escrita ≤ 15 días hábiles, suspensión, destitución); reincidencia en 3 años; prescripción a los 12 meses; separación provisional ≤ 30 días hábiles; Junta Asesora Técnica de la Salud (5 miembros, 15 días designación, 6+2 meses, quórum 3/3). | Arts. 113–153, Cuadro #1–#55 | `PersonnelModule`, `WorkflowsModule`, `AuditModule`, `CoreModule` |

---

## 2. Plan de Implementación por Fases (Entregas de Valor)

Cada fase está diseñada como un incremento desplegable a producción que resuelve un bloque completo de cumplimiento normativo sin depender de fases posteriores para generar valor operativo.

---

### Fase 1: Fundaciones Normativas, Catálogos y Control de Jornada / Tardanzas
**Objetivo de valor:** Eliminar el control manual de tardanzas, pausas y ausencias críticas, dando visibilidad inmediata a jefaturas y RRHH sobre incumplimientos y topes mensuales.

- **Alcance técnico:**
  1. **Catálogo normativo de motivos y umbrales (`WfmModule`):**
     - Ampliar `AbsenceReasonCode` y `OperationalSetting` con reglas configurables: `max_lunch_minutes` (45), `early_notice_hours` (2), `medical_cert_deadline_business_days` (2), `max_justifiable_tardies_per_month` (3), `abandonment_consecutive_days` (3), `monday_friday_absence_limit_12m` (4).
  2. **Motor de Tardanzas y Compensación (`WfmModule`):**
     - Nuevo modelo/registro `AttendanceIncident` (tardanza, omisión de marcación, abandono parcial) vinculado a `Employee` y `WeeklyScheduleAssignment`.
     - Regla dura en Action de justificación: al alcanzar la **4.ª tardanza en el mes calendario**, bloquear la acción `justify` para el jefe inmediato y marcarla automáticamente como `unjustified_mandatory` (Art. 12).
     - Flujo de compensación al final de jornada para tardanzas justificadas (Art. 11) con marcado automático para descuento si no se compensa.
  3. **Alertas tempranas de ausencias críticas (`WfmModule` + `CommunicationsModule`):**
     - Job programado diario que detecta: (a) ausencia sin aviso en las primeras 2 h, (b) certificado médico vencido (> 2 días hábiles post-reincorporación o faltante en lunes/viernes/puente/quincena), (c) **3 días consecutivos** sin justificar (alerta crítica de abandono Art. 15/136.1), (d) **4+ ausencias en lunes/viernes** (o días adyacentes a libre en turnos rotativos) en ventana móvil de 12 meses (Art. 136.2).
  4. **Reporte Mensual Consolidado (Art. 10):**
     - Exportable (`ReportingModule`) generado automáticamente los primeros **5 días** de cada mes con detalle de inasistencias, tardanzas y sobretiempo por unidad ejecutora.

- **Entregable de valor:** Tablero operativo de asistencia/tardanzas con bloqueo automático de la 4.ª tardanza y reporte mensual listo para planilla/RRHH antes del día 5.

---

### Fase 2: Motor de Permisos, Licencias y Fondo de Enfermedad
**Objetivo de valor:** Automatizar la validación de requisitos, topes anuales, plazos de preaviso y adjuntos obligatorios en `LeaveRequest`, evitando aprobaciones fuera de norma.

- **Alcance técnico:**
  1. **Cálculo de Fondo de Enfermedad No Profesional (`PersonnelModule` / `WfmModule`):**
     - Ledger o saldo acumulativo por empleado: `+1 día por cada 24 días calendario trabajados`, tope `15 días/año` (Art. 55). Descuento automático al aprobar incapacidad común y alerta cuando se agote para exigir certificado médico obligatorio (Art. 16) o pase a subsidio.
  2. **Reglas por tipo de permiso/licencia en `LeaveRequestForm` y `CreateLeaveRequestAction`:**
     - **Duelo:** 5 / 3 / 1 días hábiles según grado de parentesco + recordatorio/bloqueo de entrega de certificado de defunción (≤ 15 días hábiles).
     - **Matrimonio:** máx. 1 vez por empleado, 5 días hábiles, validación de preaviso ≥ 15 días hábiles y carga de certificado al retorno.
     - **Paternidad:** 3 días hábiles + validación de vínculo/certificado de nacimiento.
     - **Permiso de jefe (Art. 18):** saldo cuatrimestral de **8 horas cada 4 meses** (no acumulable entre cuatrimestres).
     - **Permiso gremial (Art. 19):** preaviso ≥ 5 días hábiles, ruteo a Oficina de Asuntos Laborales / DG (`WorkflowsModule`) y exigencia de constancia de asistencia al retorno.
     - **Licencias con/sin sueldo (Arts. 53–65):** validación de preaviso de 30 días (con flag de excepción para DG); en **Licencia Extraordinaria** (Art. 65, hasta 30 días/año), validar que el servidor haya agotado vacaciones resueltas y tiempo compensatorio; en **Licencia por Tesis** (Art. 63, 30 días), programar recordatorio a 6 meses para entrega de título.
  3. **Citas médicas y citaciones (Arts. 17, 20):**
     - Registro de permiso por horas con carga obligatoria de constancia de asistencia al reincorporarse.

- **Entregable de valor:** Autogestión de permisos y licencias con validación normativa automática, control de saldos en tiempo real y trazabilidad documental.

---

### Fase 3: Gestión de Vacaciones, Continuidad Laboral y Liquidación
**Objetivo de valor:** Garantizar el devengo exacto de vacaciones, prevenir acumulaciones ilegales (> 2 meses) y automatizar la programación anual exigida a las jefaturas.

- **Alcance técnico:**
  1. **Motor de Devengo y Continuidad (`PersonnelModule` + `WfmModule`):**
     - Cálculo de antigüedad efectiva: 1 día de vacaciones por cada 11 trabajados (30 días por 11 meses continuos, Art. 42).
     - Suspensión automática del cómputo de continuidad ante ausencias injustificadas o licencias sin sueldo que excedan los límites del Art. 45 (15 días enfermedad común, 120 días riesgo profesional).
  2. **Reglas de Programación y Fraccionamiento (`WfmModule`):**
     - Validaciones en `VacationRequest`: inicio en **día hábil** (Art. 44); fecha de inicio/resolución alineada a día **1 o 16** del mes para planilla (Art. 43.4); fraccionamiento mínimo de **7 días** con conteo correcto de fines de semana (Art. 43.6).
     - Alertas de tope de acumulación: advertencia al superar 45 días y bloqueo/escalado a DG al acercarse a **2 meses** (60 días, Art. 43.3).
     - Flujo de preaviso (≥ 30 días al empleado, Art. 44) y posposición por jefatura (aviso escrito ≥ 15 días hábiles antes, reprogramación obligatoria ≤ 3 meses, Art. 43.5).
  3. **Interrupción por hospitalización y Retiro:**
     - Acción para suspender vacaciones y transferir días a fondo de enfermedad si se notifica hospitalización dentro de los **5 días** siguientes (Art. 43.7).
     - Cálculo automático de vacaciones vencidas y proporcionales al registrar terminación/renuncia, con SLA de pago ≤ **30 días** (Art. 47).

- **Entregable de valor:** Programador anual de vacaciones sin errores de planilla ni pasivos ocultos por acumulación excesiva.

---

### Fase 4: Tiempo Extraordinario, Compensatorio y Viáticos
**Objetivo de valor:** Eliminar pagos improcedentes de horas extras, controlar topes presupuestarios (25% / 50%) y evitar la pérdida de tiempo compensatorio por vencimiento fiscal.

- **Alcance técnico:**
  1. **Pre-autorización y Topes (`WfmModule` + `WorkflowsModule`):**
     - `OvertimeRequest` obligatorio **antes** de ejecutar el turno/hora extra (Art. 96, 98). Bloqueo de registro/pago si no existe autorización previa aprobada.
     - Validación de tope diario: horas extras del día `<` duración de la jornada regular (Art. 96).
     - Validación de tope salarial mensual: cálculo proyectado ≤ **25% del sueldo regular** (aprobación jefe/superior); entre > 25% y **50%** requiere escalado automático al Director General en `WorkflowsModule` (Art. 97.3–4).
  2. **Liquidación por Tarifa y Viáticos (`WfmModule` + `ReportingModule`):**
     - Aplicación automática de tarifa administrativa según salario base (`≤ B/.1,000 → B/.5.50/h`; `> B/.1,000 → B/.6.00/h`, Art. 99).
     - Cálculo de viático por sobretiempo administrativo (Art. 103): **B/.4.00** alimentación + transporte hasta **B/.10.00**, excluyendo automáticamente cargos de libre nombramiento/remoción y personal de salud.
  3. **Bolsa de Tiempo Compensatorio y Prescripción:**
     - Saldo `CompensatoryBalance` con fecha de expiración al cierre del **año fiscal**; excepción automática para lo generado en Q4, con vencimiento al final de **Q1 del año siguiente** (Art. 100).
     - Bloqueo de reclamos de pago de horas extras con más de **1 año** desde su generación (Art. 98).

- **Entregable de valor:** Control presupuestario estricto de horas extras y viáticos, con conciliación directa contra marcaciones reales.

---

### Fase 5: Ciclo de Vida, Movimientos, Conflicto de Interés y Nepotismo
**Objetivo de valor:** Blindar la integridad organizacional mediante control automático de nepotismo, impedimentos en flujos de aprobación y trazabilidad de nombramientos/movimientos.

- **Alcance técnico:**
  1. **Tipificación de Nombramientos y Estabilidad (`PersonnelModule`):**
     - Campo/catálogo `appointment_type` (`permanent`, `eventual`, `interino`, `fixed_term`, `free_appointment`) con validaciones: contrato definido ≤ 1 año (Art. 40); licencia sin sueldo automática en cargo base si pasa a libre nombramiento (Art. 41/61).
     - Seguimiento de exámenes médicos: preocupacional al ingreso, aptitud laboral ≤ **6 meses** post-ingreso y renovación anual (Arts. 22.37–38, 28.10).
  2. **Rotaciones, Traslados y Renuncias (`PersonnelModule` + `WorkflowsModule`):**
     - `EmployeeMovement` para rotaciones (aviso ≥ 5 días hábiles, duración ≤ 6 meses + prórroga máx. 6 meses = 1 año total; alerta automática al mes 11 para formalizar traslado o retornar, Art. 49) y traslados (SLA evaluación RRHH ≤ 30 días, Art. 48).
     - Flujo de renuncia con contador de **15 días hábiles** y notificación/aplicación de aceptación tácita si vence el plazo sin respuesta (Art. 52).
  3. **Grafo de Parentesco, Nepotismo e Impedimentos (`PersonnelModule` + `WorkflowsModule`):**
     - Módulo/subentidad `KinshipDeclaration` (declaración jurada digital al ingreso y actualización por evento sobreviniente) registrando cónyuge/unión libre y parientes hasta 4.º grado de consanguinidad / 2.º de afinidad.
     - **Validación en tiempo real:** al asignar `TeamMember`, `Department`, `Position` o `Supervisor`, verificar que no existan parientes dentro del **3.er grado de consanguinidad / 2.º de afinidad** en la misma unidad o en unidades con relación de control/fiscalización (Arts. 108–109).
     - **Impedimento en `WorkflowsModule`:** si un aprobador tiene vínculo con el solicitante (hasta 4.º/2.º según Art. 22.29 / Art. 107), ocultar/bloquear aprobación y reasignar automáticamente al siguiente nivel o delegado.

- **Entregable de valor:** Prevención automatizada de nepotismo y conflictos de interés en contrataciones, traslados y aprobaciones.

---

### Fase 6: Capacitación (40 h/año), Inducción y Evaluación del Desempeño
**Objetivo de valor:** Asegurar el cumplimiento anual de las 40 horas de capacitación, controlar compromisos de permanencia por becas y detectar tempranamente el riesgo de destitución por desempeño.

- **Alcance técnico:**
  1. **Inducción y Horas de Capacitación (`PersonnelModule`):**
     - Checklist de onboarding obligatorio: inducción general + orientación específica + entrega firmada de descripción de funciones (Arts. 22.36, 79).
     - Registro `TrainingRecord` con acumulador anual por servidor hacia la meta de **40 horas/año** (Art. 86), alertas de cumplimiento al Q3/Q4 y certificación anual por el jefe inmediato (Art. 87).
     - Control de entrega de constancia ≤ **1 mes** post-actividad (Art. 84) y cálculo de **compromiso de permanencia (2x duración)** para formación patrocinada, bloqueando/alertando liquidación o renuncia con monto a reembolsar si no ha cumplido el plazo (Art. 85).
  2. **Evaluación del Desempeño (`PersonnelModule` / `QualityModule`):**
     - Ciclos `PerformanceEvaluation`: Ordinaria anual (requiere ≥ **3 meses** en el cargo, Art. 74), Especial (período de prueba) y Extraordinaria (6 meses por ascenso/nuevas funciones, Art. 72), diferenciando formularios Operativo y Supervisión (Art. 73).
     - Integración del % de cumplimiento de las 40 h de capacitación en la evaluación (Art. 86) y registro de constancia/enlace del diálogo evaluativo (Art. 70).
     - Regla de alerta crítica: **2 evaluaciones consecutivas no satisfactorias** disparan expediente automático para causal de destitución directa (Art. 136.25).

- **Entregable de valor:** Trazabilidad completa de desarrollo del talento, cumplimiento de 40 h/año y prevención de pasivos por formación patrocinada.

---

### Fase 7: Régimen Disciplinario, Expediente, Prescripción y JATS
**Objetivo de valor:** Digitalizar el debido proceso disciplinario con control estricto de plazos legales (15 días abreviado, 12 meses prescripción, 3 años reincidencia) y confidencialidad.

- **Alcance técnico:**
  1. **Catálogo del Cuadro de Sanciones (`PersonnelModule` / `AuditModule`):**
     - Parametrización de las **55 faltas** del Cuadro de Aplicación de Sanciones con su sanción base (verbal, escrita, suspensión 2–10 días, destitución directa) y escala de reincidencia.
  2. **Motor de Procesos Disciplinarios (`WorkflowsModule` + `PersonnelModule`):**
     - **Amonestación verbal:** registro opcional operativo/preventivo que **NO se incorpora al expediente personal** (Art. 120).
     - **Procedimiento abreviado (amonestación escrita):** cronómetro estricto de **15 días hábiles** (Art. 121), citación a descargos, escalado automático a RRHH si se detecta falta mayor (Art. 122).
     - **Procedimiento ordinario (suspensión / destitución):** instrucción por RRHH, acta de declaración de descargo, registro de agravantes (Art. 116), atenuantes (Art. 117) y eximentes (Art. 118), resolución motivada de DG y notificación.
     - **Motor de Prescripción y Reincidencia:** cálculo automático de **12 meses** desde la fecha de conocimiento formal (Art. 130) y consulta de reincidencia en ventana de **3 años** desde firmeza de sanción previa (Art. 129).
     - **Separación provisional:** control de tope de **30 días hábiles** en investigación administrativa con alerta de reintegro automático al día 30 (Art. 132).
  3. **Junta Asesora Técnica de la Salud — JATS (`WorkflowsModule`):**
     - Subflujo para personal de salud (ética/negligencia/incompetencia): cronómetro de **15 días hábiles** para designar 5 miembros (validando inexistencia de sanciones previas y parentesco 4.º/2.º contra el investigado, Arts. 139–142), vigencia **6 meses + 2 prórroga**, actas con quórum mínimo **3 votos** (Art. 149) e informe final.

- **Entregable de valor:** Gestión disciplinaria auditable, sin vencimientos de prescripción ni nulidades por vicios de procedimiento.

---

## 3. Consideraciones Transversales de Arquitectura y Seguridad

1. **Privacidad y RBAC (`CoreModule` + Policies):**
   - Los datos médicos (incapacidades, evaluaciones preocupacionales/anuales, adicciones), declaraciones de parentesco y expedientes disciplinarios en curso (Art. 21.12, 21.26) deben protegerse con permisos granulares dedicados y Policies estrictas en cada ruta y componente Livewire.
2. **Transaccionalidad y Concurrencia (`PostgreSQL`):**
   - Toda mutación de saldos (enfermedad, vacaciones, tiempo compensatorio, tope de 3 tardanzas) debe ejecutarse dentro de `DB::transaction()` con `lockForUpdate()` para evitar condiciones de carrera en aprobaciones concurrentes.
3. **Auditoría Inmutable (`AuditModule`):**
   - Registrar en `AuditLog` toda justificación de tardanza, excepción de preaviso por DG, cambio de vínculo de parentesco y transición de estado disciplinario (quién, cuándo, motivo y evidencia).
4. **Reglas Parametrizables:**
   - Centralizar plazos, topes y tarifas (`B/.5.50`, `B/.6.00`, `B/.4.00`, `B/.10.00`, `40 h`, `45 min`) en `OperationalSetting` o tablas de configuración versionadas por vigencia, evitando valores hardcodeados ante futuras actualizaciones de la Dirección General (Art. 99).
