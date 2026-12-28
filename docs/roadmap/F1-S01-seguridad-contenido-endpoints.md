# F1-S01 — Seguridad de contenido y endpoints públicos (evidencia)

**Fecha:** 2026-12-28
**Fase:** 1 — Contención de seguridad
**Sprint:** 1.1 — Seguridad de contenido y endpoints públicos
**Base:** `develop` @ `b181ea5`
**Estado:** completado (cierre de S-01, S-02, S-03 y S-04; revisión de rutas públicas write documentada)

---

## 1. Cambios implementados

### 1.1 Sanitización HTML/Markdown centralizada (allowlist)
- `app/Shared/Support/HtmlSanitizer.php` reescrito de blacklist a **allowlist**:
  - Etiquetas permitidas explícitas (`p`, encabezados, listas, tablas, enlaces, imágenes, código, etc.).
  - Elimina por completo etiquetas peligrosas (`script`, `style`, `iframe`, `object`, `embed`, `form`, `input`, `svg`, `math`, `template`, etc.).
  - Desenvuelve etiquetas desconocidas conservando su texto.
  - Solo conserva atributos permitidos por etiqueta; elimina `style`, `class`, `on*`, `srcdoc`, etc.
  - Validación de URLs por esquema: enlaces solo `http`, `https`, `mailto`, `tel` o relativas; imágenes solo `http`, `https` o relativas; bloquea `javascript:`, `vbscript:`, `data:`, `//` y variantes ofuscadas con entidades/controles.
  - `target="_blank"` fuerza `rel="noopener noreferrer"`.
  - Nuevo `HtmlSanitizer::sanitizeMarkdown()` que convierte Markdown y aplica la misma allowlist.

### 1.2 XSS almacenado en noticias (S-02)
- `CommunicationsModule/Livewire/Home.php::safeMarkdown()` delega en `HtmlSanitizer::sanitizeMarkdown()`; se eliminó la sanitización ad hoc con regex + `strip_tags`.
- El contenido se sigue almacenando como Markdown editable y se sanitiza en el sink de render (`{!! $viewingNewsContent !!}`).

### 1.3 XSS almacenado en artículos de conocimiento (S-03)
- `CreateArticleAction` y `UpdateArticleAction` ya persistían usando `HtmlSanitizer`; ahora se benefician de la allowlist estricta.
- `UpsertKnowledgeArticle` pasa `previewContent` sanitizado a la vista de vista previa (antes `{!! $form->content !!}` crudo).
- `KnowledgeArticleDetail::render()` entrega `safeContent` sanitizado (defensa en profundidad para contenido legado almacenado antes del saneamiento).

### 1.4 Wiki pública (`DocumentationModule`, S-01)
- `ManageWikiArticles::save()` sanitiza `content` antes de persistir.
- `WikiArticleDetail::render()` entrega `safeContent` sanitizado para contenido legado.

### 1.5 Endpoint público de creación de registros de llamadas (S-04)
- `ConnectModule/Routes/web.php`: ruta pública con `throttle:10,1`.
- `CreateCallRecordPublic`:
  - Honeypot `website` oculto en el formulario; si viene informado se rechaza sin escribir.
  - Validación de teléfono (`6-20` caracteres válidos) y cola activa existente antes de crear.
  - Límite interno de escritura: `RateLimiter` por IP, **5 intentos/minuto** (cubre actualizaciones Livewire, que no pasan por el throttle de la ruta GET).
  - **Atribución:** solo se toma del usuario autenticado (`auth()->user()?->employee?->id`). Se eliminó el campo/propiedad `username` de la URL y del formulario para invitados; un invitado crea el registro sin `employee_id`, sin posibilidad de suplantar a otro empleado.
  - `ManualCallRecordDTO::$caseSubtypeId` ahora es nullable y `0` se normaliza a `null`, corrigiendo el error de FK en creaciones públicas (`case_subtype_id=0` no existe en `case_subtypes`).

## 2. Revisión de rutas públicas con operaciones de escritura

| Ruta | Método | Estado tras revisión | Acción |
|---|---|---|---|
| `/contact-center/calls/create/public` + Livewire `save` | GET (página) / POST Livewire | **Protegida en este sprint:** throttle `10,1` en ruta + rate limit `5/min` por IP en escritura + honeypot + validación + atribución solo autenticada. | Cerrada (S-04) |
| `/api/contact-center/calls/start` | POST | Pública, autorización por IP fail-open, sin firma HMAC ni throttle. | **Pendiente explícito de F1.3** (S-05) |
| `/api/contact-center/calls/{id}/close` | PUT | Pública, misma situación que `start`. | **Pendiente explícito de F1.3** (S-05) |
| `/webhooks/webex` | POST | Pública, fail-closed con secreto/HMAC, límite de payload y `throttle:60,1`. | Ya protegida; sin cambios |
| `/docs/{slug}` | GET | Pública; el componente incrementa `view_count` (escritura de bajo riesgo, no crítica). | Revisada sin cambios |
| `/livewire/update`, `storage/{path}`, `broadcasting/auth`, rutas framework | Framework | Sin cambios; el componente público mitiga escritura por rate limit interno. | Revisada sin cambios |

> Las rutas Cisco quedan registradas para Sprint 1.3 (firma, fail-closed, idempotencia). No se modificaron en este sprint para mantener el alcance cerrado.

## 3. Pruebas

Archivos nuevos:
- `tests/Unit/Shared/Support/HtmlSanitizerTest.php`
- `tests/Feature/Security/ContentSanitizationTest.php`
- `tests/Feature/Security/PublicCallRecordSecurityTest.php`

Cobertura:
- Eliminación de `<script>`, `onerror`, `onclick`, `iframe`, esquemas `javascript:`/`data:` (incluida ofuscación con entidades), preservación de enlaces/formatos seguros y Markdown, unwrap de etiquetas desconocidas.
- Noticias: render del modal sanitizado sin payload ejecutable.
- Conocimiento: vista previa sanitizada en Livewire y render de artículo legado sanitizado.
- Wiki: guardado sanitizado en admin y render público sanitizado de contenido legado.
- Endpoint público: middleware `throttle:10,1`; invitado no suplanta empleado; autenticado asigna su empleado; honeypot rechaza; teléfono/cola inválidos no crean; rate limit bloquea al 6.º intento.

Resultados:
- `git diff --check` sin errores.
- `vendor/bin/pint --dirty --format agent` → OK.
- `php -d memory_limit=-1 ./vendor/bin/pest tests/Unit/Shared/Support/HtmlSanitizerTest.php --compact` → **4 passed (19 assertions)**.
- `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security --compact` → **9 passed (43 assertions)**.
- Suite relacionada (Communications, Knowledge, Documentation, ContactCenter/CallRecordFlow, ConnectGaps): **97 passed (195 assertions)**.
- Suite completa no ejecutada en este sprint (baseline F0-S02 documentó 371 fallos preexistentes ajenos a este cambio).

## 4. Riesgos y pendientes

- **Pendiente F1.3:** autenticación/firma de webhooks Cisco, fail-open de IPs y `verify_ssl=false` por defecto (`S-05`).
- El contenido legado se protege en render; no se ejecutó migración de datos para reescribir contenido almacenado (no destructivo).
- Las etiquetas no incluidas en la allowlist (por ejemplo `<video>`, `<iframe>`, `<svg>`, `<form>`) se eliminan del contenido enriquecido; si un caso de uso requiere embeds se debe evaluar un mecanismo seguro en un ADR posterior.
- No se añadió CSP ni dependencias nuevas.
- `F1-S01` cubre S-01/S-02/S-03/S-04; los hallazgos S-06 a S-16 siguen abiertos para sprints 1.2/1.3.
