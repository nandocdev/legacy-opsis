---
name: skill-router
description: >
  Orquestador que selecciona y encadena los skills de .opencode/skills según
  las acciones a ejecutar (arquitectura, implementación, UI, pruebas, revisión,
  depuración, despliegue, documentación o incidentes).
---

# Skill Router (Orquestador)

Antes de ejecutar cualquier acción, identifica todas las categorías aplicables a la solicitud y **lee obligatoriamente** el `SKILL.md` correspondiente antes de producir código, análisis o cambios.

## Matriz de Enrutamiento por Acción

| Acción / Contexto de la tarea | Skill obligatorio | Archivo |
| :--- | :--- | :--- |
| Evaluar tecnologías, trade-offs o redactar un ADR | `architecture` | `.opencode/skills/architecture/SKILL.md` |
| Diseñar arquitectura de módulos, APIs o modelado de datos | `system-design` | `.opencode/skills/system-design/SKILL.md` |
| Implementar o refactorizar código de forma incremental/TDD | `ub-mode` | `.opencode/skills/ub-mode/SKILL.md` |
| Crear, modificar o refactorizar vistas Blade / Livewire / FluxUI | `ui-design` | `.opencode/skills/ui-design/SKILL.md` |
| Definir estrategia, pirámide o plan de pruebas | `testing-strategy` | `.opencode/skills/testing-strategy/SKILL.md` |
| Revisar cambios, PR o diff (seguridad, N+1, correctitud) | `code-review` | `.opencode/skills/code-review/SKILL.md` |
| Auditar, categorizar o priorizar deuda técnica | `tech-debt` | `.opencode/skills/tech-debt/SKILL.md` |
| Reproducir, aislar y corregir errores o regresiones | `debug` | `.opencode/skills/debug/SKILL.md` |
| Atender caídas de producción, triaje o postmortem | `incident-response` | `.opencode/skills/incident-response/SKILL.md` |
| Verificar requisitos previos antes de desplegar | `deploy-checklist` | `.opencode/skills/deploy-checklist/SKILL.md` |
| Redactar o actualizar READMEs, runbooks o docs técnicas | `documentation` | `.opencode/skills/documentation/SKILL.md` |
| Generar resumen diario (yesterday / today / blockers) | `standup` | `.opencode/skills/standup/SKILL.md` |

## Reglas de Encadenamiento

1. **Múltiples acciones = múltiples skills:** Si una tarea requiere diseñar, implementar UI, probar y revisar, lee y aplica cada skill en orden según la fase.
2. **Lectura previa obligatoria:** Nunca asumas el contenido de un skill; léelo antes de ejecutar la acción asociada.
3. **Precedencia del proyecto:** Las reglas de `AGENTS.md` (flujo de 5 fases y arquitectura modular) siempre tienen prioridad si hubiera conflicto.
