# Análisis del Proyecto: legacy-opsis

## Visión General

**legacy-opsis** es una aplicación Laravel enterprise diseñada para la gestión operativa de centros de contacto y fuerza de trabajo. La arquitectura se basa en un patrón modular con **18 módulos** independientes, cada uno con sus propias rutas, controladores, Livewire components, modelos y recursos.

## Arquitectura del Sistema

### Estructura Modular

La aplicación organiza funcionalidades en módulos independientes con dependencias claras:

**Módulos Base (sin dependencias):**
- `CoreModule` - Autenticación, RBAC (roles/usuarios), configuración del sistema
- `OrganizationModule` - Direcciones, departamentos, cargos
- `GeoModule` - Provincias, distritos, corregimientos
- `PersonnelModule` - Empleados, equipos, asignaciones

**Módulos de Operaciones:**
- `OperationsModule` - KPIs, dashboards, análisis de productividad
- `WfmModule` - Turnos, planificación, swaps, gestión de actividades (núcleo empresarial)
- `ConnectModule` - Integración Cisco UCCX/CUIC/Finesse, llamadas, colas

**Módulos de Comunicación y Auditoría:**
- `CommunicationsModule` - Noticias, encuestas, shoutouts, comentarios
- `AuditModule` - Logging de auditoría, exportación

**Módulos Adicionales:**
- `WfmModule` - Turnos, planificación semanal, swaps, permisos, intradía
- `ReportingModule` - Reportes descargables PDF/XLS
- `HelpdeskModule` - Tickets de soporte, SLA, bandeja
- `DocumentationModule` - Wiki/documentación interna
- `FilesystemModule` - Archivos, carpetas, descargas, cuotas
- `KnowledgeModule` - Base de conocimiento operativo
- `QualityModule` - Evaluación de calidad de llamadas
- `AnalyticsModule` - Forecast, Staffing, Capacity, Shrinkage, Data Mart, KPIs
- `DirectoryModule` - Edificios, ubicaciones, servicios, contactos
- `WorkflowsModule` - Motor de aprobaciones multinivel

### Orden de Carga de Módulos

Los módulos se cargan en `config/modules.php` en orden dependencial:
1. CoreModule (base: auth, RBAC, usuarios)
2. OrganizationModule, GeoModule, PersonnelModule (dependen de Core)
3. OperationsModule, ConnectModule (dependen de Personnel)
4. CommunicationsModule, AuditModule
5. WfmModule (depende de Personnel + Connect - núcleo empresarial)
6. ReportingModule
7. HelpdeskModule, DocumentationModule, FilesystemModule, KnowledgeModule, QualityModule
8. AnalyticsModule (depende de Operations + WFM)
9. DirectoryModule, WorkflowsModule

## Tecnologías y Dependencias

### Núcleo Laravel
- **Laravel 13** - Framework PHP
- **PHP 8.3+**

### Autenticación y Autorización
- **Laravel Fortify** - Autenticación (login, registro, reset password, email verification, 2FA)
- **Spatie Laravel Permission** - RBAC (roles y permisos con gate antes para super-admins)
- **Laravel Sanctum** - Autenticación API

### Frontend y Real-time
- **Livewire 4** - Interfaces reactivas en PHP sin JavaScript
- **Flux UI** - Componentes de interfaz para Livewire
- **Laravel Reverb** - Broadcasting en tiempo real
- **Laravel Horizon 5** - Monitoreo y gestión de colas Redis

### Almacenamiento y Medios
- **spatie/laravel-medialibrary** - Gestión de archivos y conversiones
- **laravel/tinker** - Interacción PHP interactiva

### Otras Dependencias
- **predis/predis** - Cliente Redis
- **laravel/prompts** - Prompts de consola
- **laravel/pulse** - Monitoreo de aplicación
- **barryvdh/laravel-dompdf** - Generación de PDFs

## Módulo CoreModule - El Fundamento

### Características Principales
- **Autenticación y Autorización**: Login via Fortify, roles y permisos via Spatie
- **Gestión de Usuarios**: CRUD completo de usuarios con permisos granulares
- **Gestión de Roles**: Listado y asignación de roles del sistema
- **Configuración del Sistema**: Mantenimiento y configuraciones administrativas
- **Notificaciones**: Panel de historial de notificaciones

### Rutas Principales
- `/notifications` - Historial de notificaciones
- `/admin/users` - Gestión de usuarios (listar, crear, editar)
- `/admin/roles` - Gestión de roles
- `/admin/system/maintenance` - Mantenimiento del sistema

## Módulo ConnectModule - Integración Cisco

### Propósito
Conectar la aplicación con sistemas Cisco UCCX, CUIC y Finesse para integración de telefonía y centro de contacto.

### Endpoints API Principales
- `POST /api/contact-center/calls/start` - Iniciar registro de llamada
- `PUT /api/contact-center/calls/{id}/complete` - Completar llamada
- `PUT /api/contact-center/calls/{id}/close` - Cerrar llamada
- `GET /api/contact-center/calls/by-agent` - Llamadas por agente
- `POST /api/contact-center/recordings` - Subir grabaciones
- `GET /api/contact-center/cisco/agent-snapshot` - Captura de estado de agentes

### Componentes Livewire
- `AgentDashboard` - Panel del agente en tiempo real
- `GeneralDashboard` - Panel general de contacto
- `ListCallQueues` - Catálogo de colas
- `ListCallRecords` - Historial de llamadas
- `ListChannels` - Catálogo de canales
- `ListCaseSubtypes` - Catálogo de subtipos

## Módulo WfmModule - Gestión de Fuerza de Trabajo

### Características Principales
- **Gestión de Turnos**: Configurar tipos de turno y horarios
- **Planificación Semanal**: Planificación de equipos por semana
- **Solicitudes de Swap**: Intercambio de turnos entre agentes
- **Solicitudes de Licencia**: Solicitudes de permiso por tipo
- **Gestión de Estados**: Estados de agentes (disponible, en llamada, etc.)
- **Actividades Programadas**: Actividades programadas y excepciones
- **Dashboard del Equipo**: Visibilidad del estado del equipo

### Rutas Principales
- `/schedules/my-schedule` - Programa personal del operador
- `/schedules/my-day` - Programa del día
- `/schedules/my-team` - Programa del equipo
- `/schedules/swap-request` - Solicitud de intercambio de turno
- `/schedules/leave-request` - Solicitud de licencia
- `/wfm-approvals` - Aprobaciones WFM
- `/manager-approvals` - Aprobaciones del manager

## Módulo OperationsModule - Paneles Operativos

### Paneles y Dashboards
- `ControlTowerDashboard` - Panel de control ejecutivo
- `StaffingDashboard` - Dashboard de personal
- `KpiDashboard` - Indicadores clave de rendimiento
- `CapacityDashboard` - Dashboard de capacidad
- `ShrinkageDashboard` - Dashboard de shrinkage (tiempo no productivo)
- `RealtimeMonitoring` - Monitoreo en tiempo real
- `AdvancedProductivityDashboard` - Dashboard de productividad avanzado
- `TrendsDashboard` - Dashboard de tendencias
- `SkillsHeatmap` - Mapa de calor de habilidades
- `PerformanceScorecard` - Cuadrante de puntuación de desempeño
- `AgentPerformanceDashboard` - Desempeño por agente
- `TeamPerformanceSummary` - Resumen de desempeño del equipo

### Rutas Principales
- `/operations/dashboard` - Panel principal de operaciones
- `/operations/kpis` - Indicadores clave
- `/operations/staffing` - Análisis de staffing
- `/operations/capacity` - Análisis de capacidad
- `/operations/shrinkage` - Análisis de shrinkage
- `/operations/realtime` - Monitoreo en tiempo real

## Flujo de Datos y Integración

### Arquitectura de Colas (Horizon)
La aplicación usa Horizon 5 para monitorear trabajadores colas Redis:

**Supervisores configurados:**
- `supervisor-1`: Colas `default`, `notifications` (auto-scaling por tiempo)
- `supervisor-wfm`: Cola `wfm-heavy` (cargas intensivas WFM, 5 procesos, timeout 300s)
- `supervisor-realtime`: Cola `realtime-sync` (sync de estados Cisco, timeout 180s)

**Umbrales de espera:**
- `redis:default`: 60 segundos
- `redis:wfm-heavy`: 120 segundos (mayor tolerancia)
- `redis:notifications`: 30 segundos
- `redis:realtime-sync`: 30 segundos

### Integración Cisco Flow
1. **CiscoFinesseController** obtiene snapshots de estado de agentes
2. **Realtime sync** actualiza estados en tiempo real
3. **AgentDashboard** muestra estado actual de agentes y colas
4. **CallRecordController** gestiona el ciclo de vida de llamadas (start/complete/close)
5. Datos fluyen a OperationsModule dashboards para KPIs

## Patterns de Diseño

### Autenticación
- Guard `web` para routes normales
- Middleware `auth` y `verified` en routes principales
- Gate antes para permisos de super-admin en Spatie
- Two-factor authentication configurado (confirm + confirmPassword)

### Modularidad
- Cada módulo autónomo con sus propias rutas Livewire
- Providers de servicio registrados automáticamente en AppServiceProvider
- Configuración centralizada en `config/modules.php`
- Dependencias explícitas entre módulos

### UI con Livewire/Flux
- Componentes Livewire para toda la interacción
- Componentes FluxUI para consistencia visual
- Navegación mediante rutas Livewire
- Formularios validados server-side

### Reportes
- PDF generation via laravel-dompdf
- Reportes programados y bajo demanda
- Reportes de desempeño por empleado

## Convenios de Código

### PHP
- Corchetes obligatorios en estructuras de control
- Promoción de propiedades en constructores de PHP 8
- Declaraciones de tipo de retorno explícitas
- Mayúsculas en claves de Enum

### Frontend
- Tailwind CSS v4 para estilos
- Lucide Icons (stroke 1.75)
- Inter como fuente principal
- Diseño desktop-first (≥1280px)

### Accesibilidad
- WCAG 2.1 AA objetivo
- Contraste 4.5:1 mínimo
- Enfoque de teclado visible (2px offset)
- Navegación completamente por teclado

## Resumen

**legacy-opsis** es un sistema empresarial completo para gestión de fuerza de trabajo en centros de contacto, combinando:
- ✅ Gestión de usuarios y permisos
- ✅ Integración con sistemas telefónicos Cisco
- ✅ Planificación y gestión de turnos
- ✅ Dashboards operativos en tiempo real
- ✅ KPIs y métricas de performance
- ✅ Reportes PDF bajo demanda
- ✅ Monitoreo de colas via Horizon
- ✅ Arquitectura modular y mantenible

La aplicación está optimizada para alta densidad de información, diseño desktop-first y enfoque en eficiencia operativa, cumpliendo principios de diseño Material Design 3 con paleta Slate neutral y énfasis en legibilidad y consistencia.