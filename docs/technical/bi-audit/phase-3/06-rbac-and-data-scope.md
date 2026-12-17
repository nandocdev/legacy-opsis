# 06 — RBAC y alcance de datos (diseño)

Objetivo: `app/Modules/AnalyticsModule/Policies/BiPolicy.php` + registro en `ModuleServiceProvider` (patrón `ReportingModule/Providers/ModuleServiceProvider.php:27` + `Livewire::component`). Rutas `/bi/*` con `->can('bi.*')` y `authorize()` en `mount()`.

## Permisos (evaluación vs existentes)
| Propuesto | Existe equivalente | Decisión |
|---|---|---|
| `bi.view` | `analytics.view:160` (ver dashboards) | **Crear** `bi.view` (ámbito BI con scope); mantener `analytics.view` como lectura genérica legacy |
| `bi.executive.view` | `reports.scorecard` (coordinator/chief/director) | **Crear** (scorecard ≠ BI con comparación/atribución histórica) |
| `bi.agent.detail.view` | `reports.performance.agent.view` (sup/coor/chief/dir) | **Crear** (detalle individual con PII y sesiones exige alcance propio) |
| `bi.ranking.config.manage` | ninguno | **Crear** (Fase 6; hoy nadie lo tiene) |
| `bi.reprocess` | ninguno | **Crear** (admin/wfm; dispara runs hijos auditados) |
| `bi.export` | `reports.export:176` (sup/coor/chief/dir) | **Reutilizar `reports.export`**; no crear `bi.export` |

## Matriz (roles reales del seeder `:328-337`; no existe rol "analista" → pendiente, usar `wfm`)
| Capacidad | Permiso | admin | wfm | director | chief | coordinator | supervisor | operator | auditor |
|---|---|---|---|---|---|---|---|---|---|
| Ver BI | `bi.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ⏳ pendiente |
| Ejecutivo global | `bi.executive.view` | ✅ | ✅ | ✅ | ✅ | según alcance | ❌ | ❌ | ❌ |
| Detalle individual | `bi.agent.detail.view` | ✅ | ✅ | según permiso | ✅ equipo | ✅ equipo | ✅ subalternos | propio⏳ | ❌ |
| Configurar ranking | `bi.ranking.config.manage` | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Reprocesar | `bi.reprocess` | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Exportar | `reports.export` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ⏳ |

## Alcance (`BiPolicy::scopeFilters`, servidor, estilo `ReportPolicy.php:139`)
- Global: admin/wfm (`accessibleUnitIds=null`, `allowedEmployeeIds=null`).
- Dirección: unidades asignadas + descendientes (`GetOrganizationalDescendantsQuery`), sin detalle PII salvo permiso.
- Coordinador/supervisor: `allowedEmployeeIds` = subordinados (jerarquía + `TeamMember` vigente a la fecha del hecho, no actual).
- Operador: solo propio (`employeeId=self`, pendiente de definir caso de uso).
- Regla histórica obligatoria: el alcance se evalúa contra la adscripción vigente **a cada fecha del rango** (`activeAt`+snapshot), no la actual.
- Exportaciones: mismos filtros firmados (`filtersSignature`, patrón `ReportGenerator.php:475`) y mismo scope; PII (`phone_number`, `ani`) excluida salvo perfil autorizado.
