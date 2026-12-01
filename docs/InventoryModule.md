# **InventoryModule — Diseño funcional y modelo de datos definitivo**

**Propuesta consolidada para OPSIS / Workforce Management**

El `InventoryModule` se define como un módulo de **gestión patrimonial y control de bienes institucionales individualizados**, orientado a registrar, localizar, asignar, transferir, inspeccionar y mantener la trazabilidad de los activos.

Las cuatro decisiones adoptadas determinan su alcance:

| Decisión           | Definición                                                        |
| ------------------ | ----------------------------------------------------------------- |
| Tipo de inventario | Individualizado — cada bien tiene su propio registro e identidad. |
| Transferencias     | Condicionales — aprobación según el tipo de cambio.               |
| Custodia           | Empleado o unidad organizativa.                                   |
| Documentos         | Sí — documentos de respaldo asociados a activos y operaciones.    |

**Principio rector**

El sistema debe permitir responder en cualquier momento: qué bienes existen, dónde están, quién los tiene bajo custodia, a qué unidad pertenecen operativamente, en qué condición se encuentran, qué cambios han sufrido y qué documentos respaldan esos cambios.

# **1. Definición del módulo**

## **1.1. Nombre y propósito**

| Elemento         | Definición                                                                                    |
| ---------------- | --------------------------------------------------------------------------------------------- |
| Nombre           | InventoryModule                                                                               |
| Nombre funcional | Gestión de Inventario Institucional                                                           |
| Dominio          | Gestión patrimonial y control de activos                                                      |
| Tipo             | Módulo administrativo y operativo                                                             |
| Naturaleza       | Registro individual de bienes                                                                 |
| Usuarios         | Administradores, responsables de inventario, coordinadores, custodios y auditores autorizados |
| Dependencias     | OrganizationModule, PeopleModule, IdentityModule y FilesModule (si existe o se implementa)    |

## **1.2. Objetivo**

Administrar el ciclo de vida de los bienes institucionales mediante un registro individualizado, un control de su ubicación física y organizativa, asignaciones de custodia, transferencias, mantenimiento, verificaciones físicas, documentación y baja patrimonial.

## **1.3. Alcance funcional**

**Registro patrimonial**

Identificación y caracterización individual de cada bien.

**Custodia**

Asignación a empleados o unidades organizativas.

**Transferencias**

Control de cambios de custodio, unidad o ubicación.

**Localización**

Control de ubicación física y adscripción organizativa.

**Mantenimiento**

Registro de daños, reparaciones y revisiones.

**Auditoría física**

Verificación de existencia, condición y localización.

**Documentación**

Actas, facturas, evidencias y documentos de respaldo.

**Reportes**

Indicadores, consultas y reportes patrimoniales.

## **1.4. Exclusiones del alcance inicial**

Para mantener un módulo manejable, el MVP no debe convertirse en un sistema contable o de compras.

- Gestión de compras y órdenes de compra.
- Contabilidad general.
- Cálculo de depreciación contable.
- Gestión de almacenes de consumibles.
- Control de inventario por cantidades.
- Gestión de proveedores como dominio propio.
- Gestión de contratos de adquisición.
- Gestión de seguros patrimoniales.

Estos procesos podrán integrarse posteriormente sin comprometer el núcleo patrimonial.

# **2. Conceptos fundamentales del dominio**

El diseño debe evitar que diferentes conceptos patrimoniales se confundan entre sí.

## **2.1. Diferenciación de conceptos**

| Concepto            | Representa                                      | Ejemplo                         |
| ------------------- | ----------------------------------------------- | ------------------------------- |
| Activo              | El bien físico individualizado                  | Laptop Dell Latitude 5440       |
| Código OPSIS        | Identificador interno del registro              | INV-000125                      |
| Número de activo    | Identificador patrimonial institucional         | 103845                          |
| Custodio            | Quien tiene la responsabilidad directa del bien | María Pérez                     |
| Unidad organizativa | Unidad a la que está adscrito el activo         | Centro de Contactos 199         |
| Ubicación física    | Lugar real donde se encuentra                   | Edificio A, piso 2, oficina 203 |
| Estado operativo    | Situación operativa del bien                    | Asignado                        |
| Condición física    | Estado material observado                       | Bueno                           |
| Asignación          | Registro de custodia vigente o histórica        | Entregado a María Pérez         |
| Transferencia       | Proceso para cambiar el destino del bien        | Transferencia a otra unidad     |
| Movimiento          | Evento histórico registrado en la vida del bien | Cambio de ubicación             |

Separación de responsabilidades

El custodio, la unidad organizativa y la ubicación física no deben ser atributos equivalentes ni intercambiables. Un activo puede estar bajo custodia de un empleado, pertenecer operativamente a una unidad y estar ubicado físicamente en una sede distinta.

## **2.2. Tipos de bienes**

El módulo no debe restringirse a equipos tecnológicos.

[Bilgisayar Alan Yerler İzmir | Nakit Masaüstü Alımı](https://images.openai.com/static-rsc-4/lVcf6E0ydqMx3KQ2pyZ8jZspIb03HDH8h92FyI1JTx0amnc1gVfnhUeBTl-Qo4dPDvIFedhIcumc1leEwGl0NEEIYFCgRlnblqhDvlDxnAcJWvSEuxKJJnKpm5bifMfcHWMzidjtPaSDC_zN8mfnHDUDaWjXFb6aIhLZI-GHrPw?purpose=inline)

**Equipos tecnológicos**

Computadoras, laptops, servidores, impresoras, monitores.

[Impulse 1600mm Straight Office Desk Oak Top White Cantilever Leg with 2 Drawer Mobile Pedestal and Ezra Black BUND1303](https://images.openai.com/static-rsc-4/J9yWwAYYYwdGBpnUnDgNu5SQ4eR5OtWKJrjVGODFbOwEmw72PjR1yo6SjFey_PoyGEHQ05PrODnEA1QVuDqOHO3jviyuMNF06LErO_7C3B7_i5UBK4KgrM66G1zl5p6PnGidEDfVisQipy4zCaTPu7eyqLrZmkmket294xyLQDw?purpose=inline)

**Mobiliario**

Escritorios, sillas, archivadores, mesas, estanterías.

[Black Panasonic KX-NT543 24 Key VoIP Telephone](https://images.openai.com/static-rsc-4/7j6buEkF0GXTBggyT3h4wMGYsotbwW3oo9Dkva08qK4X8XQF4M3PqKk_2dGJUSBJLE2WraSNAyAADQ_oI6qAml_G-xLOEHLHxQRk21Gn4954MhPUIpob1_G_he6GIF4cgE5izGN2nlUMgwDUSbGIInfLDpk5w51lp_HkprGjB8w?purpose=inline)

**Comunicaciones**

Teléfonos, equipos de comunicación, accesorios especializados.

[Printer & Ink Cartridge Recycling Program | Epson US](https://images.openai.com/static-rsc-4/OQjLNJE9QcJMempJ87jy1EH26x-ZBdqCtGnrts3qEz-auD8bDKo60Bbybp9MEfUUMOMiV8_3kzwayoujQN77iGczZhviUb-YC68B_MkveAvI3jiGIcNjWbLj_7hJ8euTV79HZ7COv4rWAjFQ7RzYrDS0ggWvdI-gQh618ymtKHQ?purpose=inline)

**Equipos de oficina**

Proyectores, escáneres, equipos audiovisuales y similares.

La clasificación debe ser administrable y no codificada rígidamente en la lógica del módulo.

# **3. Arquitectura funcional**

## **3.1. Mapa funcional**

\#chatgpt-mermaid-\_r_6ba\_ :is(.node,.pele-node).success :is(rect,circle,ellipse,polygon,path):where(:not(.label \*)) {fill:#f2f9f2;stroke:#e6f4e6}#chatgpt-mermaid-\_r_6ba\_ :is(.node,.pele-node).success [fill="none"]\:where(:not(.label \*)) {fill:none}#chatgpt-mermaid-\_r_6ba\_ :is(.node,.pele-node).success [stroke="none"]\:where(:not(.label \*)) {stroke:none}#chatgpt-mermaid-\_r_6ba\_ :is(.node,.pele-node).success :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-\_r_6ba\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6ba\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ba\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ba\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6ba\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6ba\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6ba\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6ba\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6ba\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6ba\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ba\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ba\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6ba\_ p{margin:0;}#chatgpt-mermaid-\_r_6ba\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-\_r_6ba\_ .label text,#chatgpt-mermaid-\_r_6ba\_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .node rect,#chatgpt-mermaid-\_r_6ba\_ .node circle,#chatgpt-mermaid-\_r_6ba\_ .node ellipse,#chatgpt-mermaid-\_r_6ba\_ .node polygon,#chatgpt-mermaid-\_r_6ba\_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .rough-node .label text,#chatgpt-mermaid-\_r_6ba\_ .node .label text,#chatgpt-mermaid-\_r_6ba\_ .image-shape .label,#chatgpt-mermaid-\_r_6ba\_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-\_r_6ba\_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .rough-node .label,#chatgpt-mermaid-\_r_6ba\_ .node .label,#chatgpt-mermaid-\_r_6ba\_ .image-shape .label,#chatgpt-mermaid-\_r_6ba\_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-\_r_6ba\_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-\_r_6ba\_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ba\_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ba\_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-\_r_6ba\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ba\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ba\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ba\_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-\_r_6ba\_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-\_r_6ba\_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ba\_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-\_r_6ba\_ .icon-shape,#chatgpt-mermaid-\_r_6ba\_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ba\_ .icon-shape p,#chatgpt-mermaid-\_r_6ba\_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-\_r_6ba\_ .icon-shape .label rect,#chatgpt-mermaid-\_r_6ba\_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ba\_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-\_r_6ba\_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-\_r_6ba\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6ba\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6ba\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6ba\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6ba\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ba\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6ba\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ba\_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ba\_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ba\_ .node tspan[font-weight="normal"],#chatgpt-mermaid-\_r_6ba\_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-\_r_6ba\_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .node rect,#chatgpt-mermaid-\_r_6ba\_ .node circle,#chatgpt-mermaid-\_r_6ba\_ .node ellipse,#chatgpt-mermaid-\_r_6ba\_ .node polygon,#chatgpt-mermaid-\_r_6ba\_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ba\_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-\_r_6ba\_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-\_r_6ba\_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-\_r_6ba\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ba\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}InventoryModuleDashboardGestión de activosAsignaciones y custodiaTransferenciasMantenimientoVerificaciones físicasBajasReportesConfiguraciónRegistroDetalleHistorialAsignaciónDevoluciónSolicitudAprobaciónEjecuciónRegistro de incidenciaReparaciónVerificaciónDiscrepancias

## **3.2. Estructura del menú**

**Inventario**

- Dashboard
- Bienes
  - Listado de bienes
  - Registrar bien
  - Detalle del bien
- Custodia
  - Asignaciones
  - Devoluciones
  - Historial de custodia
- Transferencias
  - Transferencias
  - Solicitar transferencia
  - Pendientes de aprobación
- Mantenimiento
  - Incidencias y reparaciones
- Verificación física
  - Jornadas de verificación
  - Discrepancias
- Bajas
  - Solicitudes de baja
  - Bienes dados de baja
- Reportes
- Configuración
  - Categorías
  - Marcas
  - Ubicaciones
  - Parámetros de inventario

El detalle del activo no necesariamente debe aparecer como una entrada de menú; se accede desde el listado o desde otras operaciones.

# **4. Diseño funcional por procesos**

## **4.1. Registro y administración de bienes**

Objetivo: registrar y administrar individualmente todos los bienes institucionales.

### **Operaciones**

- Registrar un bien.
- Editar información.
- Consultar detalles.
- Buscar y filtrar.
- Clasificar.
- Identificar duplicados.
- Activar o desactivar categorías.
- Consultar historial.
- Adjuntar documentos.
- Generar código interno.
- Generar etiqueta QR opcional en una fase posterior.

### **Información del activo**

| Campo                | Obligatorio | Descripción                  |
| -------------------- | ----------- | ---------------------------- |
| Código interno       | Sí          | Identificador OPSIS único    |
| Número patrimonial   | No\*        | Número institucional o placa |
| Categoría            | Sí          | Tipo de bien                 |
| Descripción          | Sí          | Descripción del bien         |
| Marca                | No          | Fabricante o marca           |
| Modelo               | No          | Modelo comercial             |
| Serie                | No          | Número serial                |
| Unidad organizativa  | Sí          | Adscripción operativa        |
| Ubicación física     | Sí          | Localización                 |
| Responsable/custodio | No          | Empleado o unidad            |
| Fecha de adquisición | No          | Fecha de adquisición         |
| Valor de adquisición | No          | Valor histórico              |
| Condición            | Sí          | Estado físico                |
| Estado operativo     | Sí          | Estado funcional             |
| Observaciones        | No          | Notas adicionales            |
| Documentos           | No          | Archivos de respaldo         |

\* El número patrimonial institucional puede ser obligatorio según las políticas de la organización, pero el módulo debe permitir su ausencia cuando se registre un bien sin placa, pendiente de regularización o que no tenga identificación institucional.

### **Estados operativos**

| Estado           | Descripción                   |
| ---------------- | ----------------------------- |
| `available`      | Disponible para asignación    |
| `assigned`       | Bajo custodia                 |
| `in_maintenance` | En mantenimiento o reparación |
| `damaged`        | Dañado y fuera de uso         |
| `lost`           | Reportado como extraviado     |
| `retired`        | Dado de baja                  |

Estos estados no deben mezclarse con el estado físico del bien.

### **Condición física**

| Condición       | Descripción   |
| --------------- | ------------- |
| `new`           | Nuevo         |
| `good`          | Bueno         |
| `fair`          | Regular       |
| `poor`          | Malo          |
| `unserviceable` | Irrecuperable |

### **Regla de negocio**

La condición física es una evaluación material. El estado operativo es la situación administrativa y operativa.

Un bien puede estar en condición regular y seguir asignado, o estar en buen estado físico pero en mantenimiento preventivo.

## **4.2. Asignaciones y custodia**

Objetivo: registrar formalmente quién tiene la responsabilidad del bien y mantener un historial verificable.

### **Tipos de custodio**

**Empleado**

Responsabilidad directa sobre el bien.

**Unidad organizativa**

Responsabilidad institucional cuando no existe custodia personal.

### **Proceso de asignación**

\#chatgpt-mermaid-\_r_6c2\_ :is(.node,.pele-node).success :is(rect,circle,ellipse,polygon,path):where(:not(.label \*)) {fill:#f2f9f2;stroke:#e6f4e6}#chatgpt-mermaid-\_r_6c2\_ :is(.node,.pele-node).success [fill="none"]\:where(:not(.label \*)) {fill:none}#chatgpt-mermaid-\_r_6c2\_ :is(.node,.pele-node).success [stroke="none"]\:where(:not(.label \*)) {stroke:none}#chatgpt-mermaid-\_r_6c2\_ :is(.node,.pele-node).success :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-\_r_6c2\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6c2\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6c2\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6c2\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6c2\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6c2\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6c2\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6c2\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6c2\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6c2\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6c2\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6c2\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6c2\_ p{margin:0;}#chatgpt-mermaid-\_r_6c2\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-\_r_6c2\_ .label text,#chatgpt-mermaid-\_r_6c2\_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .node rect,#chatgpt-mermaid-\_r_6c2\_ .node circle,#chatgpt-mermaid-\_r_6c2\_ .node ellipse,#chatgpt-mermaid-\_r_6c2\_ .node polygon,#chatgpt-mermaid-\_r_6c2\_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .rough-node .label text,#chatgpt-mermaid-\_r_6c2\_ .node .label text,#chatgpt-mermaid-\_r_6c2\_ .image-shape .label,#chatgpt-mermaid-\_r_6c2\_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-\_r_6c2\_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .rough-node .label,#chatgpt-mermaid-\_r_6c2\_ .node .label,#chatgpt-mermaid-\_r_6c2\_ .image-shape .label,#chatgpt-mermaid-\_r_6c2\_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-\_r_6c2\_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-\_r_6c2\_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6c2\_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6c2\_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-\_r_6c2\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6c2\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6c2\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6c2\_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-\_r_6c2\_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-\_r_6c2\_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6c2\_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-\_r_6c2\_ .icon-shape,#chatgpt-mermaid-\_r_6c2\_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6c2\_ .icon-shape p,#chatgpt-mermaid-\_r_6c2\_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-\_r_6c2\_ .icon-shape .label rect,#chatgpt-mermaid-\_r_6c2\_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6c2\_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-\_r_6c2\_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-\_r_6c2\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6c2\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6c2\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6c2\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6c2\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6c2\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6c2\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6c2\_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6c2\_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6c2\_ .node tspan[font-weight="normal"],#chatgpt-mermaid-\_r_6c2\_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-\_r_6c2\_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .node rect,#chatgpt-mermaid-\_r_6c2\_ .node circle,#chatgpt-mermaid-\_r_6c2\_ .node ellipse,#chatgpt-mermaid-\_r_6c2\_ .node polygon,#chatgpt-mermaid-\_r_6c2\_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6c2\_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-\_r_6c2\_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-\_r_6c2\_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-\_r_6c2\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6c2\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}Seleccionar activo¿Disponible?Seleccionar custodioRechazar operaciónSeleccionar ubicaciónConfirmar asignaciónRegistrar asignaciónActualizar estadoRegistrar movimientoAdjuntar actaSíNo

### **Datos de asignación**

- Activo.
- Tipo de custodio.
- Identificador de empleado o unidad.
- Unidad organizativa de adscripción.
- Ubicación física.
- Fecha de asignación.
- Fecha de finalización.
- Usuario que realizó la operación.
- Usuario que confirmó la entrega.
- Observaciones.
- Documentos de respaldo.

### **Reglas**

1. Un activo no puede tener dos custodias vigentes simultáneamente.
2. Un activo retirado no puede ser asignado.
3. Un activo en mantenimiento no puede ser asignado.
4. Un activo extraviado no puede ser asignado.
5. La asignación debe registrar el actor que la ejecutó.
6. Toda devolución debe cerrar la asignación vigente.
7. El historial no se elimina.
8. Una asignación a unidad organizativa no requiere empleado.
9. Una asignación a empleado exige identificar el empleado.
10. El activo debe conservar su adscripción y ubicación actualizadas, independientemente de quién lo custodie.

### **Devolución**

La devolución es un proceso formal que:

- Cierra la custodia.
- Registra la fecha de devolución.
- Identifica quién recibió el bien.
- Permite evaluar su condición.
- Permite registrar daños.
- Actualiza el estado del activo.
- Registra un movimiento.
- Adjunta el acta correspondiente.

Resultado: el activo pasa a estar disponible, salvo que la inspección determine que debe quedar dañado, en mantenimiento u otra situación.

## **4.3. Transferencias**

Objetivo: controlar cambios de custodia, adscripción organizativa o ubicación, manteniendo el origen, destino y trazabilidad.

### **Política de aprobación condicional**

**Regla propuesta**

La aprobación formal se exige cuando la transferencia modifica la adscripción organizativa del activo o implica una transferencia patrimonial entre unidades organizativas.

Cambios operativos dentro de la misma unidad

Cambios de custodio o ubicación dentro de la misma adscripción organizativa pueden ejecutarse directamente por usuarios autorizados, dejando evidencia e historial.

| Operación                                            | Aprobación   | Observación                                    |
| ---------------------------------------------------- | ------------ | ---------------------------------------------- |
| Cambio de custodio, misma unidad y ubicación         | No           | Directa, autorizada y registrada               |
| Cambio de custodio, misma unidad, nueva ubicación    | No           | Directa, autorizada y registrada               |
| Cambio de ubicación dentro de la misma unidad        | No           | Directa, autorizada y registrada               |
| Cambio de unidad organizativa                        | Sí           | Requiere aprobación                            |
| Transferencia entre unidades organizativas           | Sí           | Requiere aprobación                            |
| Transferencia a otra unidad con cambio de custodio   | Sí           | Requiere aprobación                            |
| Cambio de custodio fuera de la unidad de adscripción | Sí           | Requiere aprobación                            |
| Transferencia de bien en mantenimiento               | No permitida | Debe resolverse la situación del mantenimiento |
| Transferencia de bien retirado                       | No permitida | Bien fuera de operación                        |

El criterio se basa en el cambio de adscripción organizativa, no únicamente en el empleado receptor. La validación debe comparar la adscripción actual del activo con la adscripción propuesta.

### **Proceso de transferencia**

\#chatgpt-mermaid-\_r_6ca\_ :is(.node,.pele-node).success :is(rect,circle,ellipse,polygon,path):where(:not(.label \*)) {fill:#f2f9f2;stroke:#e6f4e6}#chatgpt-mermaid-\_r_6ca\_ :is(.node,.pele-node).success [fill="none"]\:where(:not(.label \*)) {fill:none}#chatgpt-mermaid-\_r_6ca\_ :is(.node,.pele-node).success [stroke="none"]\:where(:not(.label \*)) {stroke:none}#chatgpt-mermaid-\_r_6ca\_ :is(.node,.pele-node).success :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-\_r_6ca\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6ca\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ca\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ca\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6ca\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6ca\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6ca\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6ca\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6ca\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6ca\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ca\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ca\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6ca\_ p{margin:0;}#chatgpt-mermaid-\_r_6ca\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-\_r_6ca\_ .label text,#chatgpt-mermaid-\_r_6ca\_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .node rect,#chatgpt-mermaid-\_r_6ca\_ .node circle,#chatgpt-mermaid-\_r_6ca\_ .node ellipse,#chatgpt-mermaid-\_r_6ca\_ .node polygon,#chatgpt-mermaid-\_r_6ca\_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .rough-node .label text,#chatgpt-mermaid-\_r_6ca\_ .node .label text,#chatgpt-mermaid-\_r_6ca\_ .image-shape .label,#chatgpt-mermaid-\_r_6ca\_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-\_r_6ca\_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .rough-node .label,#chatgpt-mermaid-\_r_6ca\_ .node .label,#chatgpt-mermaid-\_r_6ca\_ .image-shape .label,#chatgpt-mermaid-\_r_6ca\_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-\_r_6ca\_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-\_r_6ca\_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ca\_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ca\_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-\_r_6ca\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ca\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ca\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ca\_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-\_r_6ca\_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-\_r_6ca\_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ca\_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-\_r_6ca\_ .icon-shape,#chatgpt-mermaid-\_r_6ca\_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ca\_ .icon-shape p,#chatgpt-mermaid-\_r_6ca\_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-\_r_6ca\_ .icon-shape .label rect,#chatgpt-mermaid-\_r_6ca\_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ca\_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-\_r_6ca\_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-\_r_6ca\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6ca\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6ca\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6ca\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6ca\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ca\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6ca\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ca\_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ca\_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ca\_ .node tspan[font-weight="normal"],#chatgpt-mermaid-\_r_6ca\_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-\_r_6ca\_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .node rect,#chatgpt-mermaid-\_r_6ca\_ .node circle,#chatgpt-mermaid-\_r_6ca\_ .node ellipse,#chatgpt-mermaid-\_r_6ca\_ .node polygon,#chatgpt-mermaid-\_r_6ca\_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ca\_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-\_r_6ca\_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-\_r_6ca\_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-\_r_6ca\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ca\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}Solicitar transferenciaCapturar destino¿Cambia adscripción?Transferencia directaautorizadaPendiente de aprobaciónDecisiónEjecutar transferenciaRegistrar rechazoActualizar custodia yubicaciónRegistrar movimientoAdjuntar documentoNoSíAprobarRechazar

### **Datos de la transferencia**

| Campo             | Descripción                    |
| ----------------- | ------------------------------ |
| Código            | Identificador de transferencia |
| Activo            | Bien objeto de transferencia   |
| Unidad origen     | Adscripción actual             |
| Unidad destino    | Nueva adscripción              |
| Custodio origen   | Responsable actual             |
| Custodio destino  | Nuevo responsable              |
| Ubicación origen  | Localización actual            |
| Ubicación destino | Localización prevista          |
| Motivo            | Justificación                  |
| Solicitante       | Usuario que solicita           |
| Aprobador         | Usuario que aprueba            |
| Ejecutor          | Usuario que ejecuta            |
| Fecha solicitud   | Registro de la solicitud       |
| Fecha aprobación  | Registro de decisión           |
| Fecha ejecución   | Fecha del cambio efectivo      |
| Estado            | Estado de la transferencia     |
| Observaciones     | Notas                          |
| Documentos        | Evidencias                     |

### **Estados de transferencia**

| Estado      | Descripción                      |
| ----------- | -------------------------------- |
| `pending`   | Pendiente de aprobación          |
| `approved`  | Aprobada, pendiente de ejecución |
| `executed`  | Ejecutada                        |
| `rejected`  | Rechazada                        |
| `cancelled` | Cancelada                        |

Las transferencias que no requieren aprobación pueden pasar a ejecutarse directamente y quedar registradas como ejecutadas, con un indicador de que fueron directas.

### **Ejecución de transferencia**

La ejecución debe realizarse en una única transacción:

1. Validar que el activo sigue en la condición esperada.
2. Bloquear el activo para evitar operaciones concurrentes.
3. Verificar la aprobación cuando corresponda.
4. Cerrar la asignación actual, si existe.
5. Actualizar unidad organizativa.
6. Actualizar ubicación.
7. Crear nueva asignación, si corresponde.
8. Actualizar el estado del activo.
9. Registrar el movimiento patrimonial.
10. Marcar la transferencia como ejecutada.
11. Asociar documentos.
12. Confirmar la transacción.

## **4.4. Mantenimiento e incidencias**

Objetivo: documentar fallas, reparaciones, revisiones y acciones de mantenimiento de los bienes.

### **Funcionalidades**

- Registrar una incidencia.
- Reportar daños.
- Solicitar reparación.
- Registrar diagnóstico.
- Registrar mantenimiento preventivo.
- Registrar mantenimiento correctivo.
- Registrar costos.
- Registrar proveedor o técnico (como dato, sin crear un dominio de proveedores).
- Adjuntar fotografías y documentos.
- Registrar fecha de inicio y finalización.
- Registrar resultados.
- Reintegrar el bien a operación.

### **Datos del mantenimiento**

| Campo                 | Descripción                   |
| --------------------- | ----------------------------- |
| Código                | Identificador                 |
| Activo                | Bien relacionado              |
| Tipo                  | Preventivo o correctivo       |
| Descripción           | Motivo                        |
| Diagnóstico           | Evaluación técnica            |
| Responsable           | Usuario o técnico responsable |
| Fecha de reporte      | Fecha de registro             |
| Fecha de inicio       | Inicio del servicio           |
| Fecha de finalización | Finalización                  |
| Costo                 | Costo reportado               |
| Proveedor/técnico     | Referencia textual            |
| Estado                | Estado de la solicitud        |
| Resultado             | Conclusión                    |
| Observaciones         | Notas                         |
| Documentos            | Evidencias                    |

### **Estados**

- `reported`
- `diagnosed`
- `in_progress`
- `completed`
- `cancelled`

### **Reglas**

- Al iniciar mantenimiento que impide utilizar el activo, este pasa a `in_maintenance`.
- El activo no puede ser asignado durante ese período.
- Una reparación completada no necesariamente implica que el activo esté en buen estado.
- La finalización requiere registrar el resultado y la condición física actual.
- Si no es reparable, puede recomendarse una baja.
- El mantenimiento conserva un historial permanente.

## **4.5. Verificación física y auditoría patrimonial**

Objetivo: verificar que los bienes registrados coincidan con su existencia, ubicación, custodio y condición real.

### **Funcionalidades**

- Crear jornada de verificación.
- Definir alcance por unidad organizativa.
- Definir alcance por ubicación.
- Seleccionar activos.
- Registrar verificación.
- Registrar discrepancias.
- Adjuntar fotografías.
- Registrar comentarios.
- Identificar bienes no encontrados.
- Identificar bienes encontrados que no estén registrados.
- Registrar acciones de regularización.
- Cerrar verificación.

### **Resultados de verificación**

| Resultado            | Descripción                  |
| -------------------- | ---------------------------- |
| `verified`           | Bien localizado y coincide   |
| `location_mismatch`  | Ubicación diferente          |
| `custodian_mismatch` | Custodio diferente           |
| `condition_mismatch` | Condición diferente          |
| `not_found`          | No localizado                |
| `unregistered`       | Bien encontrado sin registro |

### **Proceso**

\#chatgpt-mermaid-\_r_6ch\_ :is(.node,.pele-node).success :is(rect,circle,ellipse,polygon,path):where(:not(.label \*)) {fill:#f2f9f2;stroke:#e6f4e6}#chatgpt-mermaid-\_r_6ch\_ :is(.node,.pele-node).success [fill="none"]\:where(:not(.label \*)) {fill:none}#chatgpt-mermaid-\_r_6ch\_ :is(.node,.pele-node).success [stroke="none"]\:where(:not(.label \*)) {stroke:none}#chatgpt-mermaid-\_r_6ch\_ :is(.node,.pele-node).success :where(text,.label,.nodeLabel) {fill:#2c6732;color:#2c6732}#chatgpt-mermaid-\_r_6ch\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6ch\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ch\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6ch\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6ch\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6ch\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6ch\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6ch\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6ch\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6ch\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ch\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ch\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6ch\_ p{margin:0;}#chatgpt-mermaid-\_r_6ch\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .cluster-label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .cluster-label span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-\_r_6ch\_ .label text,#chatgpt-mermaid-\_r_6ch\_ span{fill:rgb(13, 13, 13);color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .node rect,#chatgpt-mermaid-\_r_6ch\_ .node circle,#chatgpt-mermaid-\_r_6ch\_ .node ellipse,#chatgpt-mermaid-\_r_6ch\_ .node polygon,#chatgpt-mermaid-\_r_6ch\_ .node path{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .rough-node .label text,#chatgpt-mermaid-\_r_6ch\_ .node .label text,#chatgpt-mermaid-\_r_6ch\_ .image-shape .label,#chatgpt-mermaid-\_r_6ch\_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-\_r_6ch\_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .rough-node .label,#chatgpt-mermaid-\_r_6ch\_ .node .label,#chatgpt-mermaid-\_r_6ch\_ .image-shape .label,#chatgpt-mermaid-\_r_6ch\_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-\_r_6ch\_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-\_r_6ch\_ .root .anchor path{fill:rgb(143, 143, 143)!important;stroke-width:0;stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ch\_ .arrowheadPath{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ch\_ .edgePath .path{stroke:rgb(143, 143, 143);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .flowchart-link{stroke:rgb(143, 143, 143);fill:none;}#chatgpt-mermaid-\_r_6ch\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ch\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ch\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ch\_ .labelBkg{background-color:rgba(252, 252, 252, 0.5);}#chatgpt-mermaid-\_r_6ch\_ .cluster rect{fill:rgb(243, 243, 243);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .cluster text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ .cluster span{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:12px;background:rgb(243, 243, 243);border:1px solid rgba(0, 0, 0, 0.1);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-\_r_6ch\_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6ch\_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-\_r_6ch\_ .icon-shape,#chatgpt-mermaid-\_r_6ch\_ .image-shape{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6ch\_ .icon-shape p,#chatgpt-mermaid-\_r_6ch\_ .image-shape p{background-color:rgb(252, 252, 252);padding:2px;}#chatgpt-mermaid-\_r_6ch\_ .icon-shape .label rect,#chatgpt-mermaid-\_r_6ch\_ .image-shape .label rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6ch\_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-\_r_6ch\_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-\_r_6ch\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6ch\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6ch\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6ch\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6ch\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ch\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6ch\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6ch\_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ch\_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(0, 79, 153);}#chatgpt-mermaid-\_r_6ch\_ .node tspan[font-weight="normal"],#chatgpt-mermaid-\_r_6ch\_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-\_r_6ch\_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .node rect,#chatgpt-mermaid-\_r_6ch\_ .node circle,#chatgpt-mermaid-\_r_6ch\_ .node ellipse,#chatgpt-mermaid-\_r_6ch\_ .node polygon,#chatgpt-mermaid-\_r_6ch\_ .node path{fill:rgb(229, 243, 255);stroke:rgba(0, 0, 0, 0.1);stroke-width:1px;}#chatgpt-mermaid-\_r_6ch\_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-\_r_6ch\_ .mermaid-decision .label-container{fill:rgb(245, 250, 255);stroke:rgb(206, 219, 229);stroke-dasharray:2px,2px;}#chatgpt-mermaid-\_r_6ch\_ .edgePaths .flowchart-link{stroke:rgb(143, 143, 143);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-\_r_6ch\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6ch\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}Crear verificaciónDefinir alcanceGenerar listadoVerificar bienesRegistrar resultado¿Discrepancias?Registrar discrepanciasValidaciónCerrar jornadaSíNo

La verificación no debe modificar automáticamente la información patrimonial. Las discrepancias deben generar acciones de regularización controladas.

## **4.6. Gestión de bajas**

Objetivo: controlar la salida definitiva de un bien del inventario activo.

### **Motivos**

- Obsolescencia.
- Daño irreparable.
- Pérdida.
- Robo.
- Desuso.
- Reposición.
- Otro motivo institucional.

### **Proceso**

1. Solicitar baja.
2. Registrar motivo y justificación.
3. Adjuntar documentos.
4. Revisar solicitud.
5. Aprobar o rechazar.
6. Ejecutar baja.
7. Cerrar asignación vigente, si corresponde.
8. Actualizar estado a `retired`.
9. Registrar movimiento de baja.
10. Conservar historial.

### **Datos de la baja**

- Activo.
- Motivo.
- Justificación.
- Solicitante.
- Aprobador.
- Fecha solicitud.
- Fecha aprobación.
- Fecha efectiva.
- Estado.
- Documentos.
- Observaciones.

### **Estados**

- `pending`
- `approved`
- `rejected`
- `executed`
- `cancelled`

La baja es irreversible desde el punto de vista del historial. Si se necesita corregir una baja ejecutada, debe existir un proceso extraordinario de reversión auditada, no una edición silenciosa.

## **4.7. Documentos de respaldo**

El módulo debe permitir adjuntar documentos a las principales operaciones.

| Entidad       | Documentos sugeridos                                         |
| ------------- | ------------------------------------------------------------ |
| Activo        | Factura, ficha técnica, fotografía, documento de adquisición |
| Asignación    | Acta de entrega                                              |
| Devolución    | Acta de devolución                                           |
| Transferencia | Acta de transferencia                                        |
| Mantenimiento | Diagnóstico, factura, informe técnico                        |
| Verificación  | Evidencias fotográficas, actas                               |
| Baja          | Informe técnico, resolución, acta                            |

### **Estrategia técnica**

Si OPSIS cuenta con `FilesModule`, InventoryModule debe integrarse mediante contratos, almacenando referencias al identificador de archivo, sin gestionar almacenamiento físico de forma propia.

Si aún no existe un módulo de archivos consolidado, la integración debe diseñarse de forma que no obligue a acoplar InventoryModule con una implementación de almacenamiento.

Propuesta: una tabla de asociación documental con referencia al archivo y a la entidad patrimonial relacionada, respetando los permisos del archivo.

# **5. Diseño de vistas**

## **5.1. Inventario — Dashboard**

Nombre: `inventory.dashboard`

### **Propósito**

Presentar una visión resumida del inventario patrimonial y sus principales indicadores operativos.

### **Contenido**

- Total de bienes.
- Bienes asignados.
- Bienes disponibles.
- Bienes en mantenimiento.
- Bienes dañados.
- Bienes extraviados.
- Bienes retirados.
- Transferencias pendientes.
- Mantenimientos pendientes.
- Verificaciones pendientes.
- Distribución por categoría.
- Distribución por unidad organizativa.
- Últimos movimientos.

### **Acciones**

- Ver bienes.
- Filtrar indicadores.
- Consultar transferencias pendientes.
- Consultar mantenimiento.
- Consultar discrepancias.

## **5.2. Listado de bienes**

Nombre: `inventory.assets.index`

### **Propósito**

Consultar, buscar, filtrar y administrar los bienes registrados.

### **Componentes**

- Barra de búsqueda.
- Filtros por categoría.
- Filtros por unidad.
- Filtros por ubicación.
- Filtros por estado.
- Filtros por condición.
- Filtros por custodio.
- Tabla de bienes.
- Acciones por registro.
- Exportación.

### **Columnas**

| Columna             |
| ------------------- |
| Código              |
| Número patrimonial  |
| Descripción         |
| Categoría           |
| Marca/modelo        |
| Unidad organizativa |
| Ubicación           |
| Custodio            |
| Estado              |
| Condición           |

### **Acciones**

- Ver detalle.
- Editar.
- Asignar.
- Transferir.
- Reportar daño.
- Exportar.

## **5.3. Registrar bien**

Nombre: `inventory.assets.create`

### **Propósito**

Registrar un nuevo bien patrimonial.

### **Componentes**

- Formulario de identidad.
- Clasificación.
- Datos patrimoniales.
- Unidad organizativa.
- Ubicación.
- Condición.
- Estado.
- Observaciones.
- Documentos.

### **Acciones**

- Guardar.
- Guardar y registrar otro.
- Cancelar.

## **5.4. Editar bien**

Nombre: `inventory.assets.edit`

### **Propósito**

Actualizar datos descriptivos y administrativos de un bien.

### **Acciones**

- Guardar cambios.
- Cancelar.

Los cambios en custodio, adscripción o ubicación que constituyan movimientos patrimoniales no deben efectuarse desde el formulario de edición; deben realizarse mediante asignación o transferencia.

## **5.5. Detalle del bien**

Nombre: `inventory.assets.show`

### **Propósito**

Presentar la ficha completa del bien y su historial.

### **Implementación (maquetación con componentes compartidos `x-wfm.*`)**

- Encabezado `x-wfm.page-header` con código + descripción y acciones Volver/Editar (Editar oculto si el bien está retirado).
- Alerta `flux:callout` cuando el bien está retirado.
- Sección Identificación: definición en grilla con badges de estado/condición (`flux:badge`, texto + color) y custodio vigente.
- Secciones de historial con conteos (`Historial de X (N)`): custodia, transferencias, mantenimiento, auditorías, disposiciones y movimientos, cada una con `x-wfm.table` paginada y estados vacíos `x-wfm.empty`.
- Enlaces de navegación con `wire:navigate`.

### **Componentes**

- Identificación.
- Información patrimonial.
- Estado y condición.
- Custodia actual.
- Unidad organizativa.
- Ubicación.
- Documentos.
- Historial de asignaciones.
- Historial de transferencias.
- Historial de mantenimiento.
- Historial de movimientos.
- Verificaciones.
- Baja, si corresponde.

### **Acciones**

- Editar.
- Asignar.
- Devolver.
- Transferir.
- Reportar daño.
- Iniciar mantenimiento.
- Registrar verificación.
- Solicitar baja.
- Adjuntar documento.
- Consultar historial.

## **5.6. Asignaciones**

Nombre: `inventory.assignments.index`

### **Propósito**

Consultar las asignaciones vigentes e históricas.

### **Componentes**

- Filtros por custodio.
- Filtros por unidad.
- Filtros por activo.
- Filtros por fecha.
- Tabla.
- Estado de custodia.

### **Acciones**

- Consultar asignación.
- Registrar asignación.
- Registrar devolución.
- Exportar.

## **5.7. Registrar asignación**

Nombre: `inventory.assignments.create`

### **Componentes**

- Selección de activo.
- Tipo de custodio.
- Empleado o unidad.
- Adscripción organizativa.
- Ubicación.
- Fecha.
- Observaciones.
- Documentos.

### **Acciones**

- Confirmar asignación.
- Cancelar.

## **5.8. Transferencias**

Nombre: `inventory.transfers.index`

### **Propósito**

Administrar las solicitudes y movimientos de transferencia.

### **Componentes**

- Listado.
- Estado.
- Unidad origen.
- Unidad destino.
- Activo.
- Solicitante.
- Fecha.
- Filtros.

### **Acciones**

- Consultar.
- Solicitar.
- Aprobar.
- Rechazar.
- Ejecutar.
- Cancelar.

## **5.9. Detalle de transferencia**

Nombre: `inventory.transfers.show`

### **Componentes**

- Identificación.
- Activo.
- Origen.
- Destino.
- Motivo.
- Solicitante.
- Aprobador.
- Estado.
- Documentos.
- Historial de acciones.

### **Acciones**

- Aprobar.
- Rechazar.
- Ejecutar.
- Cancelar.
- Adjuntar documentos.

## **5.10. Mantenimiento**

Nombre: `inventory.maintenance.index`

### **Propósito**

Consultar los mantenimientos, incidencias y reparaciones.

### **Componentes**

- Listado.
- Estado.
- Tipo.
- Activo.
- Fechas.
- Responsable.
- Filtros.

### **Acciones**

- Registrar.
- Consultar.
- Iniciar.
- Finalizar.
- Cancelar.

## **5.11. Detalle de mantenimiento**

Nombre: `inventory.maintenance.show`

### **Componentes**

- Activo.
- Incidencia.
- Diagnóstico.
- Costos.
- Fechas.
- Responsable.
- Resultado.
- Documentos.

### **Acciones**

- Editar información permitida.
- Registrar diagnóstico.
- Iniciar mantenimiento.
- Finalizar.
- Adjuntar documentos.

## **5.12. Verificaciones físicas**

Nombre: `inventory.audits.index`

### **Propósito**

Administrar jornadas de verificación física del inventario.

### **Componentes**

- Listado de jornadas.
- Fecha.
- Alcance.
- Unidad organizativa.
- Estado.
- Responsable.
- Discrepancias.

### **Acciones**

- Crear jornada.
- Consultar.
- Ejecutar.
- Cerrar.

## **5.13. Detalle de verificación**

Nombre: `inventory.audits.show`

### **Componentes**

- Información de jornada.
- Alcance.
- Lista de bienes.
- Estado de verificación.
- Discrepancias.
- Evidencias.

### **Acciones**

- Verificar bien.
- Registrar discrepancia.
- Adjuntar evidencia.
- Regularizar.
- Cerrar.

## **5.14. Bajas**

Nombre: `inventory.disposals.index`

### **Propósito**

Administrar solicitudes y bajas ejecutadas.

### **Componentes**

- Listado.
- Activo.
- Motivo.
- Solicitante.
- Aprobador.
- Estado.
- Fecha.

### **Acciones**

- Solicitar baja.
- Consultar.
- Aprobar.
- Rechazar.
- Ejecutar.

## **5.15. Reportes**

Nombre: `inventory.reports.index`

### **Reportes**

| Reporte                  | Contenido                  |
| ------------------------ | -------------------------- |
| Inventario general       | Todos los bienes           |
| Inventario por categoría | Clasificación              |
| Inventario por unidad    | Adscripción organizativa   |
| Inventario por ubicación | Ubicación física           |
| Bienes por custodio      | Responsables               |
| Bienes disponibles       | Disponibilidad             |
| Bienes asignados         | Custodia                   |
| Bienes en mantenimiento  | Reparaciones               |
| Bienes dañados           | Condición                  |
| Bienes extraviados       | Incidencias                |
| Historial de movimientos | Trazabilidad               |
| Transferencias           | Historial y pendientes     |
| Mantenimiento            | Historial y costos         |
| Verificaciones           | Resultados y discrepancias |
| Bajas                    | Historial patrimonial      |

## **5.16. Configuración**

Nombre: `inventory.settings.index` (referencia de diseño).

### **Implementación real: submenú `Inventario > Configuración`**

- Categorías → `inventory.categories.index|create|edit` (jerárquicas, código único, activar/desactivar).
- Marcas → `inventory.brands.index|create|edit` (nombre único, activar/desactivar).
- Ubicaciones → `inventory.locations.index|create|edit` (jerárquicas por tipo, código único, activar/desactivar).

Las tres usan las policies y permisos existentes del módulo (`inventory.viewAny` ver, `inventory.create` crear, `inventory.update` editar/activar). La desactivación se bloquea si hay bienes asociados; los códigos duplicados y los ciclos jerárquicos se rechazan en Actions transaccionales (`UpdateAssetCatalogAction`). Sin borrado físico.

### **Componentes (diseño original)**

- Categorías.
- Marcas.
- Ubicaciones.
- Parámetros.
- Configuración de códigos.
- Opciones de clasificación.

### **Acciones**

- Crear.
- Editar.
- Activar.
- Desactivar.

# **6. Modelo de datos definitivo**

**Motor: PostgreSQL**

El modelo se plantea relacional, con restricciones de integridad y transacciones, conservando el enfoque modular de OPSIS.

## **6.1. Diagrama general**

\#chatgpt-mermaid-\_r_6co\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6co\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6co\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6co\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6co\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6co\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6co\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6co\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6co\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6co\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6co\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6co\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6co\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6co\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6co\_ p{margin:0;}#chatgpt-mermaid-\_r_6co\_ .entityBox{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6co\_ .relationshipLabelBox{fill:rgb(243, 243, 243);opacity:0.7;background-color:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6co\_ .relationshipLabelBox rect{opacity:0.5;}#chatgpt-mermaid-\_r_6co\_ .labelBkg{background-color:rgba(243, 243, 243, 0.5);}#chatgpt-mermaid-\_r_6co\_ .edgeLabel{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6co\_ .edgeLabel .label rect{fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6co\_ .edgeLabel .label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6co\_ .edgeLabel .label{fill:rgb(83, 154, 248);font-size:14px;}#chatgpt-mermaid-\_r_6co\_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6co\_ .edge-pattern-dashed{stroke-dasharray:8,8;}#chatgpt-mermaid-\_r_6co\_ .node rect,#chatgpt-mermaid-\_r_6co\_ .node circle,#chatgpt-mermaid-\_r_6co\_ .node ellipse,#chatgpt-mermaid-\_r_6co\_ .node polygon{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6co\_ .relationshipLine{stroke:rgb(143, 143, 143);stroke-width:1px;fill:none;}#chatgpt-mermaid-\_r_6co\_ .marker{fill:none!important;stroke:rgb(143, 143, 143)!important;stroke-width:1;}#chatgpt-mermaid-\_r_6co\_ [data-look=neo].labelBkg{background-color:rgba(243, 243, 243, 0.5);}#chatgpt-mermaid-\_r_6co\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6co\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6co\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6co\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6co\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6co\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6co\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6co\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}ASSET_CATEGORIESASSETSASSET_BRANDSASSET_LOCATIONSASSET_ASSIGNMENTSASSET_TRANSFERSASSET_MAINTENANCEASSET_MOVEMENTSASSET_AUDIT_ITEMSASSET_DISPOSALSASSET_AUDITSASSET_DOCUMENTSclassifiesbrandslocatesassignment_historytransfersmaintenancehistoryverificationdisposalscontainsgeneratesgeneratesgeneratesgeneratesdocumentsdocumentsdocumentsdocumentsdocumentsdocuments

Diagrama conceptual. Las referencias a empleados, unidades organizativas y usuarios de autenticación se resolverán mediante identificadores y contratos de los módulos correspondientes, no mediante relaciones Eloquent cruzadas.

## **6.2. Convenciones de diseño**

| Elemento                            | Convención                                    |
| ----------------------------------- | --------------------------------------------- |
| Primary keys                        | ULID                                          |
| Fechas                              | `timestamp` / `date` según naturaleza         |
| Moneda                              | `numeric(14,2)`                               |
| Identificadores de módulos externos | `ulid` o tipo compatible con el módulo fuente |
| Estados                             | Enums de dominio                              |
| Documentos                          | Referencias externas                          |
| Historial                           | Inmutable en eventos/movimientos              |
| Soft delete                         | Solo para entidades que lo justifiquen        |
| Concurrencia                        | Locks y restricciones DB                      |
| Auditoría                           | Actor, fecha y contexto de operación          |

Nota de integración: el tipo de identificador de empleados y unidades organizativas debe ajustarse a la implementación real de PeopleModule y OrganizationModule. No se deben inventar FK hacia tablas externas hasta validar sus identificadores y contratos.

# **7. Tablas principales**

## **7.1.&#x20;**`asset_categories`

Propósito: clasificar los bienes patrimoniales.

| Campo         | Tipo         | Restricción      |
| ------------- | ------------ | ---------------- |
| `id`          | ULID         | PK               |
| `parent_id`   | ULID         | FK self nullable |
| `code`        | VARCHAR(50)  | Unique           |
| `name`        | VARCHAR(120) | Required         |
| `description` | TEXT         | Nullable         |
| `is_active`   | BOOLEAN      | Default true     |
| `sort_order`  | INTEGER      | Default 0        |
| `created_at`  | TIMESTAMP    |                  |
| `updated_at`  | TIMESTAMP    |                  |

### **Características**

- Categorías jerárquicas.
- Subcategorías.
- Código único.
- Activación/desactivación.
- Orden de presentación.
- Evitar eliminación de categorías que tengan bienes asociados.

### **Ejemplo**

| Código  | Categoría            |
| ------- | -------------------- |
| TEC     | Equipos tecnológicos |
| TEC-COM | Computadoras         |
| TEC-PRN | Impresoras           |
| TEC-MON | Monitores            |
| MOB     | Mobiliario           |
| MOB-SIL | Sillas               |
| MOB-ESC | Escritorios          |
| COM     | Comunicaciones       |
| OFI     | Equipos de oficina   |

## **7.2.&#x20;**`asset_brands`

Propósito: mantener un catálogo de marcas/fabricantes.

| Campo         | Tipo         | Restricción  |
| ------------- | ------------ | ------------ |
| `id`          | ULID         | PK           |
| `name`        | VARCHAR(120) | Unique       |
| `description` | TEXT         | Nullable     |
| `is_active`   | BOOLEAN      | Default true |
| `created_at`  | TIMESTAMP    |              |
| `updated_at`  | TIMESTAMP    |              |

### **Ejemplos**

- Dell.
- HP.
- Lenovo.
- Cisco.
- Samsung.
- Epson.
- Logitech.
- Sin marca.

No recomiendo almacenar modelos en una tabla de catálogo desde el MVP. La marca y el modelo textual en el activo son suficientes inicialmente; la normalización de modelos puede implementarse si el volumen y las necesidades de análisis lo justifican.

## **7.3.&#x20;**`asset_locations`

Propósito: administrar la estructura de ubicaciones físicas.

| Campo           | Tipo         | Restricción      |
| --------------- | ------------ | ---------------- |
| `id`            | ULID         | PK               |
| `parent_id`     | ULID         | FK self nullable |
| `code`          | VARCHAR(50)  | Unique           |
| `name`          | VARCHAR(150) | Required         |
| `location_type` | VARCHAR(30)  | Required         |
| `description`   | TEXT         | Nullable         |
| `is_active`     | BOOLEAN      | Default true     |
| `sort_order`    | INTEGER      | Default 0        |
| `created_at`    | TIMESTAMP    |                  |
| `updated_at`    | TIMESTAMP    |                  |

### **Tipos de ubicación**

- `site`
- `building`
- `floor`
- `office`
- `room`
- `warehouse`
- `other`

### **Ejemplo jerárquico**

```
Sede Central
└── Edificio Administrativo
    ├── Planta Baja
    │   ├── Recepción
    │   └── Oficina 101
    ├── Piso 1
    │   ├── Oficina 201
    │   └── Sala de Reuniones
    └── Piso 2
        └── Centro de Contactos 199
            ├── Área de Operaciones
            ├── Backoffice
            └── Área Web
```

### **Reglas**

- Una ubicación puede tener una ubicación padre.
- No debe permitirse crear ciclos.
- No debe desactivarse una ubicación con activos en ella sin una operación de regularización.
- La ubicación física no representa la unidad organizativa.
- La jerarquía debe permitir agregar edificios, pisos, salas y áreas sin modificar la estructura de datos.

## **7.4.&#x20;**`assets`

Propósito: registro maestro de bienes.

Esta es la entidad central del módulo.

| Campo                    | Tipo          | Restricción      |
| ------------------------ | ------------- | ---------------- |
| `id`                     | ULID          | PK               |
| `code`                   | VARCHAR(30)   | Unique, required |
| `asset_number`           | VARCHAR(100)  | Nullable         |
| `category_id`            | ULID          | FK               |
| `brand_id`               | ULID          | FK nullable      |
| `description`            | VARCHAR(255)  | Required         |
| `model`                  | VARCHAR(150)  | Nullable         |
| `serial_number`          | VARCHAR(150)  | Nullable         |
| `organizational_unit_id` | ULID          | Required         |
| `location_id`            | ULID          | Required         |
| `custodian_type`         | VARCHAR(20)   | Nullable         |
| `custodian_id`           | ULID          | Nullable         |
| `status`                 | VARCHAR(30)   | Required         |
| `condition`              | VARCHAR(30)   | Required         |
| `acquisition_date`       | DATE          | Nullable         |
| `acquisition_value`      | NUMERIC(14,2) | Nullable         |
| `currency`               | CHAR(3)       | Nullable         |
| `observations`           | TEXT          | Nullable         |
| `created_by`             | ULID          | Required         |
| `updated_by`             | ULID          | Nullable         |
| `created_at`             | TIMESTAMP     |                  |
| `updated_at`             | TIMESTAMP     |                  |
| `deleted_at`             | TIMESTAMP     | Nullable         |

### **Identificadores**

| Campo           | Significado                    |
| --------------- | ------------------------------ |
| `code`          | Código OPSIS generado          |
| `asset_number`  | Número institucional de activo |
| `serial_number` | Número serial del fabricante   |

### **Ejemplo**

| Campo                    | Valor                   |
| ------------------------ | ----------------------- |
| `code`                   | INV-000125              |
| `asset_number`           | 103845                  |
| `category_id`            | Computadoras            |
| `description`            | Laptop para operaciones |
| `brand_id`               | Dell                    |
| `model`                  | Latitude 5440           |
| `serial_number`          | ABC123XYZ               |
| `organizational_unit_id` | Centro de Contactos 199 |
| `location_id`            | Área de Operaciones     |
| `custodian_type`         | employee                |
| `custodian_id`           | ID empleado             |
| `status`                 | assigned                |
| `condition`              | good                    |

### `custodian_type`

| Valor                 | Significado          |
| --------------------- | -------------------- |
| `employee`            | Custodia de empleado |
| `organizational_unit` | Custodia de unidad   |

### `status`

| Valor            | Significado      |
| ---------------- | ---------------- |
| `available`      | Disponible       |
| `assigned`       | Asignado         |
| `in_maintenance` | En mantenimiento |
| `damaged`        | Dañado           |
| `lost`           | Extravío         |
| `retired`        | Baja             |

### `condition`

| Valor           | Significado   |
| --------------- | ------------- |
| `new`           | Nuevo         |
| `good`          | Bueno         |
| `fair`          | Regular       |
| `poor`          | Malo          |
| `unserviceable` | Irrecuperable |

### **Restricciones**

- `code` único.
- `asset_number` único cuando informado, conforme a la política institucional.
- `serial_number` no necesariamente único globalmente: algunos fabricantes reutilizan seriales, por lo que la política de unicidad debe ser configurable o limitada a los casos de identificación confiable.
- Categoría existente.
- Ubicación activa.
- Unidad organizativa válida.
- Estado válido.
- Condición válida.
- No se deben eliminar bienes con historial.
- El activo conserva su historial patrimonial.

Decisión técnica: `organizational_unit_id`, `location_id`, `custodian_type` y `custodian_id` representan el estado actual de consulta rápida. Se mantienen actualizados mediante operaciones de dominio. El historial de los cambios se conserva en las tablas de asignación y movimientos.

## **7.5.&#x20;**`asset_assignments`

Propósito: registrar el historial de custodia de cada bien.

| Campo                     | Tipo        | Restricción |
| ------------------------- | ----------- | ----------- |
| `id`                      | BIGINT      | PK          |
| `asset_id`                | BIGINT      | FK assets cascade |
| `custodian_employee_id`   | BIGINT      | FK employees restrict, nullable |
| `custodian_unit_id`       | BIGINT      | FK organizational_units restrict, nullable |
| `organizational_unit_id`  | BIGINT      | FK organizational_units restrict |
| `location_id`             | BIGINT      | FK asset_locations restrict |
| `assigned_at`             | TIMESTAMP   | Required    |
| `ended_at`                | TIMESTAMP   | Nullable    |
| `assigned_by`             | BIGINT      | FK users restrict |
| `received_by`             | BIGINT      | FK users set null, nullable |
| `ended_by`                | BIGINT      | FK users set null, nullable |
| `end_reason`              | TEXT        | Nullable    |
| `condition_at_assignment` | VARCHAR(30) | Nullable    |
| `condition_at_return`     | VARCHAR(30) | Nullable    |
| `observations`            | TEXT        | Nullable    |
| `created_at`              | TIMESTAMP   |             |
| `updated_at`              | TIMESTAMP   |             |

> **Nota de implementación (UC-INV-010/011):** PKs `BIGINT` con FKs reales (desviación documentada del `ULID` del diseño, coherente con el resto de OPSIS). Sin columna `custodian_type`: la custodia exclusiva se expresa con `custodian_employee_id` / `custodian_unit_id` + `CHECK (exactamente uno NOT NULL)`. Sin borrado: `AssetAssignmentObserver` bloquea `delete`. Índice único parcial `asset_assignments_one_active (asset_id) WHERE ended_at IS NULL` + `CHECK (ended_at IS NULL OR ended_at >= assigned_at)`.

### **Reglas**

- Historial de asignaciones.
- Un activo solo puede tener una asignación vigente.
- `ended_at` null representa asignación vigente.
- Custodio puede ser empleado o unidad organizativa.
- El historial conserva unidad y ubicación al momento de la asignación.
- No se borran asignaciones.
- Devolución cierra la asignación.
- Cambio de custodia se realiza mediante cierre y nueva asignación.

### **Restricción de PostgreSQL**

Índice único parcial para una sola asignación vigente por activo:

```
CREATE UNIQUE INDEX asset_assignments_one_active
ON asset_assignments (asset_id)
WHERE ended_at IS NULL;
```

Esta restricción deberá coordinarse con los estados operativos del activo y las operaciones de devolución y transferencia.

## **7.6.&#x20;**`asset_transfers`

Propósito: registrar solicitudes y ejecución de transferencias.

| Campo                                  | Tipo         | Restricción |
| -------------------------------------- | ------------ | ----------- |
| `id`                                   | BIGINT       | PK          |
| `transfer_number`                      | VARCHAR(30)  | Unique      |
| `asset_id`                             | BIGINT       | FK assets cascade |
| `transfer_type`                        | VARCHAR(20)  | CHECK unit_change/custodian_change/location_change |
| `status`                               | VARCHAR(20)  | CHECK pending/approved/executed/rejected/cancelled |
| `origin_unit_id`                       | BIGINT       | Snapshot, FK restrict |
| `origin_location_id`                   | BIGINT       | Snapshot, FK restrict |
| `origin_custodian_employee_id`         | BIGINT       | Snapshot, nullable, FK restrict |
| `origin_custodian_unit_id`            | BIGINT       | Snapshot, nullable, FK restrict |
| `origin_status`                        | VARCHAR(30)  | Snapshot    |
| `origin_condition`                     | VARCHAR(30)  | Snapshot, nullable |
| `destination_unit_id`                  | BIGINT       | FK restrict |
| `destination_location_id`              | BIGINT       | FK restrict |
| `destination_custodian_employee_id`    | BIGINT       | Nullable, FK restrict |
| `destination_custodian_unit_id`       | BIGINT       | Nullable, FK restrict |
| `requires_approval`                    | BOOLEAN      | Calculado por negocio |
| `reason`                               | TEXT         | Required    |
| `observations`                         | TEXT         | Nullable    |
| `condition_at_transfer`                | VARCHAR(30)  | Nullable, se fija al ejecutar |
| `document_file_ids`                    | JSONB        | Nullable, refs a files (metadata del movimiento) |
| `requested_by` / `requested_at`        | BIGINT/TIMESTAMP | Actor/fecha solicitud |
| `approved_by` / `approved_at`          | Nullable     | + `approval_comments` |
| `rejected_by` / `rejected_at`          | Nullable     | + `rejection_reason` (obligatorio) |
| `executed_by` / `executed_at`          | Nullable     | Ejecución   |
| `cancelled_by` / `cancelled_at`        | Nullable     | + `cancellation_reason` (obligatorio) |
| `created_at` / `updated_at`            | TIMESTAMP    |             |

> **Nota de implementación (UC-INV-020/021):** PKs `BIGINT` con FKs reales; sin `custodian_type` + `custodian_id` único: custodia dividida en dos FKs con `CHECK` de exclusividad (origen admite ambos nulos solo como snapshot de bienes sin custodia previa; destino exige exactamente uno). Snapshots de origen para trazabilidad y validación anti-stale al ejecutar (`lockForUpdate` + comparación origen vs. actual). `requires_approval` y `transfer_type` los determina `DetermineTransferApprovalRequirementAction` (solo el cambio de unidad requiere aprobación; el cambio de custodio y el cambio solo de ubicación son directos con confirmación en UI). Índice único parcial 1 transferencia abierta por activo. Sin autoaprobación. Documentos: referencias `files.id` validadas, persistidas en `metadata` del movimiento `transferred` (sin tabla paralela; ver §21).

### **Estado**

- `pending`
- `approved`
- `executed`
- `rejected`
- `cancelled`

### **Restricciones**

- El origen debe corresponder al estado actual del activo al iniciar la operación.
- El destino debe ser válido.
- La transferencia debe registrar motivo.
- Si requiere aprobación, no puede ejecutarse sin aprobación.
- No se permite autoaprobación por el solicitante cuando se requiere separación de funciones.
- Ejecutada es inmutable.
- Rechazada y cancelada conservan trazabilidad.
- No se permite transferir un bien retirado o en mantenimiento.
- Debe evitarse ejecutar dos transferencias concurrentes sobre el mismo activo.

### **Diferenciación**

La transferencia es un proceso administrativo.

El movimiento es la evidencia histórica de que el cambio se produjo.

## **7.7.&#x20;**`asset_maintenance`

Propósito: registrar mantenimiento preventivo y correctivo.

| Campo                        | Tipo         | Restricción |
| ---------------------------- | ------------ | ----------- |
| `id`                         | BIGINT       | PK          |
| `maintenance_number`         | VARCHAR(30)  | Unique (MNT-000001) |
| `asset_id`                   | BIGINT       | FK assets cascade |
| `maintenance_type`           | VARCHAR(20)  | CHECK preventive/corrective |
| `status`                     | VARCHAR(20)  | CHECK requested/scheduled/received/in_progress/completed/closed/cancelled |
| `priority`                   | VARCHAR(20)  | CHECK low/medium/high/urgent |
| `origin_*` (6 campos)        | —            | Snapshots unidad/ubicación/custodios/estado/condición al recibir; FKs restrict |
| Actores/fechas por fase      | BIGINT/TIMESTAMP | requested→scheduled→received→started→completed→closed/cancelled; motivos obligatorios al rechazar/cancelar |
| `technician_user_id`         | BIGINT       | Nullable, FK users set null |
| `provider_name`              | VARCHAR(255) | Nullable (sin módulo de proveedores) |
| `problem_description`        | TEXT         | Required    |
| `diagnosis` + flags          | TEXT/BOOLEAN | `is_repairable`, `requires_parts`, `recommendations` |
| `work_performed`             | TEXT         | Required al completar |
| `spare_parts_used`           | TEXT         | Nullable (sin tabla de detalle) |
| Condiciones                  | VARCHAR(30)  | `condition_at_receipt/completion/close` |
| `result` / `result_status`    | VARCHAR(30)  | Técnico (repaired_*/irreparable/requires_followup) / operativo (available/assigned/damaged/retired) |
| Costos                       | NUMERIC(14,2)| `estimated/labor/materials/external/actual` (calculado), CHECK >= 0 |
| `currency` / `observations`  | CHAR(3)/TEXT | Nullable    |
| `document_file_ids`          | JSONB        | Nullable, refs a files (metadata del movimiento) |
| `created_at` / `updated_at`  | TIMESTAMP    |             |

> **Nota de implementación (UC-INV-030):** PKs `BIGINT` con FKs reales; sin tabla de actividades/materiales (texto + costos en la principal); sin `reported_by/reported_at` separados (`requested_by/requested_at`); máquina de 7 estados (ver §22); índice único parcial 1 mantenimiento no-terminal por activo; asignación vigente conservada durante la intervención; `retired` admitido como resultado con cierre (decisión aprobada).

### **Tipo**

- `preventive`
- `corrective`

### **Estado**

- `reported`
- `diagnosed`
- `in_progress`
- `completed`
- `cancelled`

### **Reglas**

- El activo debe existir.
- El activo no puede estar retirado.
- Los estados deben ser consistentes con la operación de mantenimiento.
- El inicio de un mantenimiento que inmoviliza el bien cambia su estado a `in_maintenance`.
- La finalización debe registrar el resultado.
- El historial de mantenimiento es permanente.

## **7.8.&#x20;**`asset_audits`

Propósito: representar una jornada o proceso de verificación física.

| Campo                    | Tipo         | Restricción |
| ------------------------ | ------------ | ----------- |
| `id`                     | BIGINT       | PK          |
| `audit_number`           | VARCHAR(30)  | Unique (AUD-000001) |
| `name`                   | VARCHAR(150) | Required    |
| `description`            | TEXT         | Nullable    |
| `scope_type`             | VARCHAR(20)  | CHECK all/unit/location/selection |
| `scope_unit_id`          | BIGINT       | Nullable, FK restrict (solo scope unit) |
| `scope_location_id`      | BIGINT       | Nullable, FK restrict (solo scope location) |
| `scope_asset_ids`        | JSONB        | Nullable (solo scope selection) |
| `status`                 | VARCHAR(20)  | CHECK draft/planned/in_progress/under_review/approved/closed/cancelled |
| Actores/fechas           | —            | scheduled/started/completed/approved/closed/cancelled + usuarios; approval/rejection/cancellation reasons |
| `responsible_user_id`    | BIGINT       | FK users restrict |
| `created_by`             | BIGINT       | FK users restrict |
| `observations`           | TEXT         | Nullable    |
| `created_at`             | TIMESTAMP    |             |
| `updated_at`             | TIMESTAMP    |             |

### **Scope (implementado)**

- `all` (excluye retirados y eliminados), `unit`, `location`, `selection` (conjunto explícito validado).

### **Estado (implementado)**

- `draft` → `planned` → `in_progress` → `under_review` → `approved` → `closed`, más `cancelled` desde no-terminales.
- Ver §23 para la matriz de transiciones.

> **Nota de implementación (UC-INV-040):** PKs `BIGINT` con FKs reales; sin `code` genérico (se usa `audit_number`); alcance excluyente validado por `CHECK`; contadores NO persistidos (se calculan). El alcance debe incluir al menos un activo inventariable al crear la auditoría y al iniciarla (`auditScopeInvalid` si está vacío); si el alcance queda vacío entre la creación y el inicio, la UI muestra el error sin 500.

La jornada tiene un alcance definido, y los bienes que forman parte de la jornada se registran en `asset_audit_items`.

## **7.9.&#x20;**`asset_audit_items`

Propósito: registrar la verificación individual de cada bien en una jornada.

| Campo                     | Tipo        | Restricción        |
| ------------------------- | ----------- | ------------------ |
| `id`                      | ULID        | PK                 |
| `audit_id`                | BIGINT      | FK asset_audits cascade |
| `asset_id`                | BIGINT      | Nullable, FK assets restrict (null = hallazgo) |
| `result`                  | VARCHAR(30) | CHECK pending/verified/not_found/location|custodian|condition|identification_mismatch/multiple_mismatches/requires_review/unregistered |
| `verified_at` / `verified_by` | TIMESTAMP/BIGINT | FK users set null |
| `observed_location_id`    | BIGINT       | Nullable, FK restrict |
| `observed_custodian_employee_id` / `observed_custodian_unit_id` | BIGINT | Nullable, FKs restrict + CHECK exclusiva |
| `observed_condition`      | VARCHAR(30)  | Nullable    |
| `observed_code/serial/description` | VARCHAR | Datos observados (comparan con snapshots) |
| `correction_*`           | —            | `corrected_by/at` + `correction_reason` (trazabilidad de correcciones) |
| `document_file_ids`      | JSONB        | Nullable, refs a files |
| `resolution_status`       | VARCHAR(20)  | CHECK open/resolved/dismissed |
| `corrective_action`      | TEXT         | Obligatoria al resolver |
| `corrective_reference_*` | VARCHAR/BIGINT | Tipo (transfer/maintenance/assignment/disposal/other) + id validado |
| `resolved_*`             | —            | `resolved_by/at` + `resolution_notes` |
| `finding_type`           | VARCHAR(30)  | Solo hallazgos: out_of_scope_identified/unidentified/unknown_identification/possible_duplicate |
| Snapshots esperados      | —            | code/asset_number/serial/description/unit/location/custodios/status/condition congelados al iniciar |
| `created_at` / `updated_at` | TIMESTAMP  |             |

### **Resultado (implementado)**

- `pending`, `verified`, `not_found`, `location_mismatch`, `custodian_mismatch`, `condition_mismatch`, `identification_mismatch`, `multiple_mismatches`, `requires_review` (explícito), `unregistered` (solo hallazgos).

### **Resolución (implementada)**

- `open`, `resolved` (exige acción correctiva + referencia salvo `other`), `dismissed` (exige justificación). Columnas en la fila del ítem; el cierre exige cero resoluciones abiertas en discrepancias.

### **Reglas (implementadas)**

- Un activo no se repite por jornada (unique parcial + `asset_id` not null).
- Hallazgos con `asset_id` null + `finding_type`; unique parciales por código/serie observados.
- El resultado se auto-compara en Application; `requires_review` es override explícito.
- Re-verificar exige motivo y resetea la resolución (nueva evidencia supersede).
- Verificar/cerrar solo en estados de campo; cerradas son inmutables.
- La conciliación referencia operaciones patrimoniales reales sin ejecutarlas.

## **7.10.&#x20;**`asset_disposals`

Propósito: registrar solicitudes, aprobación y ejecución de bajas.

| Campo                        | Tipo         | Restricción |
| ---------------------------- | ------------ | ----------- |
| `id`                         | BIGINT       | PK          |
| `disposal_number`            | VARCHAR(30)  | Unique (DSP-000001) |
| `asset_id`                   | BIGINT       | FK assets cascade |
| `status`                     | VARCHAR(20)  | CHECK draft/pending_review/under_review/approved/rejected/executed/cancelled |
| `reason` / `method`          | VARCHAR(30)  | CHECK motivo/método + matriz de compatibilidad |
| `justification`              | TEXT         | Required (mínimo 10; 20 para `other`) |
| Snapshots de origen          | —            | Código, placa, serie, descripción, categoría/marca FK, estado, condición, unidad, ubicación, custodios |
| Actores/fechas por fase      | BIGINT/TIMESTAMP | requested/submitted/review/assessment/approved/rejected/cancelled/executed + `effective_at`; motivos obligatorios al rechazar/cancelar |
| `assessment_*`               | —            | Notas + recomendación (proceed/reject); obligatoria para aprobar |
| `source_maintenance_id` / `source_finding_id` | BIGINT | Nullable, FKs restrict (trazabilidad de origen) |
| `document_file_ids`          | JSONB        | Nullable, refs a files (obligatorios según motivo/método al ejecutar) |
| `observations`               | TEXT         | Nullable    |
| `created_at` / `updated_at`  | TIMESTAMP    |             |

### **Motivos (implementados)**

- `irreparable`, `obsolete`, `surplus`, `lost`, `stolen`, `destroyed`, `damaged`, `other` (con justificación extendida obligatoria).

### **Métodos (implementados)**

- `recycling`, `donation`, `sale`, `destruction`, `return_to_supplier`, `scrapping`, `not_applicable`.

### **Estado (implementado)**

- `draft` → `pending_review` → `under_review` → `approved` → `executed`, más `rejected`/`cancelled` terminales. Ver §24.

> **Nota de implementación (UC-INV-050):** PKs `BIGINT` con FKs reales; índice único parcial 1 disposición activa por activo; sin autoaprobación; evaluación técnica obligatoria para aprobar; evidencias obligatorias según matriz motivo/método al ejecutar; `retired` solo vía ejecución (ver §24).

### **Motivos**

- `obsolete`
- `irreparable_damage`
- `loss`
- `theft`
- `unused`
- `replacement`
- `other`

### **Estado**

- `pending`
- `approved`
- `rejected`
- `executed`
- `cancelled`

### **Reglas**

- Un activo solo puede tener una baja vigente en proceso.
- Una baja ejecutada implica `retired`.
- Una baja no se elimina.
- Una baja ejecutada no debe revertirse mediante edición.
- Se deben cerrar las asignaciones vigentes.
- Debe conservarse la trazabilidad.

## **7.11.&#x20;**`asset_movements`

Propósito: mantener una bitácora patrimonial de eventos y movimientos.

Esta tabla es fundamental para la trazabilidad.

No debe confundirse con `asset_transfers` ni `asset_assignments`. Su finalidad es registrar el historial de los hechos que modifican o afectan el estado del activo.

| Campo                        | Tipo        | Restricción |
| ---------------------------- | ----------- | ----------- |
| `id`                         | ULID        | PK          |
| `asset_id`                   | ULID        | FK assets   |
| `movement_type`              | VARCHAR(40) | Required    |
| `occurred_at`                | TIMESTAMP   | Required    |
| `performed_by`               | ULID        | Required    |
| `source_unit_id`             | ULID        | Nullable    |
| `destination_unit_id`        | ULID        | Nullable    |
| `source_location_id`         | ULID        | Nullable    |
| `destination_location_id`    | ULID        | Nullable    |
| `source_custodian_type`      | VARCHAR(20) | Nullable    |
| `source_custodian_id`        | ULID        | Nullable    |
| `destination_custodian_type` | VARCHAR(20) | Nullable    |
| `destination_custodian_id`   | ULID        | Nullable    |
| `previous_status`            | VARCHAR(30) | Nullable    |
| `new_status`                 | VARCHAR(30) | Nullable    |
| `previous_condition`         | VARCHAR(30) | Nullable    |
| `new_condition`              | VARCHAR(30) | Nullable    |
| `reference_type`             | VARCHAR(50) | Nullable    |
| `reference_id`               | ULID        | Nullable    |
| `description`                | TEXT        | Nullable    |
| `metadata`                   | JSONB       | Nullable    |
| `created_at`                 | TIMESTAMP   |             |

### **Tipos de movimiento**

| Tipo                    | Evento                  |
| ----------------------- | ----------------------- |
| `registered`            | Registro inicial        |
| `assigned`              | Asignación              |
| `returned`              | Devolución              |
| `transferred`           | Transferencia           |
| `location_changed`      | Cambio de ubicación     |
| `custodian_changed`     | Cambio de custodio      |
| `status_changed`        | Cambio de estado        |
| `condition_changed`     | Cambio de condición     |
| `maintenance_started`   | Inicio de mantenimiento |
| `maintenance_completed` | Fin de mantenimiento    |
| `audit_discrepancy`     | Discrepancia            |
| `lost_reported`         | Extravío                |
| `loss_recovered`        | Recuperación            |
| `disposal_requested`    | Solicitud de baja       |
| `disposed`              | Baja ejecutada          |
| `document_attached`     | Documentación vinculada |
| `other`                 | Otro                    |

### **Reglas**

- Los movimientos son append-only.
- No se actualizan ni eliminan.
- Las correcciones se registran como nuevos eventos.
- Los movimientos deben generarse dentro de las transacciones de dominio correspondientes.
- Los movimientos deben permitir consultar los valores previos y posteriores.
- `reference_type` y `reference_id` pueden asociar un movimiento con la operación de origen, por ejemplo una transferencia, mantenimiento o asignación.

**Diferencia entre los tres registros**

- Asignación: representa una relación de custodia a lo largo del tiempo.
- Transferencia: representa una operación administrativa de cambio de destino.
- Movimiento: representa la evidencia histórica del evento patrimonial.

## **7.12.&#x20;**`asset_documents`

Propósito: asociar documentación de respaldo con los registros patrimoniales.

| Campo           | Tipo        | Restricción |
| --------------- | ----------- | ----------- |
| `id`            | ULID        | PK          |
| `asset_id`      | ULID        | FK assets   |
| `document_type` | VARCHAR(30) | Required    |
| `file_id`       | ULID        | Required    |
| `attached_by`   | ULID        | Required    |
| `attached_at`   | TIMESTAMP   | Required    |
| `description`   | TEXT        | Nullable    |
| `created_at`    | TIMESTAMP   |             |

### **Tipos de documento**

- `photo`
- `acquisition`
- `assignment`
- `return`
- `transfer`
- `maintenance`
- `audit`
- `disposal`
- `other`

### **Asociación**

Esta tabla asocia documentos directamente al activo.

Para documentos pertenecientes a operaciones específicas (transferencias, mantenimientos, auditorías, bajas), se recomienda una segunda tabla que permita asociarlos a la operación concreta.

## **7.13.&#x20;**`asset_operation_documents`

Propósito: vincular archivos con operaciones patrimoniales concretas.

| Campo            | Tipo        | Restricción |
| ---------------- | ----------- | ----------- |
| `id`             | ULID        | PK          |
| `operation_type` | VARCHAR(30) | Required    |
| `operation_id`   | ULID        | Required    |
| `file_id`        | ULID        | Required    |
| `document_type`  | VARCHAR(30) | Required    |
| `description`    | TEXT        | Nullable    |
| `attached_by`    | ULID        | Required    |
| `attached_at`    | TIMESTAMP   | Required    |
| `created_at`     | TIMESTAMP   |             |

### `operation_type`

- `assignment`
- `transfer`
- `maintenance`
- `audit`
- `disposal`

### **Diseño**

Se evita una FK polimórfica convencional porque las operaciones pertenecen a tablas distintas.

La asociación se valida desde Application y Domain, incluyendo el acceso y la autorización. Si se requiere integridad referencial estricta para documentos de operaciones, se podría sustituir este diseño por tablas de asociación específicas, pero para el MVP esta tabla polimórfica controlada resulta práctica.

# **8. Reglas de integridad y restricciones del modelo**

## **8.1. Restricciones de base de datos**

Estas restricciones deben implementarse directamente en PostgreSQL, además de las validaciones de dominio.

| Restricción                   | Implementación                        |
| ----------------------------- | ------------------------------------- |
| Código interno único          | Unique index                          |
| Número patrimonial único      | Unique parcial cuando no null         |
| Una asignación vigente        | Unique parcial sobre `asset_id`       |
| No duplicar bien en jornada   | Unique `(audit_id, asset_id)`         |
| Estados válidos               | Enum de dominio y/o Check             |
| Costos no negativos           | Check                                 |
| Valor adquisición no negativo | Check                                 |
| Fechas consistentes           | Check cuando aplique                  |
| Categorías no duplicadas      | Unique code                           |
| Ubicaciones no duplicadas     | Unique code                           |
| Baja en proceso única         | Restricción sobre solicitudes activas |
| Transferencias concurrentes   | Locks de fila                         |

### **Ejemplos de restricciones PostgreSQL**

```
CREATE UNIQUE INDEX assets_asset_number_unique
ON assets (asset_number)
WHERE asset_number IS NOT NULL;

CREATE UNIQUE INDEX asset_assignments_one_active
ON asset_assignments (asset_id)
WHERE ended_at IS NULL;

CREATE UNIQUE INDEX asset_audit_items_unique_asset
ON asset_audit_items (audit_id, asset_id)
WHERE asset_id IS NOT NULL;

CREATE CHECK (acquisition_value IS NULL OR acquisition_value >= 0);
```

Los nombres y tipos definitivos se ajustarán a las migraciones reales de OPSIS. Estos fragmentos son referencias de diseño, no migraciones listas para ejecutar.

## **8.2. Integridad de operaciones**

| Operación     | Validaciones                                              |
| ------------- | --------------------------------------------------------- |
| Crear activo  | Código, categoría, ubicación, unidad                      |
| Asignar       | Estado asignable, custodio válido, sin asignación vigente |
| Devolver      | Asignación vigente                                        |
| Transferir    | Destino válido, origen vigente, estado permitido          |
| Aprobar       | Permiso, separación de funciones                          |
| Ejecutar      | Estado de aprobación, validación del origen, concurrencia |
| Mantenimiento | Activo válido, estado compatible                          |
| Verificar     | Jornada activa, bien dentro del alcance                   |
| Baja          | Aprobación, estado compatible                             |
| Documentar    | Archivo válido, autorización, entidad existente           |

# **9. Flujo de estados del activo**

## **9.1. Ciclo de vida**

\#chatgpt-mermaid-\_r_6de\_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;fill:rgb(13, 13, 13);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-\_r_6de\_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6de\_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-\_r_6de\_ .error-icon{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6de\_ .error-text{fill:rgb(13, 13, 13);stroke:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-\_r_6de\_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-\_r_6de\_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-\_r_6de\_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-\_r_6de\_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-\_r_6de\_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-\_r_6de\_ .marker{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ .marker.cross{stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;font-size:16px;}#chatgpt-mermaid-\_r_6de\_ p{margin:0;}#chatgpt-mermaid-\_r_6de\_ defs [id$="-barbEnd"]{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ g.stateGroup text{fill:rgb(83, 154, 248);stroke:none;font-size:10px;}#chatgpt-mermaid-\_r_6de\_ g.stateGroup text{fill:rgb(13, 13, 13);stroke:none;font-size:10px;}#chatgpt-mermaid-\_r_6de\_ g.stateGroup .state-title{font-weight:bolder;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ g.stateGroup rect{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6de\_ g.stateGroup line{stroke:rgb(143, 143, 143);stroke-width:1;}#chatgpt-mermaid-\_r_6de\_ .transition{stroke:rgb(143, 143, 143);stroke-width:1;fill:none;}#chatgpt-mermaid-\_r_6de\_ .stateGroup .composit{fill:transparent;border-bottom:1px;}#chatgpt-mermaid-\_r_6de\_ .stateGroup .alt-composit{fill:#e0e0e0;border-bottom:1px;}#chatgpt-mermaid-\_r_6de\_ .state-note{stroke:rgb(107, 198, 127);fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6de\_ .state-note text{fill:rgb(13, 13, 13);stroke:none;font-size:10px;}#chatgpt-mermaid-\_r_6de\_ .stateLabel .box{stroke:none;stroke-width:0;fill:rgb(222, 234, 251);opacity:0.5;}#chatgpt-mermaid-\_r_6de\_ .edgeLabel .label rect{fill:rgb(222, 234, 251);opacity:0.5;}#chatgpt-mermaid-\_r_6de\_ .edgeLabel{background-color:rgb(252, 252, 252);text-align:center;}#chatgpt-mermaid-\_r_6de\_ .edgeLabel p{background-color:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6de\_ .edgeLabel rect{opacity:0.5;background-color:rgb(252, 252, 252);fill:rgb(252, 252, 252);}#chatgpt-mermaid-\_r_6de\_ .edgeLabel .label text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .label div .edgeLabel{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .stateLabel text{fill:rgb(13, 13, 13);font-size:10px;font-weight:bold;}#chatgpt-mermaid-\_r_6de\_ .node circle.state-start{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ .node .fork-join{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ .node circle.state-end{fill:rgb(83, 154, 248);stroke:transparent;stroke-width:1.5;}#chatgpt-mermaid-\_r_6de\_ .end-state-inner{fill:transparent;stroke-width:1.5;}#chatgpt-mermaid-\_r_6de\_ .node rect{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6de\_ .node polygon{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6de\_ [id$="-barbEnd"]{fill:rgb(143, 143, 143);}#chatgpt-mermaid-\_r_6de\_ .statediagram-cluster rect{fill:rgb(222, 234, 251);stroke:rgb(83, 154, 248);stroke-width:1px;}#chatgpt-mermaid-\_r_6de\_ .cluster-label,#chatgpt-mermaid-\_r_6de\_ .nodeLabel{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .statediagram-cluster rect.outer{rx:5px;ry:5px;}#chatgpt-mermaid-\_r_6de\_ .statediagram-state .divider{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6de\_ .statediagram-state .title-state{rx:5px;ry:5px;}#chatgpt-mermaid-\_r_6de\_ .statediagram-cluster.statediagram-cluster .inner{fill:transparent;}#chatgpt-mermaid-\_r_6de\_ .statediagram-cluster.statediagram-cluster-alt .inner{fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6de\_ .statediagram-cluster .inner{rx:0;ry:0;}#chatgpt-mermaid-\_r_6de\_ .statediagram-state rect.basic{rx:5px;ry:5px;}#chatgpt-mermaid-\_r_6de\_ .statediagram-state rect.divider{stroke-dasharray:10,10;fill:rgb(243, 243, 243);}#chatgpt-mermaid-\_r_6de\_ .note-edge{stroke-dasharray:5;}#chatgpt-mermaid-\_r_6de\_ .statediagram-note rect{fill:rgb(243, 243, 243);stroke:rgb(107, 198, 127);stroke-width:1px;rx:0;ry:0;}#chatgpt-mermaid-\_r_6de\_ .statediagram-note rect{fill:rgb(243, 243, 243);stroke:rgb(107, 198, 127);stroke-width:1px;rx:0;ry:0;}#chatgpt-mermaid-\_r_6de\_ .statediagram-note text{fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .statediagram-note .nodeLabel{color:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ .statediagram .edgeLabel{color:red;}#chatgpt-mermaid-\_r_6de\_ [id$="-dependencyStart"],#chatgpt-mermaid-\_r_6de\_ [id$="-dependencyEnd"]{fill:rgb(143, 143, 143);stroke:rgb(143, 143, 143);stroke-width:1;}#chatgpt-mermaid-\_r_6de\_ .statediagramTitleText{text-anchor:middle;font-size:18px;fill:rgb(13, 13, 13);}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].statediagram-cluster rect{fill:rgb(222, 234, 251);stroke:url(#chatgpt-mermaid-\_r_6de\_-gradient);stroke-width:1;}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].statediagram-cluster rect.outer{rx:5px;ry:5px;filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ .node .neo-node{stroke:rgb(83, 154, 248);}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node rect,#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].cluster rect,#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-\_r_6de\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-\_r_6de\_-gradient);stroke-width:1px;}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node .neo-line path{stroke:rgb(83, 154, 248);filter:none;}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-\_r_6de\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-\_r_6de\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-\_r_6de\_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-\_r_6de\_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,Segoe UI,Helvetica,Apple Color Emoji,Arial,sans-serif,Segoe UI Emoji,Segoe UI Symbol;}availableassignedin_maintenancedamagedlostretiredRegistroAsignaciónDevoluciónTransferenciaMantenimientoMantenimientoFinalizaciónFinalización con custodiavigenteDañoDañoReparaciónReparaciónExtravíoExtravíoRecuperaciónRecuperación conreparaciónBajaBajaBajaBajaBaja

Este diagrama es conceptual. El estado de retorno desde mantenimiento o recuperación debe determinarse mediante la operación y el contexto del activo, no por una transición automática indiscriminada.

## **9.2. Consideraciones**

- Un activo disponible puede no tener asignación vigente.
- Un activo asignado debe tener asignación vigente.
- Un activo en mantenimiento no debe recibir nuevas asignaciones.
- Un activo dañado debe tener restricciones de uso definidas.
- Un activo extraviado debe suspender las operaciones ordinarias de custodia.
- Un activo retirado no participa en operaciones normales.
- Las transiciones de estado deben estar controladas por Actions.

# **10. Casos de uso**

## **10.1. Gestión de activos**

| Código     | Caso de uso                 | Actor                       |
| ---------- | --------------------------- | --------------------------- |
| UC-INV-001 | Registrar bien              | Administrador de inventario |
| UC-INV-002 | Consultar bienes            | Usuario autorizado          |
| UC-INV-003 | Editar información del bien | Administrador               |
| UC-INV-004 | Consultar ficha patrimonial | Usuario autorizado          |
| UC-INV-005 | Clasificar bienes           | Administrador               |
| UC-INV-006 | Consultar historial         | Usuario autorizado          |

## **10.2. Custodia**

| Código     | Caso de uso                     | Actor                     |
| ---------- | ------------------------------- | ------------------------- |
| UC-INV-010 | Asignar bien                    | Responsable de inventario |
| UC-INV-011 | Registrar devolución            | Responsable de inventario |
| UC-INV-012 | Consultar asignaciones          | Usuario autorizado        |
| UC-INV-013 | Consultar historial de custodia | Usuario autorizado        |

## **10.3. Transferencias**

| Código     | Caso de uso              | Actor                  |
| ---------- | ------------------------ | ---------------------- |
| UC-INV-020 | Solicitar transferencia  | Responsable autorizado |
| UC-INV-021 | Aprobar transferencia    | Aprobador              |
| UC-INV-022 | Rechazar transferencia   | Aprobador              |
| UC-INV-023 | Ejecutar transferencia   | Responsable autorizado |
| UC-INV-024 | Cancelar transferencia   | Solicitante/autorizado |
| UC-INV-025 | Registrar cambio directo | Responsable autorizado |

## **10.4. Mantenimiento**

| Código     | Caso de uso             | Actor               |
| ---------- | ----------------------- | ------------------- |
| UC-INV-030 | Reportar incidencia     | Usuario autorizado  |
| UC-INV-031 | Registrar diagnóstico   | Técnico/responsable |
| UC-INV-032 | Iniciar mantenimiento   | Responsable         |
| UC-INV-033 | Finalizar mantenimiento | Responsable         |
| UC-INV-034 | Consultar historial     | Usuario autorizado  |

## **10.5. Verificación física**

| Código     | Caso de uso              | Actor                  |
| ---------- | ------------------------ | ---------------------- |
| UC-INV-040 | Crear jornada            | Auditor/responsable    |
| UC-INV-041 | Registrar verificación   | Verificador            |
| UC-INV-042 | Registrar discrepancia   | Verificador            |
| UC-INV-043 | Regularizar discrepancia | Responsable autorizado |
| UC-INV-044 | Cerrar jornada           | Auditor/responsable    |

## **10.6. Bajas**

| Código     | Caso de uso    | Actor                  |
| ---------- | -------------- | ---------------------- |
| UC-INV-050 | Solicitar baja | Responsable            |
| UC-INV-051 | Aprobar baja   | Aprobador              |
| UC-INV-052 | Rechazar baja  | Aprobador              |
| UC-INV-053 | Ejecutar baja  | Responsable autorizado |

## **10.7. Reportes y configuración**

| Código     | Caso de uso             | Actor              |
| ---------- | ----------------------- | ------------------ |
| UC-INV-060 | Consultar reportes      | Usuario autorizado |
| UC-INV-061 | Exportar inventario     | Usuario autorizado |
| UC-INV-070 | Administrar categorías  | Administrador      |
| UC-INV-071 | Administrar marcas      | Administrador      |
| UC-INV-072 | Administrar ubicaciones | Administrador      |
| UC-INV-073 | Configurar parámetros   | Administrador      |

# **11. Application Layer — Actions**

Las Actions deben ser la interfaz de ejecución de las operaciones del módulo. Livewire debe delegar en ellas, no contener reglas patrimoniales.

## **11.1. Assets**

```
CreateAssetAction
UpdateAssetAction
GetAssetDetailsAction
SearchAssetsAction
ChangeAssetStatusAction
GetAssetMovementHistoryAction
```

## **11.2. Assignments**

```
AssignAssetAction
ReturnAssetAction
GetAssetAssignmentHistoryAction
GetCurrentAssetAssignmentAction
```

## **11.3. Transfers**

```
RequestAssetTransferAction
ApproveAssetTransferAction
RejectAssetTransferAction
ExecuteAssetTransferAction
CancelAssetTransferAction
ExecuteDirectAssetTransferAction
```

## **11.4. Maintenance**

```
ReportAssetIncidentAction
DiagnoseAssetMaintenanceAction
StartAssetMaintenanceAction
CompleteAssetMaintenanceAction
CancelAssetMaintenanceAction
GetAssetMaintenanceHistoryAction
```

## **11.5. Audits**

```
CreateAssetAuditAction
PopulateAssetAuditItemsAction
VerifyAssetAuditItemAction
RegisterAssetAuditDiscrepancyAction
ResolveAssetAuditDiscrepancyAction
CompleteAssetAuditAction
```

## **11.6. Disposals**

```
RequestAssetDisposalAction
ApproveAssetDisposalAction
RejectAssetDisposalAction
ExecuteAssetDisposalAction
CancelAssetDisposalAction
```

## **11.7. Reports**

```
GetInventorySummaryQuery
GetInventoryByCategoryQuery
GetInventoryByUnitQuery
GetInventoryByLocationQuery
GetInventoryByCustodianQuery
GetInventoryStatusReportQuery
GetInventoryMovementReportQuery
GetInventoryMaintenanceReportQuery
GetInventoryAuditReportQuery
GetInventoryDisposalReportQuery
```

Recomendación: las Queries de reportes deben implementarse como consultas especializadas, evitando convertir los reportes en Actions que ejecuten mutaciones.

# **12. Eventos de dominio**

El módulo debe emitir eventos que permitan la trazabilidad, la integración con otros módulos y posibles automatizaciones.

| Evento                          | Cuándo                              |
| ------------------------------- | ----------------------------------- |
| `AssetRegistered`               | Se registra un activo               |
| `AssetUpdated`                  | Se modifica información descriptiva |
| `AssetAssigned`                 | Se asigna un activo                 |
| `AssetReturned`                 | Se devuelve un activo               |
| `AssetTransferRequested`        | Se solicita transferencia           |
| `AssetTransferApproved`         | Se aprueba                          |
| `AssetTransferRejected`         | Se rechaza                          |
| `AssetTransferred`              | Se ejecuta transferencia            |
| `AssetMaintenanceReported`      | Se reporta mantenimiento            |
| `AssetMaintenanceStarted`       | Se inicia mantenimiento             |
| `AssetMaintenanceCompleted`     | Se finaliza mantenimiento           |
| `AssetConditionChanged`         | Se cambia condición                 |
| `AssetStatusChanged`            | Se cambia estado                    |
| `AssetAuditCreated`             | Se crea jornada                     |
| `AssetAuditDiscrepancyDetected` | Se detecta discrepancia             |
| `AssetAuditCompleted`           | Se cierra jornada                   |
| `AssetDisposalRequested`        | Se solicita baja                    |
| `AssetDisposalApproved`         | Se aprueba baja                     |
| `AssetDisposed`                 | Se ejecuta baja                     |

Estos eventos pueden servir posteriormente para:

- Notificaciones.
- Historial.
- Reporting.
- Integración con WorkflowModule.
- Alertas.
- Automatizaciones.

La persistencia del evento y del movimiento patrimonial debe formar parte de la transacción de la operación. Si la publicación hacia otros módulos se hace de forma asíncrona, se recomienda utilizar Outbox Pattern cuando se requiera garantizar entrega.

# **13. Estructura DDD del módulo**

```
src/
└── InventoryModule/
    ├── Domain/
    │   ├── Entities/
    │   │   ├── Asset.php
    │   │   ├── AssetAssignment.php
    │   │   ├── AssetTransfer.php
    │   │   ├── AssetMaintenance.php
    │   │   ├── AssetAudit.php
    │   │   ├── AssetAuditItem.php
    │   │   └── AssetDisposal.php
    │   ├── Enums/
    │   │   ├── AssetStatus.php
    │   │   ├── AssetCondition.php
    │   │   ├── AssetCustodianType.php
    │   │   ├── AssetTransferStatus.php
    │   │   ├── AssetMaintenanceStatus.php
    │   │   ├── AssetAuditResult.php
    │   │   └── AssetDisposalStatus.php
    │   ├── ValueObjects/
    │   │   ├── AssetCode.php
    │   │   ├── AssetNumber.php
    │   │   └── AssetSerialNumber.php
    │   ├── Events/
    │   ├── Exceptions/
    │   ├── Services/
    │   └── Contracts/
    │
    ├── Application/
    │   ├── Actions/
    │   │   ├── Assets/
    │   │   ├── Assignments/
    │   │   ├── Transfers/
    │   │   ├── Maintenance/
    │   │   ├── Audits/
    │   │   └── Disposals/
    │   ├── DTOs/
    │   ├── Queries/
    │   ├── Services/
    │   ├── Contracts/
    │   └── Events/
    │
    ├── Infrastructure/
    │   ├── Models/
    │   │   ├── Asset.php
    │   │   ├── AssetCategory.php
    │   │   ├── AssetBrand.php
    │   │   ├── AssetLocation.php
    │   │   ├── AssetAssignment.php
    │   │   ├── AssetTransfer.php
    │   │   ├── AssetMaintenance.php
    │   │   ├── AssetAudit.php
    │   │   ├── AssetAuditItem.php
    │   │   ├── AssetDisposal.php
    │   │   ├── AssetMovement.php
    │   │   └── AssetDocument.php
    │   ├── Persistence/
    │   │   ├── Repositories/
    │   │   └── Queries/
    │   ├── Providers/
    │   └── Services/
    │
    └── Presentation/
        ├── Controllers/
        ├── Livewire/
        │   ├── Dashboard/
        │   ├── Assets/
        │   ├── Assignments/
        │   ├── Transfers/
        │   ├── Maintenance/
        │   ├── Audits/
        │   ├── Disposals/
        │   ├── Reports/
        │   └── Settings/
        ├── Views/
        ├── Routes/
        └── Policies/
```

Arquitectura: Domain mantiene las reglas, Application ejecuta casos de uso, Infrastructure implementa persistencia e integraciones, Presentation expone las operaciones a través de Livewire, controladores y vistas.

# **14. RBAC — Permisos**

## **14.1. Permisos**

| Permiso                        | Descripción                    |
| ------------------------------ | ------------------------------ |
| `inventory.viewAny`            | Consultar inventario           |
| `inventory.assets.create`      | Registrar bienes               |
| `inventory.assets.update`      | Editar bienes                  |
| `inventory.assets.view`        | Consultar ficha                |
| `inventory.assignments.create` | Asignar                        |
| `inventory.assignments.return` | Devolver                       |
| `inventory.assignments.view`   | Consultar asignaciones         |
| `inventory.transfers.request`  | Solicitar transferencia        |
| `inventory.transfers.approve`  | Aprobar transferencia          |
| `inventory.transfers.reject`   | Rechazar transferencia         |
| `inventory.transfers.execute`  | Ejecutar transferencia         |
| `inventory.transfers.direct`   | Ejecutar transferencia directa |
| `inventory.maintenance.manage` | Gestionar mantenimiento        |
| `inventory.audits.manage`      | Gestionar verificaciones       |
| `inventory.audits.resolve`     | Regularizar discrepancias      |
| `inventory.disposals.request`  | Solicitar baja                 |
| `inventory.disposals.approve`  | Aprobar baja                   |
| `inventory.disposals.execute`  | Ejecutar baja                  |
| `inventory.reports.view`       | Consultar reportes             |
| `inventory.reports.export`     | Exportar                       |
| `inventory.settings.manage`    | Gestionar configuración        |

## **14.2. Roles sugeridos**

| Rol                         | Responsabilidades                    |
| --------------------------- | ------------------------------------ |
| Administrador de inventario | Administración general               |
| Responsable de inventario   | Registro, asignación y operación     |
| Aprobador patrimonial       | Aprobación de transferencias y bajas |
| Verificador                 | Verificación física                  |
| Técnico                     | Mantenimiento                        |
| Consulta                    | Consulta autorizada                  |

## **14.3. Alcance organizativo**

Los permisos no deben limitarse exclusivamente a la acción.

Debe contemplarse el alcance de los registros:

- Inventario global.
- Inventario de una unidad.
- Inventario de unidades descendientes.
- Inventario de una ubicación.
- Inventario personal, cuando corresponda.

La autorización debe validarse en Application/Policies, no solamente ocultando botones.

**Separación de funciones**

Para transferencias que requieren aprobación y para bajas, la política debe impedir que el solicitante apruebe su propia operación, salvo que una política institucional excepcional lo permita y quede debidamente auditada.

# **15. Dashboard e indicadores**

## **15.1. KPIs**

Total de bienes

# **Inventario**

Todos los bienes activos del registro patrimonial.

Asignados

# **Custodia**

Bienes bajo responsabilidad.

Disponibles

# **Disponibilidad**

Bienes aptos para asignación.

En mantenimiento

# **Mantenimiento**

Bienes temporalmente inmovilizados.

### **Indicadores adicionales**

- Bienes dañados.
- Bienes extraviados.
- Bienes retirados.
- Transferencias pendientes.
- Mantenimientos activos.
- Mantenimientos vencidos, si se gestionan fechas programadas.
- Verificaciones pendientes.
- Discrepancias abiertas.
- Bajas pendientes.

### **Distribuciones**

- Por categoría.
- Por unidad organizativa.
- Por ubicación.
- Por condición.
- Por estado.
- Por custodio.

### **Actividad reciente**

- Bienes registrados.
- Asignaciones.
- Devoluciones.
- Transferencias.
- Incidencias.
- Bajas.

# **16. Integración con OPSIS**

| Módulo             | Integración                                                   |
| ------------------ | ------------------------------------------------------------- |
| IdentityModule     | Usuarios ejecutores, permisos y autenticación                 |
| PeopleModule       | Identificación de empleados y custodios                       |
| OrganizationModule | Unidades organizativas                                        |
| GeographyModule    | Solo si las ubicaciones físicas requieren contexto geográfico |
| FilesModule        | Documentos y evidencias                                       |
| WorkflowModule     | Flujos de aprobación, si se decide externalizar la aprobación |
| ReportingModule    | Consultas y reportes consolidados                             |

## **16.1. Integración con PeopleModule**

InventoryModule no debe depender directamente de modelos Eloquent de PeopleModule.

Debe consumir un contrato que permita:

- Resolver empleado.
- Consultar información básica.
- Validar que el empleado existe.
- Consultar su unidad organizativa actual, cuando sea necesario.
- Validar estado laboral, si la política lo exige.

## **16.2. Integración con OrganizationModule**

Debe consumir un contrato para:

- Validar unidades organizativas.
- Consultar nombre de unidad.
- Validar estructura organizativa.
- Consultar alcance organizativo.
- Validar unidad destino.

## **16.3. Custodia organizativa**

Cuando un bien sea asignado a una unidad organizativa, `custodian_type = organizational_unit`.

No debe requerirse un empleado como custodio para poder registrar una asignación.

# **17. Estrategia de implementación**

**No recomiendo construir todo el módulo simultáneamente.**

El alcance definitivo puede ser amplio, pero su implementación debe progresar en etapas funcionales.

Fase 1 — MVP patrimonial

## **Registro y consulta**

- Categorías.
- Marcas.
- Ubicaciones.
- Registro de bienes.
- Listado y filtros.
- Ficha del bien.
- Documentos.
- Dashboard inicial.
- Historial de registro y cambios relevantes.

Fase 2

## **Custodia y transferencias**

- Asignaciones.
- Devoluciones.
- Historial de custodia.
- Transferencias directas.
- Transferencias aprobadas.
- Actas.
- Movimientos.

Fase 3

## **Control patrimonial**

- Incidencias.
- Mantenimiento.
- Verificación física.
- Discrepancias.
- Bajas.

Fase 4

## **Analítica y automatización**

- Reportes avanzados.
- Etiquetas QR.
- Escaneo.
- Automatizaciones.
- Alertas.
- Integraciones.

## **17.1. Orden sugerido de desarrollo técnico**

| Orden | Elemento                      | Prioridad |
| ----- | ----------------------------- | --------- |
| 1     | Migraciones                   | Alta      |
| 2     | Enums y reglas de dominio     | Alta      |
| 3     | Modelos                       | Alta      |
| 4     | Contratos People/Organization | Alta      |
| 5     | Actions de activos            | Alta      |
| 6     | Catálogos                     | Alta      |
| 7     | Listado y ficha               | Alta      |
| 8     | Documentación                 | Alta      |
| 9     | Asignaciones                  | Alta      |
| 10    | Transferencias                | Alta      |
| 11    | Dashboard                     | Media     |
| 12    | Mantenimiento                 | Media     |
| 13    | Auditoría física              | Media     |
| 14    | Bajas                         | Media     |
| 15    | Reportes avanzados            | Media     |
| 16    | QR y automatización           | Posterior |

# **18. Criterios de aceptación del módulo**

El módulo se considerará funcionalmente aceptable cuando:

- Se puedan registrar bienes individualizados.
- Cada bien tenga un código interno único.
- Se pueda asociar categoría, marca, modelo y serial.
- Se pueda registrar el número patrimonial institucional.
- Se pueda asociar unidad organizativa y ubicación física.
- Se pueda asignar a un empleado o unidad organizativa.
- Se pueda devolver un bien.
- Se pueda consultar el historial de custodia.
- Se pueda cambiar custodio sin perder historial.
- Se puedan efectuar transferencias directas dentro de la unidad.
- Se puedan solicitar transferencias que requieran aprobación.
- Se pueda aprobar o rechazar una transferencia.
- Se pueda ejecutar una transferencia aprobada.
- Se puedan registrar incidencias y mantenimiento.
- Se pueda verificar físicamente el inventario.
- Se puedan registrar discrepancias.
- Se puedan regularizar discrepancias mediante operaciones controladas.
- Se puedan solicitar y ejecutar bajas.
- Se puedan adjuntar documentos.
- Se pueda consultar la trazabilidad del activo.
- Se puedan generar reportes básicos.
- Se respeten permisos y alcance organizativo.
- Se eviten operaciones concurrentes inconsistentes.
- Se conserve el historial de las operaciones patrimoniales.

# **19. Decisión arquitectónica final**

# **InventoryModule**

Control patrimonial individualizado con trazabilidad de custodia, adscripción organizativa, ubicación física y ciclo de vida.

Núcleo del dominio

- Assets.
- Assignments.
- Transfers.
- Movements.

  Procesos complementarios
- Maintenance.
- Audits.
- Disposals.
- Documents.

  Catálogos
- Categories.
- Brands.
- Locations.

  Integración
- PeopleModule.
- OrganizationModule.
- IdentityModule.
- FilesModule.
- ReportingModule.

Mi recomendación: aprobar este diseño como baseline funcional y arquitectónico de InventoryModule. Mantendría el MVP enfocado en registro patrimonial, ficha, custodia, transferencias y trazabilidad, dejando mantenimiento, verificaciones y bajas como módulos funcionales de la misma frontera de dominio, pero incorporándolos progresivamente.

Este diseño permite que OPSIS evolucione hacia un verdadero sistema de control patrimonial, sin convertirse prematuramente en un sistema de compras, contabilidad o almacenes.

El siguiente paso lógico sería convertir este baseline en un **documento de especificación técnica de InventoryModule**, con migraciones Laravel/PostgreSQL, contratos entre módulos, políticas RBAC, Actions, casos de uso y mapa definitivo de vistas Livewire.
# **20. Notas de implementación — UC-INV-010 / UC-INV-011 (2026-11-30)**

## **20.1. Migración**

- `2026_12_01_000001_create_asset_assignments_table` en `app/Modules/InventoryModule/Database/Migrations/`.
- FKs reales `BIGINT`: `assets` (cascade), `employees` / `organizational_units` (restrict, preservan historial), `asset_locations` (restrict), `users` (`assigned_by` restrict; `received_by`/`ended_by` set null).
- `CHECK` de custodia exclusiva (exactamente un custodio NOT NULL) + `CHECK` de fechas + índice único parcial `asset_assignments_one_active`.
- Sin columna `custodian_type`/`custodian_id` única: dividida en dos FKs (desviación del §7.5, coherente con `assets` del núcleo).

## **20.2. Actions**

- `AssignAssetAction`: bloquea el activo (`lockForUpdate`), exige estado `available`, rechaza doble asignación vigente, valida custodio/referencias vía query builder (sin nuevos modelos Eloquent cross-module), crea asignación + actualiza custodia/unidad/ubicación/estado + movimiento `assigned` con `reference_type=assignment`, emite `AssetAssigned`.
- `ReturnAssetAction`: bloquea activo, exige asignación vigente, `result_status` restringido a `available|in_maintenance|damaged` (decisión humana del responsable, no automatizada), limpia custodia, movimiento `returned`, emite `AssetReturned`.
- `GetCurrentAssetAssignmentAction` / `GetAssetAssignmentHistoryAction`: lectura con `LEFT JOIN`s (empleado, unidades, ubicación, asignador) en una sola consulta; sin N+1; sin dependencias Eloquent cross-module.

## **20.3. Eventos, autorización y presentación**

- Eventos: `AssetAssigned`, `AssetReturned` (readonly, mismo patrón del núcleo).
- `AssetPolicy`: nuevos abilities `assign` (`inventory.assign`) y `returnAsset` (`inventory.return`); autorización antes de Actions en los 4 componentes.
- Rutas: `inventory.assignments.index|create|show` + `inventory.assignments.return` (`assignments/return/{asset}`, definida antes de `show` para no colisionar).
- Vistas FluxUI: `list-assignments`, `create-assignment`, `show-assignment`, `return-asset`; historial de custodia integrado en `inventory.assets.show`.
- Borrado de historial bloqueado por `AssetAssignmentObserver` (excepción).

## **20.4. Tests**

- `tests/Feature/Modules/InventoryModule/AssetAssignmentTest.php`: 13 casos (asignación empleado/unidad, estados incompatibles, doble vigencia, custodio inválido, auth Livewire 403/200, devolución, devolución sin vigencia, condición/estado de retorno, historial, rollback, constraints DB, 1 consulta con joins).
- Resultado: 18 passed (60 assertions) en el módulo; 24 passed con regresión `DepartmentActionsTest`; 8 rutas registradas; migración OK en dev.

## **20.5. Desviaciones consolidadas vs diseño**

1. PKs `BIGINT` + FKs reales (no `ULID` sin FK): coherente con `organizational_units`, `employees`, `users`, `files`.
2. Custodia dividida en dos columnas FK + `CHECK` (no `custodian_type` + `custodian_id` polimórfico).
3. Nuevo código sin imports Eloquent cross-module (`DB::table` + joins); el acoplamiento Eloquent del núcleo se preserva intacto.
4. `result_status` de devolución lo define el humano (solo `available|in_maintenance|damaged`); sin transiciones automáticas por condición.
5. `asset_movements.metadata` disponible para contexto extra; `reference_type=assignment` enlaza el evento.

# **21. Notas de implementación — UC-INV-020 / UC-INV-021 (2026-12-02)**

## **21.1. Modelo de datos real**

- Tabla `asset_transfers` (`2026_12_02_000001`): snapshots de origen (unidad, ubicación, custodios, estado, condición) + destino explícito + actores/fechas por fase + `transfer_number` único (TRF-000001) + `document_file_ids` jsonb.
- Origen como snapshot (no solo referencia): permite validar que el activo no cambió entre solicitud y aprobación/ejecución (`staleTransferOrigin`).
- Destino con custodia obligatoria (empleado xor unidad): la ejecución siempre cierra la asignación vigente y abre la del destino, preservando el invariante de `asset_assignments`.

## **21.2. Matriz de estados y transiciones (validada en Actions)**

| Desde → hacia | Acción | Reglas |
| --- | --- | --- |
| — → `pending` | Crear | Origen compatible (no retired/lost/in_maintenance), sin transferencia abierta, motivo obligatorio |
| `pending` → `approved` | Aprobar | Requiere aprobación, sin autoaprobación, origen fresco |
| `pending` → `rejected` | Rechazar | Motivo obligatorio; no toca el activo |
| `pending` → `cancelled` | Cancelar | Motivo obligatorio |
| `approved` → `executed` | Ejecutar | Origen fresco, `lockForUpdate` activo+transferencia, sin doble ejecución |
| `approved` → `cancelled` | Cancelar | Motivo obligatorio |
| `executed/rejected/cancelled` → * | — | Terminales; sin transiciones |

Directas (solo ubicación o cambio de custodio dentro de la misma unidad): se crean y ejecutan en la misma transacción (`pending` → `executed`), emitiendo `Requested` + `Transferred` post-commit. El cambio de unidad requiere aprobación.

## **21.3. Reglas de aprobación y ejecución**

- `DetermineTransferApprovalRequirementAction`: cambio de unidad → `unit_change` + aprobación; cambio de custodio → `custodian_change` directo con confirmación (sin aprobación); solo ubicación → `location_change` directa. Sin cambios → error. Nunca se confía en un booleano de la UI.
- Ejecución: actualiza unidad/ubicación/custodia del activo (estado `assigned`), cierra/abre asignación, movimiento `transferred` con origen/destino y `metadata.documents`, `condition_at_transfer` = condición al ejecutar.

## **21.4. Actions, DTOs, eventos, policies**

- Actions: `Create/Approve/Reject/Execute/CancelAssetTransferAction`, `ExecuteAssetTransferAction::executeRow` (reutilizada por la vía directa), `DetermineTransferApprovalRequirementAction`, `SearchAssetTransfersAction` (joins, filtros, paginado), `GetAssetTransferDetailsAction`.
- DTOs: `Create/Approve/Reject/Execute/CancelAssetTransferDTO` (origen y decisión de aprobación fuera del DTO de creación).
- Eventos post-commit: `AssetTransferRequested/Approved/Rejected/Transferred/Cancelled`.
- Policies: `transfer`, `approveTransfer`→`inventory.transferApprove`, `rejectTransfer`, `executeTransfer`, `cancelTransfer` (autorización en Livewire contra `Asset::class`).
- Excepciones nuevas en `AssetDomainException` (transiciones, stale, autoaprobación, motivos, documentos). Sin jerarquías nuevas.
- Vistas: `transfers.index/create/show` (acciones contextuales en show), historial en `inventory.assets.show` vía `SearchAssetTransfersAction`.

## **21.5. Tests**

- `AssetTransferTest.php`: 19 casos (solicitud por tipo, determinación, origen/destino/documentos inválidos, doble apertura + constraint DB, auth Livewire, movimiento+metadata, rollback, aprobación/autoaprobación, rechazo + motivo, ejecución + custodia + movimiento, doble ejecución, stale en aprobar/ejecutar, cancelaciones, permisos contextuales, búsqueda eficiente ≤2 queries, anti-borrado).
- Resultado: 37 passed (154 assertions) en el módulo; 43 passed con regresión `DepartmentActionsTest`; 11 rutas; migración OK en dev y testing.

## **21.6. Desviaciones y pendientes**

1. Nombres reales `Create/…` en vez de `Request/…` del §11.3; sin `ExecuteDirectAssetTransferAction` separada (la vía directa es rama de `Create`).
2. Documentos como referencias en `metadata` del movimiento (decisión aprobada); sin tabla `asset_operation_documents`.
3. Sin alcance organizacional (OrganizationalScope) en transferencias: autorización solo por permisos; documentado como riesgo/pendiente.
4. `origin_status`/`origin_condition` como snapshots `VARCHAR` (no enums DB); validación en dominio.

# **22. Notas de implementación — UC-INV-030 (2026-12-03)**

## **22.1. Modelo de datos real**

- Tabla `asset_maintenances` (`2026_12_03_000001`): `maintenance_number` único, snapshots de origen capturados **al recibir** (unidad, ubicación, custodios, estado, condición), actores y fechas por fase, técnico (`technician_user_id`) o proveedor textual, diagnóstico y flags (`is_repairable`, `requires_parts`), trabajo y repuestos en texto, condiciones por fase, resultado técnico + estado operativo resultante, costos desglosados (`estimated/labor/materials/external`, `actual_cost` calculado como suma, `CHECK >= 0`), `document_file_ids` jsonb.
- Índice único parcial: 1 mantenimiento no-terminal por activo. `CHECK`s de estados/tipos/prioridad/resultado/fechas/custodia exclusiva. Observer anti-borrado.

## **22.2. Matriz de estados y transiciones (validada en Actions)**

| Desde | Acción | Hacia | Efecto en el activo |
| --- | --- | --- | --- |
| — | Crear | `requested` (o `scheduled` si trae fecha) | Ninguno |
| `requested` | Programar | `scheduled` | Ninguno |
| `requested`/`scheduled` | Recibir | `received` | Snapshot origen + estado `in_maintenance` + movimiento `maintenance_received` |
| `received` | Iniciar | `in_progress` | Ninguno (exige técnico o proveedor) |
| `received`/`in_progress` | Diagnosticar | (mismo) | Ninguno (re-diagnosticable) |
| `in_progress` | Completar | `completed` | Ninguno (exige diagnóstico + trabajo; costos) |
| `completed` | Cerrar | `closed` | Estado/condición explícitos + movimiento `maintenance_closed`; `retired` cierra asignación vigente y limpia custodia |
| `requested`/`scheduled` | Cancelar | `cancelled` | Ninguno (motivo obligatorio) |
| `received`/`in_progress`/`completed` | Cancelar | `cancelled` | Exige resolución de estado + condición; movimiento `maintenance_closed` si el activo estaba recibido |

Estados terminales: `closed`, `cancelled`. Diagnóstico no cambia estado (difiere del `diagnosed` del diseño original). Preventivo programado **no** inmoviliza hasta la recepción.

## **22.3. Reglas de cierre y retorno**

- `result_status` humano y explícito ∈ {available, assigned, damaged, retired}; compatible con custodia vigente (con vigencia: assigned/damaged/retired; sin vigencia: available/damaged/retired).
- `retired` directo admitido **por decisión aprobada** (cierra la asignación vigente); la baja formal sigue en UC-INV-050+.
- Cierre con `assigned` conserva la asignación vigente (no se reasigna); volver a `available` con custodia vigente se rechaza (usar UC-INV-011).

## **22.4. Integración con asignaciones y transferencias**

- Asignación vigente **conservada** durante toda la intervención (sin asignación artificial al técnico); movimientos registran entrega implícita vía snapshot de origen.
- Assign exige `available` → bloqueado en `in_maintenance`. Transfer create/execute rechazan `in_maintenance`; una transferencia aprobada falla en ejecución si el activo entró a mantenimiento (origen stale o estado incompatible).
- Movimientos: `maintenance_received` (previo → `in_maintenance`) y `maintenance_closed` (a resultado), con `reference_type=maintenance` y `metadata.documents`.

## **22.5. Actions, DTOs, eventos, policies**

- Actions: `Create/Schedule/Receive/Start/Diagnose/Complete/Close/Cancel` + `SearchAssetMaintenancesAction` (joins, filtros, paginado) + `GetAssetMaintenanceHistoryAction`; trait `Concerns/GuardsAssetMaintenance` (elegibilidad, transiciones, documentos, custodia).
- 8 DTOs; 7 eventos post-commit (`Requested/Scheduled/Received/Started/Completed/Closed/Cancelled`; diagnóstico sin evento).
- Policies: `maintenance`, `schedule/receive/start/diagnose/complete/close/cancelMaintenance` → permisos `inventory.maintenance*`; authorize en Livewire.
- Vistas: `maintenance.index/create/show` (paneles contextuales por estado, 8 Form Objects); historial en `inventory.assets.show` (paginado, 1 query).
- Enums nuevos: `AssetMaintenanceStatus/Type/Priority/Result` + 2 casos en `AssetMovementType` (aditivo, sin cambios a flujos previos).

## **22.6. Tests**

- `AssetMaintenanceTest.php`: 20 casos (tipos, elegibilidad/duplicados + constraint DB, documentos/auth, programación, recepción + snapshot + movimiento + rollback, inicio, diagnóstico, completado + costos, cierre integral + movimiento, incompatibilidades/duplicados, baja directa, cancelaciones + resolución, bloqueo de assign/transfer, transferencia aprobada vs mantenimiento, documentos en metadata, búsqueda ≤2 queries + ficha, auth de cierre, anti-borrado).
- Resultado: 57 passed (246 assertions) en el módulo; 63 passed con regresión `DepartmentActionsTest`; 14 rutas; migración OK en dev y testing.

## **22.7. Desviaciones y defectos corregidos**

1. Máquina de 7 estados vs `reported/diagnosed/...` del diseño; diagnóstico como dato, no estado.
2. Sin tablas de actividades/materiales/documentos (texto + jsonb + metadata, coherente con UC-INV-020).
3. `retired` directo en cierre (decisión aprobada arriba) en lugar de solo recomendar baja.
4. **Defecto detectado y corregido antes de testear:** `Receive` re-validaba elegibilidad y fallaba por su propio mantenimiento abierto → `assertEligibleForNewMaintenance($asset, $excludeMaintenanceId)`.
5. Alcance organizacional no aplicado (solo permisos); pendiente como en UC-INV-020/021.

# **23. Notas de implementación — UC-INV-040 (2026-12-04)**

## **23.1. Modelo de datos real**

- Tablas `asset_audits` (`2026_12_04_000001`) + `asset_audit_items` (`2026_12_04_000002`): BIGINT, FKs reales, `CHECK`s de estados/tipos/consistencia de alcance/fechas, índices únicos parciales (1 detalle por activo; 1 hallazgo por código/serie), observer anti-borrado.
- Snapshot congelado al iniciar (código, placa, serie, descripción, unidad, ubicación, custodios, estado, condición); nunca se actualiza silenciosamente (verificado por test).
- Hallazgos: `asset_id` null + `finding_type`; no crean activos.

## **23.2. Matriz de estados y transiciones (validada en Actions)**

| Desde | Acción | Hacia | Regla |
| --- | --- | --- | --- |
| — | Crear | `draft` | Alcance válido (unit/location/selection/all); responsable y creador existen |
| `draft` | Actualizar | `draft` | Solo borrador |
| `draft`/`planned` | Programar | `planned` | Fecha requerida |
| `draft`/`planned` | Iniciar | `in_progress` | Genera snapshot (0 activos → error); `lockForUpdate` anti-doble-inicio |
| `in_progress` | Completar | `under_review` | Cero ítems `pending`; evento SubmittedForReview |
| `under_review` | Aprobar | `approved` | Comentarios opcionales |
| `under_review` | Rechazar | `in_progress` | Motivo obligatorio |
| `approved` | Cerrar | `closed` | Cero pendientes + cero resoluciones abiertas en discrepancias |
| `draft/planned/in_progress/under_review` | Cancelar | `cancelled` | Motivo obligatorio; sin efectos patrimoniales |

Cerradas/canceladas son terminales e inmutables. Re-verificar permitido en `in_progress`/`under_review` con motivo de corrección (audita quién/cuándo/por qué).

## **23.3. Verificación y conciliación**

- Resultado auto-calculado por comparación (ubicación, custodio, condición, identificación); `multiple_mismatches` si >1; `not_found` explícito; `requires_review` como override; re-verificación resetea resolución.
- Verificar exige ubicación y condición observadas; custodio observado exclusivo; referencias validadas (`DB::table`, sin Eloquent cross-module).
- Conciliación en la fila: `open` → `resolved` (acción correctiva + referencia validada; `dismissed` exige notas). Cierre bloqueado con resoluciones abiertas. Referencias a `transfer/maintenance/assignment` validadas por existencia; `disposal/other` sin FK (bajas aún no implementadas).
- La auditoría NUNCA modifica activos: verificado por test (snapshot y activo intactos tras ciclo completo).

## **23.4. Actions, DTOs, eventos, policies**

- 16 Actions: `Create/Update/Schedule/Start/CancelAssetAuditAction`, `VerifyAssetAuditItemAction`, `RegisterAssetAuditFindingAction`, `ResolveAssetAuditItemAction`, `Complete/Approve/Reject/CloseAssetAuditAction`, `SearchAssetAuditsAction` (+find), `GetAssetAuditSummaryAction`, `GetAssetAuditItemsAction`, `GetAssetAuditDiscrepanciesAction`, `GetAssetAuditHistoryAction`.
- 11 DTOs; 11 eventos post-commit (`Created/Scheduled/Started/ItemVerified/FindingRegistered/SubmittedForReview/Approved/Rejected/Closed/Cancelled/FindingResolved`).
- `AssetAuditPolicy` (`inventory.audit.*`, 15 abilities); authorize en Livewire contra `AssetAudit::class`.
- Vistas: `audits.index/create/show/execute` (ejecución con búsqueda por código/serie, panel de verificación y formulario de hallazgos); historial por activo en `inventory.assets.show` (paginado, 1 query + count).

## **23.5. Tests**

- `AssetAuditTest.php`: 15 casos (creación + unicidad + alcance, auth, update/cancel, snapshot por unidad + exclusiones, snapshot congelado, verificación + clasificación múltiple, no localizados + revisión explícita, hallazgos + anti-duplicado (app + constraint), bloqueo fuera de campo, ciclo completo con conciliación, referencias inválidas, auth de ejecución + ficha, rendimiento ≤3 queries, anti-borrado, unique de hallazgo a nivel DB).
- Resultado: 78 passed (module + regresión Organization) con 330 assertions; 18 rutas; migraciones OK en dev y testing.

## **23.6. Desviaciones y pendientes**

1. Máquina de 7 estados vs `draft/in_progress/completed/cancelled` del diseño; `diagnosis`-style `reported` no existe: verificación genera resultado directo.
2. `audit_number` en lugar de `code` genérico; contadores calculados, no persistidos.
3. Custodia observada dividida en dos FKs (coherente con el módulo).
4. Alcance organizacional (OrganizationalScope) pendiente como en UC-INV-020/021: autorización solo por permisos; el alcance de auditoría filtra por unidad/ubicación pero no restringe por subordinación del usuario.
5. Sin integración con lectores QR/códigos (no existe infraestructura reutilizable).
6. Conciliación pendiente documentada como resolución abierta bloquea el cierre; no hay recordatorios ni SLA de conciliación (futuro).

# **24. Notas de implementación — UC-INV-050 (2026-12-05)**

## **24.1. Modelo de datos real**

- Tabla `asset_disposals` (`2026_12_05_000001`): `disposal_number` único (DSP-000001), snapshots de origen congelados al solicitar (código, placa, serie, descripción, categoría/marca FK, estado, condición, unidad, ubicación, custodios), actores y fechas por fase (`requested/submitted/review_started/assessment/approved/rejected/cancelled/executed` + `effective_at`), `assessment_notes` + `assessment_recommendation` (proceed/reject), motivos de rechazo/cancelación obligatorios, `source_maintenance_id` / `source_finding_id` (FKs restrict), `document_file_ids` jsonb.
- Motivos: irreparable/obsolete/surplus/lost/stolen/destroyed/damaged/other. Métodos: recycling/donation/sale/destruction/return_to_supplier/scrapping/not_applicable.
- CHECK de matriz motivo↔método (`lost|stolen` → solo `not_applicable`; `destroyed` → `not_applicable/destruction/scrapping/recycling`), CHECKs de estados/fechas/custodia, índice único parcial 1 disposición activa por activo, observer anti-borrado.

## **24.2. Matriz de estados y transiciones (validada en Actions)**

| Desde | Acción | Hacia | Regla |
| --- | --- | --- | --- |
| — | Crear | `draft` | Elegibilidad (no retirado, sin disposición/transferencia/mantenimiento abiertos), matriz válida, justificación mínima, refs válidas |
| `draft` | Actualizar | `draft` | Solo borrador |
| `draft` | Presentar | `pending_review` | Revalida motivo/justificación |
| `pending_review` | Iniciar evaluación | `under_review` | — |
| `under_review` | Registrar evaluación | `under_review` | Notas + recomendación obligatorias |
| `under_review` | Aprobar | `approved` | Evaluación existente + sin autoaprobación |
| `under_review` | Rechazar | `rejected` | Motivo obligatorio; terminal |
| `draft/pending_review/under_review/approved` | Cancelar | `cancelled` | Motivo obligatorio; terminal |
| `approved` | Ejecutar | `executed` | Revalida elegibilidad + evidencias + cierra asignación + `retired` + movimiento `disposed` + concilia hallazgo |

Doble ejecución, ejecución sin aprobación y transiciones arbitrarias bloqueadas por máquina + locks.

## **24.3. Ejecución atómica**

1. `lockForUpdate` disposición + activo. 2. Estado `approved`. 3. Activo no retirado, sin transferencia ni mantenimiento abiertos. 4. Evidencias obligatorias según matriz. 5. Cierre de asignación vigente (motivo con número). 6. Limpieza de custodia + `retired`. 7. Movimiento `disposed` (previo → `retired`, `reference_type=disposal`, metadata con motivo/método/documentos). 8. `effective_at` = ejecución. 9. Conciliación automática del hallazgo origen (resuelta con referencia disposal). 10. Evento post-commit.
- Decisión documentada: NO se exige igualdad con el snapshot en ejecución (a diferencia de transferencias); se revalida elegibilidad. El snapshot es trazabilidad, no bloqueo.

## **24.4. Integraciones**

- **Mantenimiento (cambio rupturista justificado):** eliminado `retired` de `Close/CancelAssetMaintenanceAction` (resultado válido: available/assigned/damaged; mensaje actualizado; opciones retiradas de Forms y Blade). Un activo irreparable se cierra como `damaged` y deriva a UC-INV-050 (con referencia `source_maintenance_id`). Tests UC-INV-030 actualizados.
- **Mantenimiento recíproco:** crear mantenimiento exige no tener disposición abierta (`openDisposalExists`).
- **Auditoría:** `ResolveAssetAuditItemAction` ahora valida referencias `disposal` contra `asset_disposals`; `ExecuteAssetDisposalAction` concilia automáticamente el hallazgo origen.
- **Asignaciones/transferencias:** sin cambios de código (ya bloqueaban `retired`); la ejecución cierra la vigencia. `UpdateAsset` ya bloqueaba `retired`.
- **Ficha:** banner "retirado", sección de disposiciones, historial intacto; edición descriptiva sigue bloqueada por servidor.

## **24.5. Actions, DTOs, eventos, policies**

- 13 Actions (incl. `GetAssetDisposalEligibilityAction` usada por la UI para explicar inelegibilidad + `Search/GetDetails/GetHistory` con joins y paginado). 9 DTOs. 8 eventos post-commit. `AssetDisposalPolicy` (`inventory.disposal.*`, 11 abilities).
- Vistas: `disposals.index/create/show` (evaluación y decisión contextuales en show); sin vistas separadas de revisión/ejecución/informe.

## **24.6. Tests**

- `AssetDisposalTest.php`: 16 casos (solicitud + snapshot + unicidad, validaciones, duplicado + constraint DB, elegibilidad incl. mantenimiento/transferencia/retirado, auth Livewire, borrador/cancelación, evaluación obligatoria, autoaprobación, rechazo, cancelación, ejecución integral con cierre de custodia + movimiento + evento, evidencias, mantenimiento→disposición sin bypass, hallazgo→disposición + conciliación auto, bloqueo post-retiro + ficha, auth de ejecución + eventos, búsqueda ≤3 queries, anti-borrado + unique DB).
- Resultado: 88 passed (módulo) / 94 passed con regresión Organization; 21 rutas; migración dev+testing.

## **24.7. Desviaciones y pendientes**

1. Sin capa contable/financiera (valor residual, asientos): fuera de alcance, documentado.
2. Sin `GetAssetDisposalSummaryAction` separada (el index cubre con filtros; se agregará si el volumen lo exige).
3. Alcance organizacional pendiente (igual que UCs previos): solo permisos.
4. Evaluación de una sola ronda (sin devolución a evaluación tras rechazo: el rechazo es terminal; nueva solicitud si procede).
5. Ejecutor puede coincidir con aprobador (solo se exige separación solicitante/aprobador).
