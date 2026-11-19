# Plan de Implementación de Normativas Aplicables a legacy-opsis

## Visión General del Alineamiento

El proyecto legacy-opsis es una aplicación Laravel enterprise para gestión de fuerza de trabajo en centros de contacto, con arquitectura modular de 18 módulos, Livewire 4, Flux UI, Fortify, Spatie Permission y Horizon 5. Este plan alinea el sistema con el **Reglamento Interno de Personal de la Caja de Seguro Social (Gaceta Oficial 30510, 2026)** y la **Ley 462**, estructurando 8 áreas de implementación con entregables concretos.

---

## 1. Áreas de Implementación

### Área 1: Autenticación, Autorización y Gestión de Identidades

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 35-41** (Nombramientos y tipos) | Control de roles y estados de usuario | ✅ Implementado via Fortify + Spatie | - Mapear tipos de nombramiento (permanente, eventual, interino, tiempo definido) en el perfil de usuario<br>- Añadir campo `tipo_nombramiento` en modelo User<br>- Implementar validaciones de estabilidad laboral para cargos de libre nombramiento |
| **Art. 110** (Declaración de vínculos de parentesco) | Prevención de conflictos de interés | ⚠️ Pendiente | - Crear formulario de declaración jurada de parentesco<br>- Almacenar en modelo User o tabla `familiares`<br>- Validar que no haya superposición de roles en módulos con supervisión directa |
| **Art. 108-111** (Nepotismo) | Evitar que familiares trabajen en misma área de control | ⚠️ Pendiente | - Implementar validación en asignación de roles/permissions<br>- Al momento de asignar un usuario a un módulo/rol, verificar conflictos de parentesco declarados<br>- Flujo: usuario declara → sistema valida → previene asignación si hay conflicto |
| **Art. 21, numeral 26** (Derecho a privacidad y confidencialidad) | Acceso a expedientes y datos personales | ✅ Parcial | - Asegurar que los módulos de recursos humanos tengan gates de acceso basados en roles<br>- Implementar encriptación de datos sensibles en API responses<br>- Auditar quién consulta datos de RH |
| **Art. 37** (Nombramiento permanente y estabilidad) | Carrera del empleado en el sistema | ⚠️ Pendiente | - Añadir campo `tiene_estabilidad` en perfil de usuario<br>- Lógica para optar a licencia sin sueldo al asignarse a cargo de libre nombramiento |

### Área 2: Jornada Laboral, Asistencia y Registro de Tiempo

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 6-10** (Jornada, registro obligatorio) | Control de sesiones y actividad | ✅ Base técnica disponible | - Implementar sistema de "heartbeat" o keep-alive para registrar tiempo activo<br>- Logout automático después de jornada configurada<br>- Almacenar timestamp de entrada/salida en tabla `user_activity` |
| **Art. 8** (Registro de asistencia) | Control de punch-in/punch-out | ⚠️ Pendiente | - Crear componente Livewire para registro de entrada/salida y almuerzo<br>- Validar que registro sea personal y en tiempo real<br>- Enviar reportes mensuales a oficina de personal (via job/columna) |
| **Art. 9** (Periodo de alimentación) | Pausa de 45 min en jornadas extensas | ✅ Lógica existente | - Validar en configuración de turnos del WfmModule<br>- Permitir marcar período de descanso en dashboards |
| **Art. 11-12** (Tardanzas y justificación) | Llegada tardanza y justificación | ⚠️ Pendiente | - Añadir campo `tardanza` en bitácora de asistencia<br>- Lógica: 4+ tardanzas en mes = jefe no puede justificar<br>- Botón "justificar" que envía al jefe inmediato |
| **Art. 14-16** (Ausencias justificadas) | Licencia por enfermedad, duelo, congreso | ⚠️ Pendiente | - Implementar tipos de ausencia en sistema<br>- Workflow: solicitar → jefe aprueba → sistema descuenta/restablece<br>- Certificados médicos: subir PDF, validar fecha, plazo 2 días hábiles post-reincorporación |
| **Art. 15** (Abandono de puesto) | Más de 3 días consecutivos injustificados | ⚠️ Pendiente | - Alertar si ausencia > 72 horas sin registro<br>- Flujo: marcar como "abandono" → notificar a RH → proceso de destitución |
| **Art. 53-65** (Licencias con/ sin sueldo) | Gestión de permisos en sistema | ⚠️ Pendiente | - Crear tipos de licencia: enfermedad (15d/año), maternidad, estudios, extraordinaria<br>- Validar acumulación: 1 día por 24 trabajados (Art. 55)<br>- Flujo de aprobación Director General para licencias > 30 días |

### Área 3: Dashboards y KPIs de Cumplimiento

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 86** (40 horas anuales capacitación) | Medir y mostrar cumplimiento | ❌ Nueva funcionalidad | - Crear dashboard de capacitación por usuario<br>- Contador de horas acumuladas<br>- Alertas cuando usuario < 40h/año<br>- Vincular con evaluación de desempeño (Art. 87) |
| **Art. 38** (Exámenes médicos anuales) | Recordatorios y seguimiento | ⚠️ Pendiente | - Recordatorio automático cuando falta examen médico<br>- Estado: "pendiente", "vence en 30 días", "vencido"<br>- Impedir avanzar en ciertos módulos si vencido |
| **Art. 21 numeral 16** (Ambiente de trabajo seguro) | Indicadores de seguridad | ✅ Parte de WFMModule | - Dashboard de condiciones laborales<br>- Reportes de Riesgo Ocupacional<br>- SLA para reportes de peligro |

### Área 4: Prohibiciones y Conducta en el Sistema

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 23** (Prohibiciones múltiples) | Bloqueo de conductas indebidas | ⚠️ Pendiente | - Filtrar actividades sospechosas en logs<br>- Detectar: uso personal de sistema, horas extra no autorizadas<br>- Bloqueo temporal de cuenta por patrones sospechosos |
| **Art. 23 numeral 6-7** (Teléfono/internet personal) | Monitoreo de uso del sistema | ⚠️ Base logs | - Añadir metadata en logs: `es_actividad_laboral`<br>- Reportes mensuales de tiempo en pantalla vs tiempo inactivo<br>- Alertas cuando usuario > 50% tiempo en actividades no laborales |
| **Art. 23 numeral 8** (Alcohol/estupefacientes) | Política de pantalla limpia | ✅ Cultura organizacional | - Mensaje de bienvenida/alerta al login sobre política de sustancias<br>- No es técnico, pero relevante en handbook de usuario |
| **Art. 23 numeral 19** (Armas en instalaciones) | Control de activos | ✅ Security model | - Ya está en modelo de permisos: solo roles autorizados tienen acceso a ciertas funcionalidades |
| **Art. 23 numeral 28** (Acoso/ discriminación) | Cero tolerancia en sistema | ⚠️ Mecanismo de reporte | - Crear reporte anónimo de conducta indebida<br>- Flujo: reporte → Comisión Asesora Técnica de Salud (Art. 137)<br>- Vincular con módulo de QualityModule (evaluación calidad llamadas) |
| **Art. 23 numeral 33** (No presentar recertificación) | Validación de certificaciones | ⚠️ Pendiente | - Campo `certificacion_vence` en perfil profesional<br>- Alertas 30, 15, 7 días antes de vencimiento<br>- Impedir ciertas operaciones si vencido (solo roles de salud) |

### Área 5: Régimen Disciplinario y Auditoría

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 113-130** (Régimen disciplinario) | Auditoría y trazabilidad | ✅ Base en logs | - Enriquecer logs con metadata disciplinaria<br>- Tipo evento: `advertencia`, `suspension`, `destitucion`<br>- Campo `referencia_reglamento` en cada log |
| **Art. 128** (Declaración de descargo) | Espacio para defensa del usuario | ⚠️ Pendiente | - Cuando se aplica sanción, sistema debe ofrecer campo `descargo_texto`<br>- Guardar en bitácora disciplinaria del usuario<br>- Vincular con notificación al usuario afectado |
| **Art. 130** (Prescripción 12 meses) | Control de tiempo de sanciones | ⚠️ Pendiente | - Campo `fecha_sancion` y `fecha_firme`<br>- Lógica: si fecha_firme > ahora - 12 meses, eximir de historial negativo |
| **Art. 129** (Sanción única y reincidencia) | Histórico de faltas | ⚠️ Pendiente | - Tabla `historico_sanciones` con tipo, fecha, firme<br>- Reincidencia: misma falta dentro de 3 años = circunstancia agravante<br>- Algoritmo: contar faltas tipo X en últimos 3 años |

### Área 6: Módulo de Recursos Humanos y Onboarding

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 51-52** (Renuncia con 15 días anticipación) | Workflow de salida | ⚠️ Pendiente | - Crear flujo: solicitar renuncia → 15 días contador → aceptar/rechazar Director General<br>- Si no hay respuesta en 15 días = aceptada automáticamente<br>- Registrar última fecha de trabajo y motivo salida |
| **Art. 131-135** (Separación administrativa) | Remoción temporal/definitiva | ⚠️ Pendiente | - Orden judicial → marcar `separacion_judicial`<br>- Investigación admin → `separacion_admin` 30 días hábiles → reintegro automático salvo destitución<br>- Bloqueo de login durante separación administrativa |
| **Art. 154** (Obligatoriedad de que jefes conozcan reglamento) | Capatación de supervisores | ⚠️ Pendiente | - Validación en login: jefe debe haber firmado "conocimiento de reglamento"<br>- Anual: renovar firma o bloquear acceso de módulos RH |
| **Art. 157** (Cuadro de Aplicación de Sanciones) | Matriz de decisiones | ✅ Base de datos | - Tabla `cuadro_sanciones` con naturaleza_falta, primera_vez, reincidencias<br>- Endpoint API para consultar sanción esperada antes de aplicar<br>- Reportes de aplicación de sanciones por área/unidad |

### Área 7: Conflicto de Interés y Comisionados

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 105-111** (Conflicto de interés y nepotismo) | Prevención en asignaciones | ⚠️ Pendiente | - Extender validación de parentesco en asignación de módulos/rutas<br>- Cuando usuario A supervisa área X y usuario B (familiar) trabaja en X → bloqueo + alerta RH<br>- Declaración jurada obligatoria en onboarding |
| **Art. 137-153** (Junta Asesora Técnica de la Salud) | Juicio técnico para profesionales de salud | ⚠️ Nueva área | - Si legacy-opsis tiene módulo QualityModule para evaluación calidad llamadas<br>- Flujo: denuncia → Junta Asesora (5 profesionales de salud) → informe técnico → Director General<br>- Sanciones: amonestación, suspensión 15 días, o destitución |
| **Art. 23 numeral 37** (Acoso moral/psicológico) | Protección al denunciar | ⚠️ Canal de reporte | - Botón "Reportar acoso" en perfil de usuario<br>- Enviar a comisión confidencial<br>- Anonimato garantizado + protección contra represalias |

### Área 8: Capacitación y Desarrollo

| Normativa | Aplicación en legacy-opsis | Estado Actual | Acciones |
|---|---|---|---|
| **Art. 84-87** (40 horas anuales capacitación) | Tracking y cumplimiento | ❌ Nueva funcionalidad | - Dashboard personal de horas de capacitación<br>- Catálogo de cursos disponibles (presencial/virtual/híbrido)<br>- Validación: al finalizar curso, subir certificado → sistema contar horas<br>- Recordatorio automático cuando falta para cumplir meta anual<br>- Vincular con evaluación de desempeño (Art. 72, 73) |
| **Art. 78-86** (Programas desarrollo talento humano) | Catálogo de training | ⚠️ Base Flux components | - Revisar componentes FluxUI existentes para forms, tables, modals<br>- Añadir sección "Capacitación" en menú de usuario<br>- Vincular con ReportsModule para tracking |
| **Art. 85** (Permanencia obligatoria post-formación) | Compromiso de permanencia | ⚠️ Condición en contrato | - Al registrar curso completado, verificar campo `patrocinado_por_css`<br>- Si yes: compromiso = 2x duración del curso en meses<br>- Al dejar empresa antes de cumplirse: reembolso proporcional o bloqueo de liberaciones finales |

---

## 2. Roadmap de Implementación (Sprints)

### Sprint 1 (2 semanas): Fundamentación y Modelos
- [ ] Crear migración `users` con campos: `tipo_nombramiento`, `tiene_estabilidad`, `declara_parentesco`, `certificacion_medica_vence`
- [ ] Tabla `cuadro_sanciones` con todas las naturaleza de faltas y sanciones
- [ ] Modelo `historico_sanciones` para tracking reincidencia
- [ ] Endpoint API `GET /normativa/consulta` para consulta rápida de artículos

### Sprint 2 (2 semanas): Asistencia y Tiempo
- [ ] Componente Livewire `AsistenciaRegistro` (entrada/salida/almuerzo)
- [ ] Lógica de tardanzas: contador mensual, bloqueo justificación a 4ta tardanza
- [ ] Workflow de ausencias: solicitar → aprobar → descuento/salario
- [ ] Validación certificados médicos: upload, fecha, plazo 2 días hábiles

### Sprint 3 (3 semanas): Licencias y Permisos
- [ ] Tipos de licencia: enfermedad (15d/año), maternidad, estudios, extraordinaria
- [ ] Acumulación enfermedad: 1 día por 24 trabajados (Art. 55)
- [ ] Flujo licencias > 30 días: aprobación Director General
- [ ] Informe mensual de ausencias/tardanzas a oficina de personal

### Sprint 4 (2 semanas): Conducta y Prohibiciones
- [ ] Bitácora de actividades con metadata `es_actividad_laboral`
- [ ] Reportes de tiempo en pantalla vs inactivo
- [ ] Alertas patrones sospechosos (uso personal, horas extra no autorizadas)
- [ ] Botón "Reportar conducta indebida" (anonimato opcional)

### Sprint 5 (2 semanas): Dashboard de Cumplimiento
- [ ] Dashboard usuario: horas capacitación (meta 40h/año), certificación médica vencida, sanciones activas
- [ ] Dashboard supervisor: reporte de equipo (ausencias, tardanzas, licencias)
- [ ] Dashboard RH: panorámica institucional (cumplimiento normativo global)

### Sprint 6 (2 semanas): Integración y Reportes
- [ ] Reportes mensuales programados (envío por email a oficina de personal)
- [ ] Integración con Horizon: correlacionar estado workers con normativa de jornada
- [ ] Endpoint `GET /personal/estado-cumplimiento` para consumo por módulos externos
- [ ] Documentación interna: handbook con referencia a artículos normativa

---

## 3. Consideraciones Técnicas Adicionales

### 3.1. Base de Datos
Nuevas tablas/migraciones necesarias:
- `user_extensions` (key-value para campos opcionales de normativa)
- `historico_sanciones` (id, user_id, tipo_falta, fecha, firme, descripcion)
- `licencias` (id, user_id, tipo, fecha_inicio, fecha_fin, justificada, certificados)
- `asistencias` (id, user_id, fecha, hora_entrada, hora_salida, tipo_descanso)
- `cuadro_sanciones` (id, naturaleza_falta, primera_vez_sancion, reincidencia_sancion)

### 3.2. Livewire Components Nuevos
- `usuarios.perfil-normativa` - vista completa de cumplimiento normativo por usuario
- `rh.dashboard-cumplimiento` - panel de cumplimiento institucional
- `notificaciones.reporte-conducta` - formulario de reporte anónimo
- `licencias.solicitar` - workflow completo de solicitud de licencia

### 3.3. Gates y Policies
Actualizar policies existentes para validar normativa:
- `CanViewUserProfile` - verificar que usuario no tenga sanciones activas que impidan ver
- `CanAssignRole` - validar conflictos de parentesco (Art. 110)
- `CanRequestLicense` - validar días disponibles y acumulación (Art. 55)
- `CanApproveLicense` - verificar nivel de jerarquía y tipo de licencia

### 3.4. Reportes y Exportación
- Reportes mensuales en formato CSV/Excel para oficina de personal
- Exportar histórico de sanciones para auditoría externa
- Indicadores KPIs para dashboard directivo:
  - % de usuarios con certificación médica al día
  - Promedio de tardanzas por usuario/mes
  - Cumplimiento horas capacitación por área
  - Sanciones aplicadas por tipo y frecuencia

### 3.5. Seguridad y Privacidad
- Encriptar datos sensibles en `historico_sanciones` y `licencias`
- Auditar todo acceso a datos RH (quién consulta, cuándo, por qué motivo)
- Cumplir Art. 21 numeral 26: derecho a privacidad y confidencialidad de datos personales

---

## 4. Validación y Testing

### 4.1. Tests Unitarios
- [ ] Test: cálculo acumulación días enfermedad (1 por 24 trabajados)
- [ ] Test: lógica reincidencia (3 años retroceso, misma falta = agravante)
- [ ] Test: validador tardanzas (4ta no justificable)
- [ ] Test: plazos justificación certificado médico (2 días hábiles)

### 4.2. Tests Feature
- [ ] Flujo completo: solicitar licencia → aprobación → descuento/abono
- [ ] Flujo: renunciar con 15 días de anticipación
- [ ] Flujo: separación administrativa 30 días → reintegro automático
- [ ] Panel supervisor: reporte de cumplimiento de equipo

### 4.3. Testing de Accesibilidad
- WCAG 2.1 AA: contraste, foco visible, navegación teclado
- Todos los campos de normativa deben ser accesibles y tener labels descriptivos

---

## 5. Documentación y Capacitación

### 5.1. Documentación Interna
- Manual de usuario con sección "Normativa Aplicable"
- Guía rápida de consulta de artículos por tipo de acción
- Cuadro de mandos ejecutivo resumen

### 5.2. Capacitación
- Taller de 2 horas para supervisores: cómo usar nuevo sistema de cumplimiento
- Manual de RH: procesos de licencias, sanciones, reincidencia
- Actualización handbook de empresa con referencia a artículos Reglamento 58,568-2026

### 5.3. Comunicación
- Al primer login tras implementación: banner informativo "Sistema actualizado con normativa Reglamento Interno de Personal 2026"
- Footer permanente con enlace "Normativa Aplicable" en todas las vistas

---

## 6. Consideraciones de Mantenimiento

1. **Actualizaciones normativas:** El `cuadro_sanciones` y validaciones deben ser fácilmente actualizables cuando se publiquen resoluciones modificatorias (el reglamento menciona que artículos pueden modificarse por nuevas resoluciones)

2. **Backward compatibility:** Validaciones nuevas no deben bloquear operaciones existentes; deben ser "soft warnings" iniciales que se endurezcan gradualmente

3. **Performance:** Reportes mensuales y dashboards no deben afectar performance del sistema; programar ejecuciones en colas night time

4. **Integración futuras:** Estructura modular permite añadir nuevas normativas sin reescribir lógica central; cada artículo puede ser un "plugin" de validación

5. **Auditoría continua:** Mantener logs de todas las decisiones del sistema (quién aprobó qué licencia, quién aplicó qué sanción, con qué fundamento legal)

---

## 7. Resultado Esperado

Al finalizar la implementación, legacy-opsis tendrá:

- ✅ Sistema completo de registro y control de jornada, asistencia y puntualidad
- ✅ Workflow automatizado de solicitud y aprobación de licencias (enfermedad, maternidad, estudios, extraordinarias)
- ✅ Dashboard de cumplimiento normativo para cada usuario y para dirección
- ✅ Historial disciplinario con control de reincidencia y plazos de prescripción
- ✅ Prevención de conflictos de interés y nepotismo en asignación de roles
- ✅ Módulo de capacitación con tracking de 40 horas anuales obligatorias
- ✅ Reportes mensuales automáticos para oficina de personal
- ✅ Canal de reporte anónimo de conductas indebidas (acoso, discriminación)
- ✅ Integración con Horizon para correlacionar estado workers con normativa de tiempo extraordinario
- ✅ Cumplimiento WCAG 2.1 AA en todas las nuevas funcionalidades

---

*Plan generado el 19 de noviembre de 2026 basándose en el Reglamento Interno de Personal publicado en Gaceta Oficial 30510 (Resolución No. 58,568-2026-J.D.) y Ley 462, aplicado al contexto del proyecto legacy-opsis (Laravel 13, Livewire 4, Flux UI, 18 módulos modulares).*