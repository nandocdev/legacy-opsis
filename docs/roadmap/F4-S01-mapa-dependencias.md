# F4-S01 - Mapa de dependencias (evidencia)

**Fecha:** 2026-12-30
**Fase:** 4 - Desacoplamiento modular
**Sprint:** 4.1 - Mapa de dependencias
**Base:** develop @ 8c30c93 (rama feat/4.1-mapa-dependencias)
**Estado:** completado

## 1. Tareas del sprint

- [x] **Construir matriz de dependencias de los 18 (20 reales) modulos.** Matriz 20x20 en docs/architecture/module-dependency-matrix.md (seccion 2) + evidence/F4-S01/dependency-map.json.
- [x] **Identificar modulos proveedores y consumidores.** Seccion 3 de la matriz: Core (215) y Personnel (185) dominan; Quality (226), Operations (150), Wfm (94) son los mayores consumidores.
- [x] **Clasificar imports por tipo: Models, Actions, Services, Events, DTOs y Contracts.** R1 = 655 (Models); R2 = 71 (Actions 30, Services 4, Events 7, Enums 4, Concerns 3, otros 23).
- [x] **Identificar relaciones Eloquent cross-module.** R3 = 119 (seccion 4); 100% belongsTo salvo 2 morph.
- [x] **Identificar JOINs directos entre tablas de distintos modulos.** R4 = 88 (seccion 5); concentrados en Inventory y Operations/Wfm/Reporting.
- [x] **Identificar servicios resueltos mediante app().** R5 = 7 (seccion 6).
- [x] **Identificar dependencias circulares.** R6 = 9 pares (seccion 7).
- [x] **Definir superficie publica permitida para cada modulo.** Seccion 9 de la matriz: solo App\Shared\Contracts + App\Shared\DTOs + utilidades transversales; superficie actual congelada por ratchet.

## 2. Definiciones y baseline actual

Baseline arquitectonico oficial (tests/Arch/architecture-baseline.json), sin cambios en este sprint (solo analisis/documentacion):

| Regla | Descripcion | Baseline |
|---|---|---:|
| R1 | Imports cross-module de Models | 655 |
| R2 | Imports cross-module de otros simbolos | 71 |
| R3 | Relaciones Eloquent cross-module | 119 |
| R4 | Accesos directos a tablas cross-module | 88 |
| R5 | Resoluciones de contenedor cross-module concretas | 7 |
| R6 | Pares de imports reciprocos (circulares) | 9 |
| R7 | Acceso a Internal ajeno | 0 (estricto) |
| R8 | Eventos de dominio en Shared / imports Shared->Modules | 15 / 16 |
| LAYER | Dependencias hacia capas incorrectas | 0 (estricto) |

Pares circulares (R6): Analytics<->Operations, Analytics<->Personnel, Communications<->Documentation, Connect<->Operations, Core<->Organization, Core<->Personnel, Directory<->Knowledge, Operations<->Personnel, Operations<->Wfm.

## 3. Pruebas y validacion

- php artisan test --filter=ArchitectureGateTest -> 10 passed (31 assertions).
- php artisan test --testsuite=Arch -> sin regresiones (ratchet intacto).
- El sprint no introduce cambios de codigo en modulos; solo documentacion y evidencia JSON. No se modifico el baseline.
- Validacion de owners de tablas basada en docs/roadmap/evidence/F2-S01/schema-audit.json (PostgreSQL).

## 4. Evidencia

- docs/architecture/module-dependency-matrix.md
- docs/roadmap/evidence/F4-S01/dependency-map.json
- tests/Arch/architecture-baseline.json
- docs/architecture/shared-kernel-inventory.md
- docs/adr/ADR-F0-01-reglas-arquitectonicas-ratchet.md
- docs/adr/ADR-F0-02-superficie-publica-modular.md
- docs/adr/ADR-F0-03-eventos-dominio-shared.md

## 5. Pendientes derivados (Fase 4)

- F4.2: definir contratos de lectura/escritura, DTOs de intercambio, Queries/Read Models; sustituir accesos directos a Models de otros modulos.
- F4.3: desacoplar grupos (Reporting, Analytics, Quality, Operations, Notification, Wfm, Core/Organization).
- F4.4: clasificar App\Shared, trasladar los 15 eventos de dominio fuera de Shared/Events, eliminar los 16 imports Shared->Modules, revisar AbstractModuleServiceProvider.

## 6. Riesgos y desviaciones

- La documentacion previa listaba 18 modulos; existen 20 reales (InventoryModule, NotificationModule). La matriz cubre los 20.
- Las cifras son pares archivo.clase (huellas), no clases unicas; las clases unicas consumidas son 153.
- No se modifico codigo de produccion ni baseline; el sprint es puramente de analisis y documentacion.
