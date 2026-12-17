<p align="center">
  <img src="public/img/logo_full.png" alt="OPSIS Logo" width="480"/>
</p>

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel" alt="Laravel 13"/></a>
  <a href="https://livewire.laravel.com"><img src="https://img.shields.io/badge/Livewire-v4-4e56a6?style=for-the-badge&logo=livewire" alt="Livewire 4"/></a>
  <a href="https://fluxui.dev"><img src="https://img.shields.io/badge/Flux_UI-v2-1c1c1c?style=for-the-badge" alt="Flux UI 2"/></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/TailwindCSS-v4-38B2AC?style=for-the-badge&logo=tailwind-css" alt="Tailwind CSS 4"/></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php" alt="PHP 8.3+"/></a>
  <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL-16-336791?style=for-the-badge&logo=postgresql" alt="PostgreSQL"/></a>
</p>

<h3 align="center">
  <strong>OPSIS — El sistema operativo de tu Contact Center</strong>
</h3>

<p align="center">
  Planificación de fuerza de trabajo, telemetría Cisco en tiempo real, calidad, analítica y autogestión de agentes sobre una única fuente de verdad operacional.
</p>

<br>

---

## 🚀 ¿Qué es OPSIS?

**OPSIS** (HorariosWFM) es una plataforma empresarial de **Workforce Management (WFM)** y operaciones para Contact Centers institucionales, construida como un **monolito modular** sobre Laravel 13.

Orquesta de extremo a extremo el ciclo operativo de un Contact Center: desde la planificación semanal de turnos e intradía hasta la reconciliación de asistencia, la evaluación de calidad, las aprobaciones multinivel y la generación de KPIs, con integración nativa a **Cisco UCCX / CUIC / Finesse**.

> Desarrollado para la **Caja de Seguro Social de Panamá**.

---

## ✨ Capacidades Principales

```mermaid
graph LR
    P[Personnel & Organization] --> W[WFM: Planificación]
    C[Connect: Cisco UCCX/CUIC/Finesse] --> O[Operations: KPIs & Asistencia]
    W --> O
    W --> Q[Quality & Coaching]
    O --> A[Analytics: Forecast & Capacity]
    W --> N[NotificationModule]
    O --> N
    W --> WF[Workflows: Aprobaciones]
```

### 🗓️ Workforce Management (WFM)
- Catálogo de turnos y **planificación semanal** por equipo, empleado y plantilla.
- **Intradía** con períodos aprobados y restricciones `TSTZRANGE` + `EXCLUDE USING GIST` para evitar colisiones.
- **Intercambios de turnos** entre agentes con flujo de aprobación y snapshots auditables.
- Solicitudes de **permisos, vacaciones y ausencias** con validación de saldos y aprobación por niveles.
- Gestión de excepciones, códigos de ausencia y actividades programadas.

### 👁️ Telemetría en Tiempo Real (ConnectModule)
- Integración con **Cisco Finesse, CUIC y UCCX** (polling en vivo + importación de CSV históricos).
- Estados de agentes en tiempo real, transiciones, llamadas, chats y estadísticas de colas.
- Dashboards de agente, generales y de desempeño por equipo.

### 📊 Operaciones y Analítica
- **Reconciliación de asistencia** y generación de incidencias (tardanzas, faltas, adherencia).
- **KPIs operativos**: TMO, SLA por cola, productividad, adherencia y desempeño.
- **BI y Analytics**: forecast, staffing, capacity plan, shrinkage, data mart y dimensiones temporales.
- Reportería descargable en **PDF/XLS**.

### 🎯 Calidad y Mejora Continua (QualityModule)
- Formularios y versiones de evaluación con criterios y *red flags*.
- Sesiones de calibración, acuerdos, discrepancias y resultados.
- Coaching, planes de mejora, compromisos y seguimiento.

### 🤝 Autogestión y Comunicación
- **Employee Hub**: solicitudes, intercambios, historial y gestión de permisos.
- Noticias, encuestas, *shoutouts*, comentarios, menciones y reacciones.
- Helpdesk interno con categorías, SLA y bandeja de tickets.
- Directorio de edificios, unidades y servicios; wiki interna y base de conocimiento.

### 🔔 Motor de Notificaciones (NotificationModule)
- Registro de notificaciones con destinatarios, entregas e idempotencia (`event_key`).
- Entrega multicanal con **Webex** y vinculación de identidades OPSIS ↔ Webex.
- Coexistencia controlada con el flujo legacy de notificaciones in-app/broadcast.

### 🏛️ Núcleo Institucional
- **Organización unificada**: unidades jerárquicas, cargos, ámbitos de acceso por usuario.
- **Normativa y personal**: cumplimiento del Reglamento Interno de Personal 2026 y Ley 462.
- **Workflows**: motor de aprobaciones multinivel con delegaciones.
- **Inventario patrimonial**: bienes, custodia y movimientos.
- **CoreModule**: autenticación Fortify con 2FA, RBAC con jerarquía, auditoría y mantenimiento.

---

## 🧩 Monolito Modular — 20 Módulos

Cada módulo vive en `app/Modules/{Modulo}/` con su propia estructura canónica (`Actions`, `DTOs`, `Events`, `Listeners`, `Livewire`, `Models`, `Observers`, `Policies`, `Providers`, `Resources`, `Routes`) y se registra ordenadamente en `config/modules.php`.

| Ámbito | Módulos |
| :--- | :--- |
| **Base** | `CoreModule`, `OrganizationModule`, `GeoModule`, `PersonnelModule` |
| **Operación** | `OperationsModule`, `ConnectModule`, `WfmModule` |
| **Analítica** | `AnalyticsModule`, `ReportingModule` |
| **Calidad y Soporte** | `QualityModule`, `HelpdeskModule`, `KnowledgeModule`, `DocumentationModule`, `FilesystemModule`, `DirectoryModule` |
| **Comunicación y Flujos** | `CommunicationsModule`, `NotificationModule`, `WorkflowsModule` |
| **Gobernanza y Patrimonio** | `AuditModule`, `InventoryModule` |

---

## 🛠️ Stack Tecnológico

| Capa | Tecnología |
| :--- | :--- |
| **Backend** | PHP 8.3+ · Laravel 13 · Monolito Modular |
| **Frontend** | Livewire 4 · Flux UI 2 · Tailwind CSS 4 · Alpine.js · ApexCharts · Driver.js |
| **Base de datos** | PostgreSQL 16 (`jsonb`, `tstzrange`, constraints nativos) |
| **Colas y caché** | Redis · Laravel Horizon 5 |
| **Tiempo real** | Laravel Reverb · Laravel Echo |
| **Autenticación** | Laravel Fortify (2FA, passkeys, rate limiting) · Sanctum |
| **Autorización** | Spatie Laravel Permission (RBAC con jerarquía) |
| **Dominio** | Spatie Laravel Data (DTOs) |
| **Archivos y PDF** | Spatie Media Library · DomPDF |
| **Observabilidad** | Laravel Pulse · Pail · Auditoría propia |
| **Testing y calidad** | Pest 4 · Pint |
| **Respaldo** | Spatie Laravel Backup |

---

## ⚡ Puesta en Marcha

### Requisitos
- PHP 8.3+ con extensiones habituales (pdo_pgsql, redis, etc.)
- Composer y Node.js 20+
- PostgreSQL 16 y Redis

### Instalación rápida

```bash
# Clonar
git clone <repo-url> legacy-opsis
cd legacy-opsis

# Dependencias
composer install
npm install

# Entorno
cp .env.example .env
php artisan key:generate

# Configurar conexión PostgreSQL y Redis en .env, luego:
php artisan migrate --seed

# Desarrollo (servidor + queue + logs + Vite)
composer run dev
```

### Comandos útiles

```bash
php artisan test --compact        # Ejecutar la suite de pruebas
vendor/bin/pint --format agent    # Formatear código PHP
npm run build                     # Compilar assets para producción
php artisan route:list            # Inspeccionar rutas
```

---

## 📚 Documentación

La documentación técnica y funcional vive en `docs/`:

- `docs/project-analysis.md` — Visión general y arquitectura modular.
- `docs/modules/` — Documentación por módulo (Core, Personnel, WFM, Connect).
- `docs/adr/` — Decisiones de arquitectura (organización, acceso, permisos).
- `docs/architecture/` — Consolidación, notificaciones, auditorías de fases.
- `docs/technical/bi-audit/` — Auditoría semántica BI y conciliación Cisco.
- `DESIGN.md` — Sistema de diseño visual (Control Tower WFM).
- `AGENTS.md` — Convenciones de desarrollo y flujo de trabajo.

---

## 🔒 Licencia y Seguridad

Desarrollo y software propietario — **Caja de Seguro Social de Panamá**. Todos los derechos reservados. Entorno corporativo privado y de alta seguridad. 2026.
