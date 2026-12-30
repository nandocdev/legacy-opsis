# Matriz de dependencias de modulos - OPSIS

**Sprint:** 4.1 - Mapa de dependencias (Fase 4 - Desacoplamiento modular)
**Fecha:** 2026-12-30
**Base:** develop @ 8c30c93 (rama feat/4.1-mapa-dependencias)
**Fuente de datos:** tests/Arch/Support/ArchitectureScanner.php (ArchitectureScanner::scan()) + inventario estatico de app/Modules.
**Evidencia:** docs/roadmap/evidence/F4-S01/dependency-map.json (volcado completo del escaner).

> Las cifras de esta matriz son **pares archivo.clase** (huellas archivo|clase), es decir, la misma unidad que congela el ratchet R1/R2. Las cifras de "clases unicas" se indican por separado cuando aportan contexto.

## 1. Inventario de modulos

20 modulos reales (la documentacion previa listaba 18; InventoryModule y NotificationModule se anadieron en la linea base F0-S02). Todos residen en app/Modules/*Module.

| Modulo | Clave | Rol arquitectonico |
|---|---|---|
| AnalyticsModule | Analytics | Proveedor de capacidades/forecast; consumidor fuerte de Operations/Personnel/Wfm |
| AuditModule | Audit | Proveedor de auditoria (AuditLog) |
| CommunicationsModule | Communications | Proveedor de categorias/comunicaciones |
| ConnectModule | Connect | Proveedor de telefonia/Cisco; consumidor de Operations/Personnel |
| CoreModule | Core | Proveedor central (User, Role, concerns) |
| DirectoryModule | Directory | Proveedor de unidades (Directory) |
| DocumentationModule | Documentation | Consumidor de Communications |
| FilesystemModule | Filesystem | Proveedor de archivos |
| GeoModule | Geo | Proveedor de geografia (hoja) |
| HelpdeskModule | Helpdesk | Consumidor de Core (hoja) |
| InventoryModule | Inventory | Consumidor de Core/Organization/Personnel (hoja, sin entrantes) |
| KnowledgeModule | Knowledge | Proveedor de articulos; consumidor de Directory |
| NotificationModule | Notification | Orquestador de notificaciones (sin entrantes) |
| OperationsModule | Operations | Proveedor/consumidor de alto acoplamiento |
| OrganizationModule | Organization | Proveedor de estructura organizacional |
| PersonnelModule | Personnel | Proveedor central de personas/equipos |
| QualityModule | Quality | Mayor consumidor (226 salientes) |
| ReportingModule | Reporting | Consumidor de Connect/Operations/Personnel/Wfm |
| WfmModule | Wfm | Proveedor/consumidor de alto acoplamiento |
| WorkflowsModule | Workflows | Proveedor de flujos de aprobacion |

## 2. Matriz de dependencias (imports cross-module)

Filas = modulo consumidor (origen). Columnas = modulo proveedor (destino). Valor = pares archivo.clase (R1 Models + R2 otros simbolos). El punto (.) = 0.


<!-- MATRIX_TABLE_START -->
| src \ dst | Analytics | Audit | Communications | Connect | Core | Directory | Documentation | Filesystem | Geo | Helpdesk | Inventory | Knowledge | Notification | Operations | Organization | Personnel | Quality | Reporting | Wfm | Workflows | TOTAL |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| Analytics | . | . | . | 11 | 2 | . | . | . | . | . | . | . | . | 4 | 3 | 18 | 2 | . | 14 | . | 54 |
| Audit | . | . | . | . | 2 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 2 |
| Communications | . | . | . | . | 29 | . | 1 | . | . | . | . | . | . | . | . | 5 | . | . | . | . | 35 |
| Connect | . | . | . | . | 10 | . | . | . | . | . | . | . | . | 2 | . | 12 | . | . | . | . | 24 |
| Core | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 6 | 1 | . | . | . | . | 7 |
| Directory | . | . | . | . | 1 | . | . | . | . | . | . | 1 | . | . | . | . | . | . | . | . | 2 |
| Documentation | . | . | 3 | . | 1 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 4 |
| Filesystem | . | . | . | . | 8 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 8 |
| Geo | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 0 |
| Helpdesk | . | . | . | . | 3 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 3 |
| Inventory | . | . | . | . | 6 | . | . | . | . | . | . | . | . | . | 4 | 1 | . | . | . | . | 11 |
| Knowledge | . | . | . | . | 5 | 2 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 7 |
| Notification | . | 1 | . | 1 | 6 | . | . | . | . | . | . | . | . | 1 | . | 3 | . | . | 4 | 3 | 19 |
| Operations | 27 | . | . | 24 | 5 | . | . | . | . | . | . | . | . | . | . | 59 | . | . | 35 | . | 150 |
| Organization | . | . | . | . | 10 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 10 |
| Personnel | 1 | . | . | . | 13 | . | . | . | 7 | . | . | . | . | 8 | 12 | . | . | . | . | . | 41 |
| Quality | . | 59 | . | 47 | 84 | . | . | 4 | . | . | . | . | . | . | . | 31 | . | 1 | . | . | 226 |
| Reporting | . | . | . | 2 | 6 | . | . | . | . | . | . | . | . | 4 | . | 6 | . | . | 7 | . | 25 |
| Wfm | . | . | . | 2 | 20 | . | . | . | . | . | . | . | . | 11 | 6 | 49 | 3 | . | . | 3 | 94 |
| Workflows | . | . | . | . | 4 | . | . | . | . | . | . | . | . | . | . | . | . | . | . | . | 4 |
| TOTAL | 28 | 60 | 3 | 87 | 215 | 2 | 1 | 4 | 7 | 0 | 0 | 1 | 0 | 30 | 31 | 185 | 5 | 1 | 60 | 6 | 726 |
<!-- MATRIX_TABLE_END -->

**Totales:** 726 pares archivo.clase = 655 (R1, Models) + 71 (R2, otros simbolos). 48 pares de modulos con al menos una dependencia.

### 2.1 Clasificacion de los 71 imports R2 por tipo (pares archivo.clase)

| Tipo | Cantidad | Notas |
|---|---:|---|
| Action | 30 | Quality(12), Operations(4), Wfm(3), Reporting(2), Workflows(2), Personnel(3), Filesystem(2), Connect(1), Quality->Reporting(1) |
| Service | 4 | Wfm(2), Operations(1), Notification(1) |
| Event | 7 | Personnel(3), Core(3), Notification(1) |
| Enum | 4 | Analytics(1), Operations(1), Quality(1), Reporting(1), Wfm(1) |
| Concern | 3 | Communications(1), Connect(1), Organization(1), Personnel(1) |
| Otros (DTO/Contract/Listener/Observer/Job/Policy/Resource/Other) | 23 | resto |

> Detalle completo por par y tipo en dependency-map.json (r1/r2). Clases unicas consumidas cross-module: 153 (ver seccion 9).

## 3. Modulos proveedores y consumidores

### 3.1 Proveedores (mas importados por otros)

| Rango | Modulo | Imports recibidos | Consumidores |
|---:|---|---:|---:|
| 1 | CoreModule | 215 | 18 |
| 2 | PersonnelModule | 185 | 10 |
| 3 | ConnectModule | 87 | 6 |
| 4 | WfmModule | 60 | 6 |
| 5 | AuditModule | 60 | 2 |
| 6 | OrganizationModule | 31 | 5 |
| 7 | OperationsModule | 30 | 6 |
| 8 | AnalyticsModule | 28 | 2 |
| 9 | GeoModule | 7 | 1 |
| 10 | WorkflowsModule | 6 | 2 |
| 11 | QualityModule | 5 | 2 |
| 12 | FilesystemModule | 4 | 1 |
| 13 | CommunicationsModule | 3 | 1 |
| 14 | DirectoryModule | 2 | 1 |
| 15 | DocumentationModule | 1 | 1 |
| 16 | KnowledgeModule | 1 | 1 |
| 17 | ReportingModule | 1 | 1 |
| 18-20 | HelpdeskModule, InventoryModule, NotificationModule | 0 | 0 |

### 3.2 Consumidores (mas salientes)

| Rango | Modulo | Imports emitidos | Destinos |
|---:|---|---:|---:|
| 1 | QualityModule | 226 | 6 |
| 2 | OperationsModule | 150 | 5 |
| 3 | WfmModule | 94 | 7 |
| 4 | AnalyticsModule | 54 | 7 |
| 5 | PersonnelModule | 41 | 6 |
| 6 | CommunicationsModule | 35 | 3 |
| 7 | ReportingModule | 25 | 5 |
| 8 | ConnectModule | 24 | 3 |
| 9 | NotificationModule | 19 | 7 |
| 10 | InventoryModule | 11 | 3 |
| 11 | OrganizationModule | 10 | 1 |
| 12 | FilesystemModule | 8 | 1 |
| 13 | KnowledgeModule | 7 | 2 |
| 14 | CoreModule | 7 | 2 |
| 15 | DirectoryModule | 2 | 2 |
| 16 | DocumentationModule | 4 | 2 |
| 17 | WorkflowsModule | 4 | 1 |
| 18 | HelpdeskModule | 3 | 1 |
| 19 | AuditModule | 2 | 1 |
| 20 | GeoModule | 0 | 0 |

### 3.3 Hojas (sin dependencias salientes)

- GeoModule - sin imports cross-module salientes; proveedor puro de geografia.

### 3.4 Sin consumidores entrantes (raices/hojas de consumo)

- HelpdeskModule, InventoryModule, NotificationModule - ningun otro modulo los importa; son consumidores terminales (Notification orquesta hacia otros).


## 4. Relaciones Eloquent cross-module (R3)

119 relaciones (belongsTo/hasMany/etc. a ::class de otro modulo). Baseline R3.

| Consumidor | Proveedor | Relaciones | Tipo dominante |
|---|---|---:|---|
| QualityModule | CoreModule | 23 | belongsTo |
| QualityModule | ConnectModule | 11 | belongsTo |
| QualityModule | PersonnelModule | 8 | belongsTo |
| CommunicationsModule | CoreModule | 8 | belongsTo |
| WfmModule | PersonnelModule | 8 | belongsTo |
| OperationsModule | PersonnelModule | 5 | belongsTo |
| WfmModule | CoreModule | 5 | belongsTo |
| ConnectModule | PersonnelModule | 5 | belongsTo |
| PersonnelModule | CoreModule | 4 | belongsTo |
| AnalyticsModule | PersonnelModule | 3 | belongsTo |
| (resto) | - | 1-2 c/u | belongsTo |

Lista completa de pares con relaciones: ver dependency-map.json (r3). El 100% son belongsTo salvo 2 morphedByMany/morphToMany entre Communications y Documentation.

## 5. JOINs y accesos directos a tablas cross-module (R4)

88 referencias (DB::table/from/join/leftJoin/...) a tablas cuyo dueno (schema-audit F2-S01) es otro modulo.

| Consumidor | Proveedor (dueno de tabla) | Refs | Tablas |
|---|---|---:|---|
| InventoryModule | CoreModule | 18 | users |
| InventoryModule | OrganizationModule | 12 | organizational_units |
| InventoryModule | PersonnelModule | 9 | employees |
| InventoryModule | FilesystemModule | 4 | files |
| OperationsModule | ConnectModule | 5 | agent_state_transitions, call_queues, call_records, csq_realtime_stats |
| OperationsModule | WfmModule | 5 | agent_states, leave_requests, shift_swap_requests, weekly_schedule_assignments, weekly_schedules |
| OperationsModule | PersonnelModule | 2 | employees, teams |
| OperationsModule | AnalyticsModule | 1 | historical_shrinkage |
| WfmModule | PersonnelModule | 6 | employee_organizational_assignments, employee_supervisors, employees, teams |
| WfmModule | OrganizationModule | 2 | organizational_units, positions |
| WfmModule | ConnectModule | 2 | call_queues, call_records |
| ReportingModule | WfmModule | 4 | absence_reason_codes, activity_types, weekly_schedule_assignments, weekly_schedules |
| ReportingModule | PersonnelModule | 3 | employees, teams |
| ReportingModule | ConnectModule | 1 | call_queues |
| ReportingModule | OperationsModule | 1 | incident_types |
| QualityModule | ConnectModule | 1 | call_queues |
| QualityModule | PersonnelModule | 2 | employees |
| PersonnelModule | OrganizationModule | 3 | organizational_units |
| PersonnelModule | WfmModule | 1 | weekly_schedules |
| OrganizationModule | PersonnelModule | 2 | employee_organizational_assignments, employee_supervisors |
| AnalyticsModule | PersonnelModule | 4 | employee_organizational_assignments, employee_supervisors, employees |

> Nota: QualityModule no aparece con R4 alto porque sus 84 imports a Core son Models (R1), no JOINs directos.

Detalle completo: dependency-map.json (r4).

## 6. Servicios resueltos via contenedor (R5)

7 resoluciones app()/resolve() cross-module a clases concretas (sin contrato compartido):

| Consumidor | Proveedor | Clase | Archivo |
|---|---|---|---|
| ConnectModule | OperationsModule | ReconcileEmployeeAttendanceAction | AutoImportUccxCommand, CuicSyncCommand |
| OperationsModule | PersonnelModule | EvaluateSkillCoverageAction | SkillsHeatmap |
| OperationsModule | WfmModule | WfmOrganizationalScopeService | RealtimeMonitoring |
| ReportingModule | OperationsModule | GenerateMonthlyAttendanceReportAction | GetComplianceStatusAction |
| WfmModule | OperationsModule | GetEmployeePerformanceAction | TeamDashboard |
| WfmModule | OperationsModule | AgentPerformanceService | EmployeePerformanceReport |

Estas son las unicas 7 (R5 baseline). Deben migrarse a contratos en App\Shared\Contracts (F4.2).

## 7. Dependencias circulares (R6)

9 pares de imports reciprocos (modulo A importa B y B importa A):

1. AnalyticsModule <-> OperationsModule
2. AnalyticsModule <-> PersonnelModule
3. CommunicationsModule <-> DocumentationModule
4. ConnectModule <-> OperationsModule
5. CoreModule <-> OrganizationModule
6. CoreModule <-> PersonnelModule
7. DirectoryModule <-> KnowledgeModule
8. OperationsModule <-> PersonnelModule
9. OperationsModule <-> WfmModule

Estos ciclos son el principal objetivo de F4.3. Nota: Analytics<->Personnel y Operations<->Personnel se solapan con Core<->Personnel, formando un subgrafo denso Core-Personnel-Organization-Operations-Wfm-Analytics.

## 8. Shared Kernel (R8)

### 8.1 Eventos de dominio congelados en app/Shared/Events (15)

AdherenceAlertTriggered, AlertTriggered, AttendanceIncidentRegistered, LeaveRequestCreated, LeaveRequestDecision, ScheduleAssignmentUpdated, ShiftSwapAccepted, ShiftSwapApproved, ShiftSwapCancelled, ShiftSwapRejected, ShiftSwapRejectedByPeer, ShiftSwapRequested, ShiftSwapRevoked, SyncFailed, WeeklySchedulePublished.

Propietarios reales: Operations (2), Wfm (9), Connect (1), Core (1?) - ver docs/architecture/shared-kernel-inventory.md. Objetivo F4.4: trasladarlos al modulo propietario.

### 8.2 Imports App\Shared -> App\Modules (16)

Shared/Concerns/Auditable.php -> AuditModule\Models\AuditLog
Shared/Contracts/Quality/* -> QualityModule\Models\* y CoreModule\Models\User
Shared/Events/* -> OperationsModule, WfmModule
Shared/Services/MenuDataService.php -> Core/Personnel/Wfm
Shared/Services/NotificationConfigService.php -> Core
Shared/Support/CallQueueCache.php -> Connect
Shared/Support/Communications/HasContentState.php -> Core

## 9. Superficie publica permitida por modulo

Definicion (ADR-F0-02): la unica superficie compartida legitima entre modulos es App\Shared\Contracts\* + App\Shared\DTOs\* + utilidades transversales de App\Shared. Las clases concretas de App\Modules\{Otro} no son superficie publica permitida; el gate R1/R2 las congela como deuda.

Por modulo, la superficie actualmente consumida cross-module (clases unicas) y su clasificacion:

| Modulo | Clases consumidas cross-module | Tipos | Veredicto de superficie |
|---|---:|---|---|
| AnalyticsModule | 15 | 3 Actions + 12 Models | Proveedor de modelos de capacidad/forecast; deberia exponer via read models |
| AuditModule | 1 | 1 Model (AuditLog) | Proveedor minimo; AuditLog usado por Shared/Concerns/Auditable |
| CommunicationsModule | 1 | 1 Model (Category) | Proveedor minimo |
| ConnectModule | 9 | 7 Models + 1 Enum + 1 Service | Proveedor de telefonia; WebexService consumido directamente (deuda) |
| CoreModule | 3 | 2 Models + 1 Concern | Proveedor central legitimo (User, Role, Auditable) |
| DirectoryModule | 1 | 1 Model (Unit) | Proveedor minimo |
| DocumentationModule | 1 | 1 Model (WikiArticle) | Proveedor minimo |
| FilesystemModule | 3 | 1 Model + 2 Actions | Proveedor de archivos |
| GeoModule | 3 | 3 Models | Proveedor puro (hoja) |
| HelpdeskModule | 0 | - | Sin superficie publica consumida |
| InventoryModule | 0 | - | Sin superficie publica consumida |
| KnowledgeModule | 1 | 1 Model | Proveedor minimo |
| NotificationModule | 0 | - | Sin superficie publica consumida |
| OperationsModule | 11 | 5 Models + 3 Actions + 2 Services + 1 Other | Proveedor de operaciones/metricas |
| OrganizationModule | 7 | 4 Models + 3 Events | Proveedor de estructura + eventos de dominio |
| PersonnelModule | 13 | 7 Models + 3 Actions + 3 Events | Proveedor central de personas |
| QualityModule | 3 | 2 Models + 1 Enum | Proveedor minimo |
| ReportingModule | 1 | 1 Action | Proveedor minimo (GeneratePdfReportAction) |
| WfmModule | 18 | 14 Models + 1 Service + 3 Other | Proveedor denso de WFM |
| WorkflowsModule | 4 | 1 Model + 2 Actions + 1 Event | Proveedor de flujos de aprobacion |

Regla de superficie publica por modulo (a aplicar en F4.2):

- Permitido sin contrato: nada nuevo. Todo acceso cross-module nuevo debe ir por App\Shared\Contracts / App\Shared\DTOs.
- Superficie actual congelada: las clases listadas arriba son la unica superficie consumida hoy; el ratchet R1/R2 impide anadir nuevas.
- Directorios considerados privados (no consumibles cross-module): Livewire/, Http/, Database/, Internal/, Console/, Jobs/ (cuando son infraestructura), Listeners/, Observers/, Policies/, Providers/, Resources/, Routes/, Views/. Solo Actions/, DTOs/, Events/, Models/, Contracts/, Enums/, Concerns/, Queries/, Repositories/, Services/ pueden ser superficie publica, y aun asi deben migrar a contratos en F4.2.
- Internal/ esta vacio en todos los modulos hoy (R7 = 0); se reserva para implementaciones no publicas.

## 10. Resumen de hallazgos clave

1. Acoplamiento centralizado en Core + Personnel. Core (215 entrantes) y Personnel (185) son los proveedores dominantes; casi todos los modulos dependen de ellos.
2. Tres consumidores pesados: Quality (226), Operations (150), Wfm (94) concentran el 65% de los imports salientes.
3. 9 ciclos involucran a Analytics, Operations, Personnel, Wfm, Connect, Core, Organization, Directory, Knowledge, Communications, Documentation.
4. JOINs directos (R4 = 88) se concentran en Inventory (43 refs a Core/Organization/Personnel/Filesystem) y Quality/Operations/Wfm/Reporting.
5. R5 = 7 resoluciones de contenedor a clases concretas - migracion directa a contratos.
6. Shared Kernel (R8) contiene 15 eventos de dominio y 16 imports Shared->Modules - objetivo F4.4.
7. Helpdesk, Inventory, Notification no son proveedores de nadie (0 entrantes); son consumidores terminales.

## 11. Validacion

- Escaner: Tests\Arch\Support\ArchitectureScanner::scan() reproducible.
- Gate arquitectonico: php artisan test --filter=ArchitectureGateTest -> 10 passed (ratchet sin nuevas huellas).
- Suite Arch: php artisan test --testsuite=Arch -> sin regresiones.
- PostgreSQL: la validacion de migraciones/tablas (owners) se basa en docs/roadmap/evidence/F2-S01/schema-audit.json (393 FKs, 209 cross-module).

## 12. Evidencia

- docs/roadmap/evidence/F4-S01/dependency-map.json - volcado completo del escaner (R1-R8 + LAYER).
- tests/Arch/architecture-baseline.json - baseline oficial del ratchet.
- docs/architecture/shared-kernel-inventory.md - inventario de App\Shared.
- docs/adr/ADR-F0-01-reglas-arquitectonicas-ratchet.md, ADR-F0-02-superficie-publica-modular.md, ADR-F0-03-eventos-dominio-shared.md.

Fin del documento.
