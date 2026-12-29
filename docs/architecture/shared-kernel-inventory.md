# Inventario y pureza de `app/Shared` (Sprint 3.2)

**Fecha:** 2026-12-29  
**Base:** `develop` @ `8c30c93`  
**Fuente:** escaneo estático (`tests/Arch/Support/ArchitectureScanner.php`) + inventario de archivos PHP.

## 1. Inventario actual (101 archivos PHP)

| Capa | Archivos | Evaluación |
|---|---:|---|
| `Contracts/` | 26 | Superficie pública permitida (interfaces entre módulos; algunas referencian Models de módulo → deuda R8) |
| `DTOs/` | 23 | Contratos de transferencia compartidos |
| `Support/` | 19 | Utilidades transversales; `CallQueueCache` importa `ConnectModule\Models\CallQueue` y `Communications/HasContentState` importa `CoreModule\Models\User` (deuda R8) |
| `Events/` | 15 | **Deuda R8:** eventos de dominio de Wfm/Operations/Connect congelados en Shared |
| `Services/` | 3 | `MenuDataService` y `NotificationConfigService` importan Models de módulos (deuda R8); `IdempotencyService` transversal |
| `Console/` | 2 | Comandos de mantenimiento transversal |
| `Helpers/` | 2 | Helpers globales |
| `Concerns/` | 2 | `Auditable` importa `AuditModule\Models\AuditLog` (deuda R8); `HasEncryptedAttributes` |
| `Notifications/` | 2 | Base de notificaciones + concern Webex |
| `Http/` | 2 | Middlewares transversales (2FA/password) |
| `Infrastructure/` | 1 | Cliente Cisco Finesse |
| `Models/` | 1 | `BaseModel` |
| `Providers/` | 1 | `AbstractModuleServiceProvider` |
| `Enums/` | 1 | `NotificationType` |
| `Exceptions/` | 1 | `ModuleBoundaryViolation` |

## 2. Violaciones R8 congeladas en baseline

### 2.1 Eventos de dominio en `app/Shared/Events` (15)
`AdherenceAlertTriggered`, `AlertTriggered`, `AttendanceIncidentRegistered`, `LeaveRequestCreated`, `LeaveRequestDecision`, `ScheduleAssignmentUpdated`, `ShiftSwapAccepted`, `ShiftSwapApproved`, `ShiftSwapCancelled`, `ShiftSwapRejectedByPeer`, `ShiftSwapRejected`, `ShiftSwapRequested`, `ShiftSwapRevoked`, `SyncFailed`, `WeeklySchedulePublished`.

### 2.2 Imports `App\Shared\* → App\Modules\*` (16)
- `Shared/Concerns/Auditable.php` → `AuditModule\Models\AuditLog`.
- `Shared/Contracts/Quality/CriteriaRepositoryInterface.php` → `QualityModule\Models\Criteria`, `CriteriaVersion`.
- `Shared/Contracts/Quality/EvaluationRepositoryInterface.php` → `CoreModule\Models\User`, `QualityModule\Models\Evaluation`.
- `Shared/Events/AlertTriggered.php` → `OperationsModule\Alerts\Models\AlertEvent`, `AlertRule`.
- `Shared/Events/AttendanceIncidentRegistered.php` → `OperationsModule\Models\AttendanceIncident`.
- `Shared/Events/ScheduleAssignmentUpdated.php` → `WfmModule\Models\WeeklyScheduleAssignment`.
- `Shared/Services/MenuDataService.php` → `CoreModule\Models\User`, `PersonnelModule\Models\Employee`, `WfmModule\Models\LeaveRequest`, `WfmModule\Models\ShiftSwapRequest`.
- `Shared/Services/NotificationConfigService.php` → `CoreModule\Models\NotificationConfig`.
- `Shared/Support/CallQueueCache.php` → `ConnectModule\Models\CallQueue`.
- `Shared/Support/Communications/HasContentState.php` → `CoreModule\Models\User`.

## 3. Regla del gate
- No se añaden nuevos eventos en `Shared/Events` ni nuevos imports `Shared → Modules`.
- Los eventos nuevos viven en el módulo propietario; si cruzan módulos, se define contrato explícito (ADR-F0-02/ADR-F0-03).
- La reducción de estas 15+16 huellas es objetivo de Fase 4 (ADR-F0-03).
