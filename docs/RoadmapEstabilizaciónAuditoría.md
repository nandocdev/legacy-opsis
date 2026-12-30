# **Roadmap de estabilización, auditoría y evolución de OPSIS**

Propongo organizar el trabajo en **7 fases secuenciales**, cada una dividida en sprints con tareas verificables y criterios de salida.

El principio rector será:

**Estabilizar → proteger → garantizar integridad → establecer controles → desacoplar → reorganizar → consolidar.**

La migración a `src/` no debe ser el punto de partida. Primero debemos corregir los riesgos que afectan seguridad, datos y capacidad de verificar los cambios.

> **Estado de ejecución (actualizado 2026-12-30):** Fase 0 completada (Sprints 0.1, 0.2 y 0.3), Sprints 1.1, 1.2 y 1.3 completados, **bloque de hardening F1-H cerrado**, **HMAC-01 completado**, **Fase 2 completa** (Sprints 2.1–2.3) y **Fase 3 completa** (Sprints 3.1 entorno PostgreSQL, 3.2 gate arquitectónico R1–R8 y 3.3 integración continua con gates de formato, análisis estático, arquitectura, migraciones y baseline). HMAC-02 tiene especificación, ejemplos y validación local completos; **HMAC-02-09/10 quedan pendientes/bloqueadas**. **Fase 4:** Sprint 4.1 completo (mapa de dependencias); Sprints 4.2–4.4 parciales (contratos UserLookup/AuditWriter/listUnits, migración parcial de Inventory y Quality/Audit, 15 eventos movidos a módulos, Shared/Events vacío, R8 15→0, guard class_exists eliminado). HMAC-02-09/10 siguen bloqueadas por acceso al SBC real.

## **Vista general del roadmap**

1. **Fase 0 — Preparación y línea base**

   Reversibilidad, diagnóstico y documentación de referencia.
2. **Fase 1 — Contención de seguridad**

   Cerrar vulnerabilidades y brechas de autorización.
3. **Fase 2 — Integridad y consistencia de datos**

   Restricciones, concurrencia, transacciones e idempotencia.
4. **Fase 3 — Calidad y controles automatizados**

   Suite PostgreSQL, pruebas de arquitectura y CI.
5. **Fase 4 — Desacoplamiento modular**

   Contratos públicos, dependencias y Shared Kernel.
6. **Fase 5 — Reorganización estructural**

   Migración gradual a la estructura objetivo.
7. **Fase 6 — Consolidación funcional y visual**

   Casos de uso, vistas, experiencia operativa y documentación.

## **Fase 0 — Preparación y línea base**

**Objetivo:** disponer de un estado inicial verificable y de mecanismos para revertir cualquier intervención.

### **Sprint 0.1 — Control del repositorio**

- [x] Confirmar repositorio Git, rama activa y commit base. (`develop`, base `09838eb`)
- [x] Verificar estado de archivos modificados y no versionados. (solo estaba el roadmap sin versionar)
- [x] Crear respaldo y establecer un punto de restauración. (tag `baseline/f0-s01` + bundle local de respaldo)
- [x] Confirmar `.gitignore` y archivos críticos excluidos. (lockfiles ignorados: decisión pendiente H-F0S01-01)
- [x] Verificar `composer.json`, `composer.lock` y autoload PSR-4. (PSR-4 con advertencias en 2 fakes de test: H-F0S01-02)
- [x] Registrar versiones de PHP, Laravel, Livewire y PostgreSQL. (PHP 8.5.14, Laravel 13.43.0, Livewire 4.4.8, PG 18.7)
- [x] Establecer estrategia de ramas y commits.

**Estado:** completado. Evidencia: `docs/roadmap/F0-S01-control-repositorio.md`.
**Pendientes derivados:** lockfiles ignorados (H-F0S01-01), PSR-4 en tests fake (H-F0S01-02), `.env.example` SQLite vs PostgreSQL/CI (H-F0S01-03), remoto `gitlab` inaccesible por SSH (H-F0S01-04), documentación/versiones desalineadas (H-F0S01-05).

### **Sprint 0.2 — Línea base técnica**

- [x] Inventariar los 18 módulos documentados. (hay 20 reales; H-F0S02-01: docs listan 18, duplican Wfm y omiten Inventory/Notification)
- [x] Registrar los casos de uso y las migraciones existentes. (36 UC-INV y 202 migraciones; falta catálogo global: H-F0S02-06)
- [x] Obtener inventario de rutas, comandos, eventos y listeners. (310 rutas, 210 comandos/33 propios, 91 eventos, 36 listeners; `event:list` roto: H-F0S02-02)
- [x] Obtener inventario de modelos, Policies y componentes Livewire. (182 modelos, 67 policies, 223 Livewire, 57 forms)
- [x] Registrar dependencias Composer y configuración de servicios. (187 paquetes, 25 configs, Webex/Cisco/CUIC/Finesse)
- [x] Identificar errores existentes antes de intervenir. (suite: 1204 pass / 371 fail / 2 skipped; aborto con 128M; 307 `tests/Arch` fuera de suite)
- [x] Guardar resultados de pruebas y comandos de diagnóstico.

**Estado:** completado. Evidencia: `docs/roadmap/F0-S02-linea-base-tecnica.md` y `docs/roadmap/evidence/F0-S02/tests-baseline-resumen.txt`.

### **Sprint 0.3 — Consolidación de hallazgos**

- [x] Consolidar hallazgos de seguridad. (S-01..S-16: 2 críticos, 9 altos)
- [x] Consolidar hallazgos de integridad de datos. (D-01..D-11: 6 altos)
- [x] Consolidar desviaciones arquitectónicas R1–R8. (definición operativa R1–R8; pendiente ratificar en ADR-F0-01)
- [x] Identificar duplicidades y componentes sin uso. (U-01..U-06; 47 Actions sin referencia textual pendientes de revisión)
- [x] Clasificar hallazgos por severidad e impacto.
- [x] Crear registro de decisiones arquitectónicas pendientes. (ADR-F0-01..ADR-F0-16)
- [x] Establecer métricas iniciales para comparar avances.

**Criterio de salida:** repositorio recuperable, línea base documentada y hallazgos priorizados.
**Estado:** completado. Evidencia: `docs/roadmap/F0-S03-consolidacion-hallazgos.md`, `docs/roadmap/F0-S03-decisiones-pendientes.md` y `docs/roadmap/evidence/F0-S03/metricas-iniciales.json`.
**Pendientes abiertos:** decisiones ADR-F0-01..16 y hallazgos críticos/altos pasan a ser alcance de Fases 1 y 2.

> **Discrepancia resuelta en Sprint 0.1:** el entorno actual sí es un repositorio Git (`develop`, commit base `09838eb`); el diagnóstico de que no existía repositorio no aplica a este entorno.

## **Fase 1 — Contención de seguridad**

**Objetivo:** eliminar vulnerabilidades activas antes de realizar refactorizaciones estructurales.

### **Sprint 1.1 — Seguridad de contenido y endpoints públicos**

- [x] Corregir XSS almacenado en noticias. (sanitización Markdown/HTML con allowlist central en render)
- [x] Corregir XSS almacenado en artículos de conocimiento. (allowlist en escritura + vista previa + detalle)
- [x] Revisar sanitización del contenido Markdown y HTML. (Wiki pública incluida; `HtmlSanitizer` reescrito)
- [x] Proteger el endpoint público de creación de registros de llamadas. (validación + honeypot + cola activa + limitación interna)
- [x] Validar identidad y atribución del empleado en ese endpoint. (solo sesión autenticada; invitados sin atribución)
- [x] Incorporar limitación de solicitudes. (`throttle:10,1` en ruta + 5/min por IP en escritura Livewire)
- [x] Revisar rutas públicas que permitan operaciones de escritura. (revisadas; Cisco `start`/`close` quedan explícitamente para Sprint 1.3)

**Estado:** completado. Evidencia: `docs/roadmap/F1-S01-seguridad-contenido-endpoints.md`.
**Pendientes derivados:** autenticación/firma de webhooks Cisco y fail-open de IPs pasan a Sprint 1.3 (S-05); contenido legado sanitizado en render sin migración de datos; S-06..S-16 siguen abiertos para 1.2/1.3.

### **Sprint 1.2 — Autenticación y autorización**

- [x] Corregir la exposición de `admin.system` al rol operativo `wfm`. (Gate + seeder + migración de revocación)
- [x] Revisar el comportamiento de `Gate::before` para administradores. (eliminado bypass global; policies explícitas)
- [x] Corregir la aplicación del middleware de cambio obligatorio de contraseña. (Livewire solo permite `pages::settings.security`)
- [x] Verificar el registro y aplicación del middleware 2FA. (registrado y aplicado en `web`; activación vía `FORCE_TWO_FACTOR`, default `false`)
- [x] Auditar autorización de rutas y componentes Livewire. (scan y correcciones en 14 componentes; pendiente documentado en `ManageScheduleExceptions`)
- [x] Revisar `ManageSchedules`: acceso, guardado y eliminación. (autorización en todas las operaciones + ruta `can:viewAny`)
- [x] Aplicar autorización en cada operación de escritura. (correcciones en componentes auditados; excepciones documentadas)
- [x] Revisar edición de usuarios y validación jerárquica. (max hierarchy, roles asignables, reautorización y acciones con actor)

**Estado:** completado. Evidencia: `docs/roadmap/F1-S02-autenticacion-autorizacion.md`.
**Pendientes derivados:** activación gradual de 2FA (ADR-F0-05), separar permisos administrativos restantes de `wfm` (ADR-F0-04), decisión funcional para escrituras de `ManageScheduleExceptions`, y 1 fallo preexistente en `WeeklyPlanningListTest` (texto de vista). Sprint 1.3 es el siguiente.

### **Sprint 1.3 — Integraciones y configuración segura**

- [x] Revisar la autenticación de webhooks Cisco. (IP allowlist fail-closed + HMAC SHA-256 fail-closed + throttle)
- [x] Eliminar el comportamiento fail-open de la lista de IP permitidas. (lista vacía rechaza todo)
- [x] Evaluar firma, validación e idempotencia de solicitudes externas. (start 201/200 idempotente; close con lock y no-op si ya cerrado; Webex ya fail-closed)
- [x] Revisar configuración de secretos y credenciales. (IPs/IDs CUIC vía entorno, `verify_ssl=true` por defecto, login-test sin correo hardcodeado)
- [x] Corregir `Model::preventLazyLoading()` para que su comportamiento dependa del entorno. (`! isProduction()` + guardia de `app.debug` en producción)
- [x] Revisar exposición de información sensible en logs y excepciones. (cuerpos HTTP/PII redactados en Webex, CUIC, Finesse y validación ciudadana)

**Estado:** completado funcionalmente. Evidencia: `docs/roadmap/F1-S03-integraciones-configuracion-segura.md`.
**Deuda explícita derivada (no cerrar como resuelta hasta ejecutar F1-H):**
- **R1 — Idempotencia concurrente (prioridad alta):** `lockForUpdate()` no sustituye un constraint único. Falta `UNIQUE(call_records.cisco_call_id)`, detección/resolución de duplicados históricos, manejo de violaciones de unicidad y prueba concurrente con dos solicitudes simultáneas. No declarar idempotencia concurrente garantizada (D-08/D-10).
- **R2 — Contrato criptográfico Cisco:** HMAC-SHA256 sobre cuerpo crudo es una implementación técnicamente razonable, pero falta ratificar que corresponde al protocolo real del producto Cisco integrado (ADR-F0-07). Los tests propios no validan interoperabilidad con Cisco.
- **R3 — Configuración operativa:** el despliegue debe verificar variables de entorno (`CISCO_WEBHOOK_IPS`, `CISCO_WEBHOOK_SECRET`, `CUIC_REPORT_*`, banderas `*_VERIFY_SSL`) y certificados TLS. Una configuración incompleta nunca debe convertirse en una integración permisiva.
- **ADR-F0-05:** decisión pendiente sobre activación operativa de 2FA.

**Criterio de salida:** los riesgos críticos de seguridad están corregidos y cuentan con pruebas de regresión.

### **Bloque de hardening F1-H — Cierre antes de trabajo funcional/UX/UI**

> No mezclar este bloque con el siguiente sprint funcional de UX/UI. Evidencia: `docs/roadmap/F1-H-hardening-seguro.md`.

- [x] **H-F1S03-01 (R1, prioridad alta):** migración `UNIQUE(call_records.cisco_call_id)`, resolución no destructiva de duplicados históricos (`#dup-{id}`), manejo de violaciones de unicidad en `CreateCallRecordAction`, adaptación de importación y prueba real de concurrencia con dos procesos simultáneos (D-08/D-10).
- [x] **H-F1S03-02 (R2):** ADR-F0-07 ratificado (`docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`): contrato OPSIS-SBC HMAC-SHA256 sobre bytes crudos con vector fijo; documentada compatibilidad/diferencia con Webex Contact Center oficial (`X-WebexCC-Signature`).
- [x] **H-F1S03-03:** ADR-F0-05 aceptado (`docs/adr/ADR-F0-05-politica-2fa.md`) con política de 2FA obligatorio en producción y plan de enrolamiento por fases.
- [x] **H-F1S03-04 (R3):** checklist pre-despliegue (`docs/architecture/predeployment-hardening-checklist.md`) y pruebas adicionales de fail-closed para configuración incompleta.

### **HMAC-01 — Auditoría e integración segura (seguimiento posterior)**

- [x] Trazado completo de rutas Cisco, middleware `cisco.webhook`, rutas fuera de `web`/CSRF, TrustProxies configurable (`TRUSTED_PROXIES`), fail-closed/caché y pruebas de firmas/rechazos/idempotencia/throttle.
- **Estado:** completado. Evidencia: `docs/roadmap/HMAC-01-auditoria-integracion-segura.md` y `docs/architecture/cisco-webhook-security-flow.md`.

### **HMAC-02 — Interoperabilidad con Cisco SBC**

- [x] HMAC-02-01..08: especificación SBC, política de secreto, header/bytes, ejemplos PHP/Python/Node/OpenSSL, validación local start/close, reintentos/alteraciones y rotación/incidentes.
- [ ] HMAC-02-09..10: **bloqueadas** hasta acceso al SBC real/staging para ejecutar aceptación y aprobar contrato operativo.
- **Estado:** parcial (local completo; aceptación externa pendiente). Evidencia: `docs/roadmap/HMAC-02-interoperabilidad-cisco-sbc.md` y `docs/integrations/cisco-sbc/README.md`.

## **Fase 2 — Integridad y consistencia de datos**

**Objetivo:** garantizar que las operaciones de negocio no generen registros inconsistentes, duplicados o estados parciales.

### **Sprint 2.1 — Integridad referencial y restricciones**

- [x] Corregir la FK de `alert_events.employee_id`. (migración a `employees(id)` + backfill no destructivo, ADR-F0-08)
- [x] Revisar las relaciones Eloquent afectadas. (`AlertEvent::employee()`, listener simplificado, fixture de test actualizado)
- [x] Auditar FKs entre módulos. (393 FKs, 209 cross-module en 35 pares; matriz documentada)
- [x] Revisar restricciones `UNIQUE`. (162 índices únicos, 25 parciales; hallazgos D-04/D-02/D-05 trasladados a F2-S02)
- [x] Revisar índices compuestos y parciales. (25 parciales validados; 199 columnas FK sin índice inventariadas)
- [x] Revisar restricciones PostgreSQL `EXCLUDE`. (4 existentes validadas; candidatos documentados para F2-S02)
- [x] Identificar tablas sin restricciones para sus invariantes de negocio. (15 tablas clasificadas)
- [x] Documentar la propiedad de cada tabla y relación cross-module. (`docs/architecture/data-ownership-matrix.md` + `schema-audit.json`)

**Estado:** completado. Evidencia: `docs/roadmap/F2-S01-integridad-referencial-restricciones.md`, `docs/architecture/data-ownership-matrix.md`, `docs/roadmap/evidence/F2-S01/schema-audit.json` y `docs/adr/ADR-F0-08-alert-events-employee-fk.md`.
**Pendientes derivados:** F2-S02 (`forecast_groups` unique, `forecast_versions` lock/secuencia, `attendance_incidents` cardinalidad, EXCLUDE/unicidad de catálogos y evaluar índices FK), F2-S03 (transacciones/idempotencia restantes) y F4 (209 FKs cross-module).

### **Sprint 2.2 — Concurrencia y duplicidad**

- [x] Corregir la inconsistencia de unicidad de `attendance_incidents`. (`UNIQUE(employee_id, incident_type_id, incident_date)`, ADR-F0-09)
- [x] Definir si se permite más de una incidencia por empleado y día. (sí, si son tipos distintos; mismo tipo/día bloqueado)
- [x] Corregir la concurrencia de creación de `ForecastGroup`. (`UNIQUE(group_type, reference_id) NULLS NOT DISTINCT` + consolidación de duplicados, ADR-F0-10)
- [x] Proteger la asignación concurrente de `forecast_versions.version_number`. (`lockForUpdate` del grupo antes de `max+1`; unique de versión como última defensa)
- [x] Revisar operaciones `firstOrCreate` sin respaldo de índices únicos. (auditoría completa y política ADR-F0-12; unique en `quality_red_flag_criteria.criterio_text`)
- [x] Revisar procesos de aprobación concurrentes. (locks en leave approvals y workflows; guarda de estado pendiente)
- [x] Aplicar bloqueos adecuados donde exista riesgo de carrera. (Forecast, leave approvals, workflows, reconciliación idempotente)
- [x] Mantener las restricciones de base de datos como última defensa. (constraints únicas nuevas y existentes verificadas)

**Estado:** completado. Evidencia: `docs/roadmap/F2-S02-concurrencia-duplicidad.md` y ADRs `ADR-F0-09`, `ADR-F0-10`, `ADR-F0-12`.
**Pendientes derivados:** D-03/D-06/D-07/D-09 en F2-S03 (transacciones, idempotencia de `ProcessShiftSwapAction`, `afterCommit` de colas); evaluar unique de `leave_request_approvals`/`shift_swap_approvals` y `EXCLUDE` de solapamientos con regla funcional.

### **Sprint 2.3 — Transacciones e idempotencia**

- [x] Auditar Actions que ejecutan escrituras múltiples. (candidatos D-07 + aprobaciones/imports/sync revisados)
- [x] Incorporar transacciones en operaciones no atómicas. (`ImportEmployeesAction`, `ImportUccxInboundAction`, `SyncTeamsWithCiscoAction`, `ReorderQueueCriteriaAction`, `ResetUserPassword`, `ReconcileEmployeeAttendanceAction`)
- [x] Revisar `ReconcileEmployeeAttendanceAction`. (transacción + efectos post-commit; evento único)
- [x] Revisar `ProcessShiftSwapAction` y sus efectos. (`processed_at`/`processed_by_user_id`, snapshot en todos los días, listener síncrono idempotente)
- [x] Garantizar idempotencia en importaciones y sincronizaciones. (pruebas de doble ejecución UCCX, CSQ realtime y equipos Cisco)
- [x] Revisar operaciones de aprobación y rechazo. (locks 2.2 + eventos después de transacción)
- [x] Separar mutaciones de negocio de efectos externos. (efectos post-commit y colas after_commit)
- [x] Aplicar `afterCommit` en listeners y trabajos asíncronos. (17 listeners + config global)
- [x] Revisar la configuración `after_commit` de las colas. (`QUEUE_AFTER_COMMIT=true` por defecto en conexiones persistentes)

**Estado:** completado. Evidencia: `docs/roadmap/F2-S03-transacciones-idempotencia.md` y `docs/adr/ADR-F0-11-politica-transaccional-efectos-externos.md`.
**Observación:** `EmployeeImportTest` conserva su fallo preexistente de línea base F0-S02 (fixture sin unidad organizacional); no relacionado con el sprint.

**Criterio de salida:** invariantes críticas protegidas tanto en Application como en PostgreSQL.

## **Fase 3 — Calidad y controles automatizados**

**Objetivo:** evitar que los problemas corregidos reaparezcan y establecer controles que acompañen la evolución arquitectónica.

### **Sprint 3.1 — Entorno de pruebas**

- [x] Configurar PostgreSQL como motor de pruebas. (PostgreSQL local + service `postgres:16` en CI)
- [x] Alinear `phpunit.xml` con la base de datos de pruebas. (pgsql/opsis_legacy_testing, host/puerto, debug/cola/cache/session)
- [x] Configurar servicios y variables requeridos por CI. (workflow `tests.yml`, `.env.example` PostgreSQL, extensiones PHP)
- [x] Revisar la configuración de colas durante las pruebas. (`QUEUE_CONNECTION=sync`, `QUEUE_AFTER_COMMIT=true`, cache/session array)
- [x] Ejecutar la suite completa y registrar resultados. (`memory_limit=-1`: 1599 pass / 56 failed / 2 skipped; evidencia F3-S01)
- [x] Separar errores preexistentes de errores introducidos. (54 preexistentes + 2 heredados previos; 0 introducidos por F3-S01; causa raíz `RefreshDatabase` corregida)
- [x] Crear pruebas de regresión para los hallazgos críticos. (mapa de trazabilidad en evidencia + `TestEnvironmentTest`)

**Estado:** completado. Evidencia: `docs/roadmap/F3-S01-entorno-pruebas.md`, `docs/roadmap/evidence/F3-S01/tests-full-suite-resumen.txt` y `docs/adr/ADR-F0-16-entorno-pruebas-ci.md`.
**Pendientes derivados:** 56 fallos históricos documentados (backlog de calidad/UX/reglas RIP), `tests/Arch` en Sprint 3.2, lockfiles/CI avanzado en Sprint 3.3.

### **Sprint 3.2 — Gate arquitectónico**

- [x] Registrar `tests/Arch` en los testsuites. (suite `Arch` en `phpunit.xml`)
- [x] Corregir su descubrimiento en Pest. (descubierto en suite estándar/CI; `ModuleBoundariesTest` actualizado a 20 módulos)
- [x] Implementar pruebas reales de las reglas R1–R8. (`ArchitectureScanner` + `ArchitectureGateTest`)
- [x] Detectar imports cross-module no autorizados. (R1=655, R2=71 en baseline)
- [x] Detectar acceso directo a modelos internos de otros módulos. (R7 estricto=0 + arch tests)
- [x] Detectar dependencias hacia capas incorrectas. (regla LAYER, strict=0)
- [x] Revisar el contenido real de `Shared`. (inventario 101 archivos; R8 15 eventos/16 imports)
- [x] Establecer un baseline de infracciones. (`tests/Arch/architecture-baseline.json`)
- [x] Configurar un ratchet: las infracciones existentes solo pueden disminuir. (verificado con infracción sintética; falla con cualquier huella nueva)

**Estado:** completado. Evidencia: `docs/roadmap/F3-S02-gate-arquitectonico.md`, `docs/architecture/shared-kernel-inventory.md` y ADRs `ADR-F0-01/02/03`.
**Pendientes derivados:** reducir baseline en Fase 4 (R1–R8/capas), eliminar 9 pares circulares y trasladar eventos de dominio fuera de `Shared/Events`.

### **Sprint 3.3 — Integración continua**

- [x] Revisar matriz de versiones PHP. (composer `^8.4`; matriz CI 8.4/8.5; lock compatible con 8.4.1 y 8.5)
- [x] Resolver incompatibilidades de dependencias. (lockfiles versionados, `composer install` + `npm ci`; Larastan/PHPStan añadidos; conflicto PHP 8.3 resuelto)
- [x] Incorporar validación de formato y análisis estático. (`composer lint:check` Pint + `composer analyse` PHPStan/Larastan L1 con baseline ratchet)
- [x] Ejecutar pruebas unitarias y funcionales en CI. (job `ci` PostgreSQL 16, JUnit + baseline explícito de 56 fallos/2 skips históricos; falla ante nuevos fallos/skips o ejecución parcial)
- [x] Ejecutar pruebas de arquitectura en CI. (job `architecture` + `composer test:arch`; también dentro de la suite completa)
- [x] Incorporar validación de migraciones. (`php artisan migrate:fresh --force` + `migrate:status` en PostgreSQL 16)
- [x] Definir condiciones mínimas para aprobar un Pull Request. (`.github/pull_request_template.md` + ADR-F0-17: checks `linter / quality`, `tests / architecture`, `tests / ci (8.4)`, `tests / ci (8.5)`)

**Estado:** completado. Evidencia: `docs/roadmap/F3-S03-integracion-continua.md` y `docs/adr/ADR-F0-17-integracion-continua-gates.md`.
**Pendientes derivados:** reducir baseline de 56 fallos históricos y 128 errores PHPStan; revisar avisos de `composer audit` en trabajo de seguridad separado; configurar checks requeridos en la protección de rama de GitHub.

## **Fase 4 — Desacoplamiento modular**

**Objetivo:** corregir las fronteras entre módulos sin cambiar todavía la ubicación física de todo el código.

Esta fase es el trabajo arquitectónico más importante. El diagnóstico R1–R8 identifica aproximadamente 404 imports cross-module distribuidos en 48 pares de módulos. La estrategia debe ser **consumidores primero y proveedores después**.

### **Sprint 4.1 — Mapa de dependencias**

- [x] Construir matriz de dependencias de los 18 módulos.
- [x] Identificar módulos proveedores y consumidores.
- [x] Clasificar imports por tipo: Models, Actions, Services, Events, DTOs y Contracts.
- [x] Identificar relaciones Eloquent cross-module.
- [x] Identificar JOINs directos entre tablas de distintos módulos.
- [x] Identificar servicios resueltos mediante `app()`.
- [x] Identificar dependencias circulares.
- [x] Definir superficie pública permitida para cada módulo.

### **Sprint 4.2 — Contratos entre módulos**

- [ ] Definir contratos de lectura y escritura.
- [ ] Crear DTOs de intercambio.
- [ ] Crear Queries o Read Models para consultas externas.
- [ ] Sustituir accesos directos a Models de otros módulos.
- [x] Definir eventos de dominio e integración.
- [x] Revisar ownership de datos y reglas de borrado.
- [x] Documentar contratos y decisiones mediante ADR.
- [x] Crear pruebas de integración entre consumidores y proveedores.

**Estado:** parcial. Evidencia: `docs/roadmap/F4-S02-contratos-modulos.md`, `docs/adr/ADR-F4-02-contratos-lectura-escritura.md`.
**Completado:** eventos de dominio e integración (policy ratificada), ownership de datos (data-ownership-matrix), ADR de contratos, pruebas de integración (ContractIntegrationTest), `UserLookupInterface` + `listUnits()` nuevos, migración parcial de InventoryModule (6 Actions).
**Pendiente:** definir contratos de lectura/escritura restantes (Analytics, Audit, Communications, Directory, Documentation, Filesystem, Geo, Knowledge, Workflows), crear DTOs de intercambio y Queries/Read Models, sustituir accesos directos a Models restantes (R1 655→~639).

### **Sprint 4.3 — Refactorización por grupos de dependencias**

- [ ] Desacoplar ReportingModule de sus fuentes de datos.
- [ ] Desacoplar AnalyticsModule de ConnectModule y PersonnelModule.
- [ ] Desacoplar QualityModule de AuditModule y ConnectModule.
- [ ] Desacoplar OperationsModule de WfmModule.
- [ ] Desacoplar NotificationModule de los modelos de otros módulos.
- [ ] Revisar dependencias de WfmModule con PersonnelModule.
- [ ] Revisar dependencias de CoreModule con OrganizationModule.
- [ ] Revisar dependencias restantes identificadas en la matriz.
- [ ] Ejecutar pruebas después de cada par o grupo de módulos.

**Estado:** parcial. Evidencia: `docs/roadmap/F4-S03-refactorizacion-grupos.md`, `docs/adr/ADR-F4-03-desacoplamiento-grupos.md`.
**Completado:** `AuditWriterInterface` + `AuditWriterService` (Audit); migración de `AuditLog` en NotificationModule (1 acceso) y QualityModule (5 accesos, `AuditLog::log`); ADR de desacoplamiento por grupos.
**Pendiente:** desacoplar ReportingModule, AnalyticsModule, QualityModule (Connect), OperationsModule/WfmModule, WfmModule/PersonnelModule, CoreModule/OrganizationModule; migrar relaciones Eloquent cross-module (R3, 119) a Read Models/DTOs; romper 9 ciclos R6.

### **Sprint 4.4 — Shared Kernel y Providers**

- [x] Clasificar los elementos existentes en `App\Shared`.
- [x] Identificar eventos que pertenecen realmente a módulos concretos.
- [x] Trasladar responsabilidades al módulo propietario. (15 eventos movidos; Shared/Events vacío)
- [ ] Eliminar elementos muertos o duplicados.
- [ ] Normalizar contratos compartidos legítimos.
- [ ] Revisar `AbstractModuleServiceProvider`.
- [ ] Homogeneizar los providers de módulos.
- [x] Eliminar registros que oculten errores mediante `class_exists()`.
- [x] Verificar bindings y resolución del contenedor.

**Estado:** parcial. Evidencia: `docs/roadmap/F4-S04-shared-kernel-providers.md`, `docs/adr/ADR-F4-04-shared-kernel-providers.md`.
**Completado:** clasificación de `App\Shared` (101 archivos), identificación de 15 eventos propietarios, traslado de los 15 eventos a sus módulos (Shared/Events vacío; R8 15→0), eliminación del guard `class_exists()` en AppServiceProvider, verificación de bindings (contract tests), contratos normalizados (UserLookup, AuditWriter, listUnits).
**Pendiente:** eliminar elementos muertos/duplicados de `Shared`, normalizar contratos restantes (Analytics, Communications, Directory, Documentation, Filesystem, Geo, Knowledge, Workflows), homogeneizar los 18 providers a `AbstractModuleServiceProvider`, eliminar los 16 imports `Shared → Modules` restantes.

**Criterio de salida:** los módulos interactúan mediante contratos explícitos y las infracciones cross-module disminuyen de forma medible.

## **Fase 5 — Reorganización estructural**

**Objetivo:** trasladar la estructura física del proyecto a la arquitectura objetivo sin mezclar este trabajo mecánico con el desacoplamiento semántico.

### **Sprint 5.1 — Diseño de migración**

- [ ] Confirmar namespace objetivo.
- [ ] Definir estructura definitiva de directorios.
- [ ] Documentar equivalencias de rutas y namespaces.
- [ ] Identificar dependencias de autoload.
- [ ] Revisar `composer.json` y archivos cargados mediante `composer files`.
- [ ] Identificar clases serializadas en colas.
- [ ] Evaluar compatibilidad de Livewire con rutas de vistas.
- [ ] Definir estrategia de shims y compatibilidad temporal.

### **Sprint 5.2 — Migración de módulos de baja dependencia**

- [ ] Migrar módulos hoja.
- [ ] Ajustar namespaces y autoload.
- [ ] Actualizar providers y rutas.
- [ ] Actualizar referencias de vistas.
- [ ] Ejecutar pruebas de módulo.
- [ ] Validar resolución de dependencias.
- [ ] Crear commit independiente por oleada.

### **Sprint 5.3 — Migración de módulos centrales**

- [ ] Migrar módulos proveedores.
- [ ] Migrar CoreModule y componentes transversales según el diseño aprobado.
- [ ] Actualizar referencias de eventos y listeners.
- [ ] Actualizar comandos y jobs.
- [ ] Verificar serialización de trabajos pendientes.
- [ ] Validar migraciones y carga de vistas.
- [ ] Eliminar shims solo cuando no existan consumidores antiguos.

### **Sprint 5.4 — Validación de estructura final**

- [ ] Ejecutar pruebas completas.
- [ ] Ejecutar pruebas de arquitectura R1–R8.
- [ ] Comparar inventario de clases antes y después.
- [ ] Comparar rutas y comandos.
- [ ] Comparar migraciones.
- [ ] Verificar providers y autoload.
- [ ] Confirmar que no se perdieron funcionalidades.
- [ ] Actualizar documentación de arquitectura.

**Criterio de salida:** estructura objetivo operativa, sin pérdida funcional y con pruebas que validen sus fronteras.

## **Fase 6 — Consolidación funcional y visual**

**Objetivo:** revisar que los módulos y sus interfaces reflejen los casos de uso reales, con una experiencia coherente y sin funcionalidades aparentes que no estén respaldadas por el backend.

### **Sprint 6.1 — Trazabilidad de casos de uso**

- [ ] Contrastar los casos de uso documentados con las Actions existentes.
- [ ] Identificar escrituras directas desde Presentation.
- [ ] Identificar casos de uso sin implementación.
- [ ] Identificar Actions duplicadas o sin consumidores.
- [ ] Verificar validaciones, autorizaciones y transacciones.
- [ ] Revisar eventos y efectos secundarios.
- [ ] Vincular cada caso de uso con su ruta, componente y pruebas.

### **Sprint 6.2 — Auditoría de vistas**

- [ ] Contrastar `VIEWS_INVENTORY.md` con las vistas reales.
- [ ] Agrupar vistas por módulo y caso de uso.
- [ ] Identificar vistas duplicadas.
- [ ] Identificar componentes huérfanos.
- [ ] Revisar consistencia de navegación.
- [ ] Verificar estados de carga, vacío, error y éxito.
- [ ] Revisar formularios, filtros, tablas y acciones.
- [ ] Verificar comportamiento responsive.
- [ ] Validar accesibilidad y feedback operativo.

### **Sprint 6.3 — Aplicación del sistema de diseño**

- [ ] Resolver discrepancias entre tokens y reglas descriptivas de `DESIGN.md`.
- [ ] Definir una única fuente de verdad para colores y tipografía.
- [ ] Normalizar componentes Blade reutilizables.
- [ ] Normalizar patrones Livewire.
- [ ] Homogeneizar jerarquía visual de dashboards.
- [ ] Revisar densidad de información en tablas operativas.
- [ ] Validar estados operacionales y de adherencia.
- [ ] Verificar que todos los elementos interactivos ejecuten acciones reales.

### **Sprint 6.4 — Validación funcional integral**

- [ ] Probar flujos completos por módulo.
- [ ] Validar permisos por rol y alcance organizacional.
- [ ] Validar procesos de aprobación.
- [ ] Validar importaciones y sincronizaciones.
- [ ] Validar reportes y exportaciones.
- [ ] Validar notificaciones y canales externos.
- [ ] Ejecutar pruebas de regresión.
- [ ] Documentar funcionalidades pendientes y limitaciones.

**Criterio de salida:** cada caso de uso tiene una implementación verificable, una interfaz coherente y controles de acceso apropiados.

## **Orden de ejecución resumido**

Esta es la estructura jerárquica que utilizaría para gestionar el proyecto:

```plaintext
OPSIS
│
├── FASE 0 — Preparación y línea base
│   ├── Sprint 0.1 — Control del repositorio
│   ├── Sprint 0.2 — Línea base técnica
│   └── Sprint 0.3 — Consolidación de hallazgos
│
├── FASE 1 — Contención de seguridad
│   ├── Sprint 1.1 — Seguridad de contenido y endpoints
│   ├── Sprint 1.2 — Autenticación y autorización
│   └── Sprint 1.3 — Integraciones y configuración segura
│
├── FASE 2 — Integridad y consistencia de datos
│   ├── Sprint 2.1 — Integridad referencial y restricciones
│   ├── Sprint 2.2 — Concurrencia y duplicidad
│   └── Sprint 2.3 — Transacciones e idempotencia
│
├── FASE 3 — Calidad y controles automatizados
│   ├── Sprint 3.1 — Entorno de pruebas
│   ├── Sprint 3.2 — Gate arquitectónico
│   └── Sprint 3.3 — Integración continua
│
├── FASE 4 — Desacoplamiento modular
│   ├── Sprint 4.1 — Mapa de dependencias
│   ├── Sprint 4.2 — Contratos entre módulos
│   ├── Sprint 4.3 — Refactorización por dependencias
│   └── Sprint 4.4 — Shared Kernel y Providers
│
├── FASE 5 — Reorganización estructural
│   ├── Sprint 5.1 — Diseño de migración
│   ├── Sprint 5.2 — Migración de módulos hoja
│   ├── Sprint 5.3 — Migración de módulos centrales
│   └── Sprint 5.4 — Validación estructural
│
└── FASE 6 — Consolidación funcional y visual
    ├── Sprint 6.1 — Trazabilidad de casos de uso
    ├── Sprint 6.2 — Auditoría de vistas
    ├── Sprint 6.3 — Sistema de diseño
    └── Sprint 6.4 — Validación funcional integral
```

## **Reglas de gestión del roadmap**

Para evitar que volvamos a acumular refactorizaciones inconclusas, cada sprint debería cumplir estas condiciones:

| Regla            | Aplicación                                                          |
| ---------------- | ------------------------------------------------------------------- |
| Alcance cerrado  | No incorporar tareas de otras fases sin justificarlo.               |
| Evidencia        | Cada hallazgo debe apuntar a código, migración, ruta o prueba.      |
| Cambios pequeños | Un cambio lógico por PR o conjunto de commits relacionado.          |
| Verificación     | No cerrar una tarea sin ejecutar sus comprobaciones.                |
| Reversibilidad   | Cada intervención debe poder revertirse.                            |
| Sin regresiones  | Los controles existentes deben seguir pasando.                      |
| Aprobación       | No iniciar una migración estructural sin superar los gates previos. |

**Mi recomendación:** no comenzar por la Fase 5 ni por el rediseño de dashboards. La prioridad es completar las fases 0–3. Sin seguridad, integridad y pruebas confiables, cualquier refactorización posterior aumenta el riesgo en lugar de reducirlo.

El siguiente paso natural es convertir este roadmap en un backlog ejecutable, con identificadores (`F0-S01-T01`), prioridad, dependencias, criterios de aceptación y estado de cada tarea.

**Estado actual (2026-12-30):** Fase 0 cerrada (Sprints 0.1–0.3), Sprint 1.1–1.3, bloque de hardening F1-H, Fase 2 completa (Sprints 2.1–2.3), Fase 3 completa (Sprints 3.1–3.3). **Fase 4:** Sprint 4.1 completo (mapa de dependencias); Sprints 4.2–4.4 parciales (contratos UserLookup/AuditWriter/listUnits, migración de Inventory y Quality/Audit, 15 eventos movidos a módulos, Shared/Events vacío, R8 15→0, guard class_exists eliminado). Siguiente ejecución: continuar Sprint 4.3 (ReportingModule/AnalyticsModule/QualityModule/OperationsModule/WfmModule) y Sprint 4.4 (homogeneizar providers, eliminar imports Shared→Modules). El checklist pre-despliegue (`docs/architecture/predeployment-hardening-checklist.md`) debe completarse antes de publicar en producción; HMAC-02-09/10 siguen bloqueadas por acceso al SBC real.
