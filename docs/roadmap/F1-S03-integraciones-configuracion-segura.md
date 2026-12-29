# F1-S03 — Integraciones y configuración segura (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 1 — Contención de seguridad  
**Sprint:** 1.3 — Integraciones y configuración segura  
**Base:** `develop` @ `b34f29c`  
**Estado:** completado (cierre de S-05, S-13, S-14, S-15 y S-16; idempotencia de webhooks Cisco start/close)

---

## 1. Cambios implementados

### 1.1 Autenticación de webhooks Cisco (S-05)
- Nuevo `ConnectModule/Services/CiscoWebhookVerifier` con autorización **fail-closed**:
  - Lista de IPs `contact-center.cisco_webhook_ips` (`CISCO_WEBHOOK_IPS`, separada por comas). Lista vacía = se rechaza todo.
  - Firma HMAC SHA-256 del cuerpo crudo con `contact-center.cisco_webhook_secret` (`CISCO_WEBHOOK_SECRET`) en el header `X-Cisco-Signature` (configurable por `CISCO_WEBHOOK_SIGNATURE_HEADER`); acepta hexadecimal o prefijo `sha256=`. Secreto ausente o firma inválida = se rechaza.
- `CreateCallRequest` y `CloseCallRequest` delegan `authorize()` en el verificador (IP + firma).
- Rutas `contact-center.call-start` y `contact-center.call-close` incorporan `throttle:60,1`.
- Se eliminó el patrón anterior `empty($ciscoIps) || in_array(...)`.

### 1.2 Idempotencia de solicitudes externas
- `start`: se retiró la regla `unique` de validación que convertía un reintento en `422`; `CreateCallRecordAction` sigue usando `firstOrCreate` por `cisco_call_id` y el controlador responde `201` en creación nueva y `200` con el mismo registro en reintentos. Se carga la relación `queue` sin lazy loading.
- `close`: `CloseCallRecordAction` bloquea la fila con `lockForUpdate()` dentro de `DB::transaction`; si `closed_at` ya está informado devuelve el registro sin sobrescribir estado/timestamps. El controlador mantiene la verificación de `call_id` contra el registro.
- **Pendiente F2 (D-08/D-10):** añadir restricción `UNIQUE` en base de datos para `call_records.cisco_call_id`; actualmente la idempotencia de `start` es a nivel de aplicación.

### 1.3 Configuración de secretos y credenciales (S-15)
- `config/contact-center.php`:
  - IPs Cisco movidas a `CISCO_WEBHOOK_IPS` (sin IPs hardcodeadas).
  - `CISCO_WEBHOOK_SECRET` y `CISCO_WEBHOOK_SIGNATURE_HEADER` como configuración de entorno.
  - Eliminados el host CUIC por defecto y los IDs de reportes CUIC hardcodeados; todos los `CUIC_REPORT_*` se leen de entorno.
  - `verify_ssl` por defecto `true` en Cisco/Finesse/CUIC y nueva sección `citizen_validation` (`VALIDACION_DERECHO`, `VALIDACION_DERECHO_VERIFY_SSL=true`, timeout).
- `config/services.php`: `services.uccx.verify_ssl` por defecto `true`.
- `CitizenValidationService`: usa configuración (compatible con `config:cache`), respeta `verify_ssl` en lugar de desactivar SSL incondicionalmente y redacta el identificador en logs.
- `LoginTestCommand`: eliminado el correo nominal hardcodeado; exige `{email}` como argumento.
- `.env.example`: `APP_DEBUG=false` por defecto y documentadas las nuevas variables (`CISCO_WEBHOOK_*`, `CUIC_*`, `FINESSE_BASE_URL`, `VALIDACION_DERECHO*`).

### 1.4 `preventLazyLoading`, passwords y debug (S-13/S-14)
- `AppServiceProvider::configureDefaults()`:
  - `Model::preventLazyLoading(! app()->isProduction())` (activo en desarrollo/tests, inactivo en producción).
  - Guarda de seguridad: si el entorno es producción y `app.debug` está activo, se fuerza `false`.
  - `Password::defaults()` alineado a `Password::min(8)` (coherente con `PasswordValidationRules`).

### 1.5 Logs y excepciones (S-16)
- `WebexService`: no registra cuerpos de respuesta ni correos/destinos; las excepciones se registran solo por clase.
- `CitizenValidationService`: identificador enmascarado (`*****6789`) y sin mensaje crudo de excepción.
- `CuicReportService`: eliminados los cuerpos de respuesta de logs y mensajes de `RuntimeException`.
- `FetchCiscoFinesseResourceAction`: la excepción ya no incluye el cuerpo de respuesta de Finesse; `verify_ssl` con fallback `true`.
- `CiscoFinesseController`: la clave `error` solo se incluye en la respuesta cuando `app.debug` está activo.
- `WebexLinkWebhookService`: mensaje de error de respuesta saneado con `NotificationErrorSanitizer`.
- `SyncQueuesFromFinesseAction` y `CiscoFinesseClient`: fallbacks de `verify_ssl` a `true`.

## 2. Decisiones técnicas

- **Contrato de webhooks Cisco fail-closed:** el despliegue debe configurar `CISCO_WEBHOOK_IPS` y `CISCO_WEBHOOK_SECRET`; sin ambos valores los endpoints `start`/`close` rechazan solicitudes. Esto es intencional y sustituye la allowlist fail-open.
- **Firma:** HMAC SHA-256 sobre el cuerpo crudo en `X-Cisco-Signature`; no se confía en IP como único factor.
- **TLS:** la verificación SSL se activa por defecto; entornos con certificados internos auto-firmados deben declarar explícitamente `UCCX_VERIFY_SSL=false`/`CUIC_VERIFY_SSL=false`/`VALIDACION_DERECHO_VERIFY_SSL=false`.
- **CUIC:** los IDs de reportes son configuración obligatoria de entorno; sin ellos el reporte correspondiente falla con mensaje explícito (no se usa fallback hardcodeado).
- **Idempotencia:** solución de aplicación en este sprint; la garantía concurrente definitiva se respalda con constraint único en Fase 2 (D-08/D-10).

## 3. Pruebas

Archivos nuevos:
- `tests/Feature/Security/CiscoWebhookSecurityTest.php`
- `tests/Feature/Security/ConfigurationHardeningTest.php`

Cobertura:
- Webhooks Cisco: fail-closed con lista de IPs vacía, rechazo de IP no autorizada, rechazo de firma inválida o secreto ausente, aceptación con IP autorizada + HMAC válido, idempotencia de `start` (201/200 y un solo registro), cierre protegido e idempotente, throttle en ambas rutas.
- Entorno: `preventLazyLoading` activo en testing y desactivado en producción; `app.debug` forzado a `false` en producción; password mínimo 8; total de pruebas de configuración.
- Observabilidad: identificador enmascarado en `CitizenValidationService`; sin cuerpos de respuesta en logs de Webex ni en excepciones de Cisco Finesse/CUIC.

Resultados (ejecución secuencial contra PostgreSQL de pruebas):
- `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security/CiscoWebhookSecurityTest.php tests/Feature/Security/ConfigurationHardeningTest.php --compact` → **12 passed (36 assertions)**.
- Regresión Security + Auth + ConnectModule + ContactCenter + UsersCrud + `NotificationModuleSecurityTest` + `ManageWebexLinkTest` → **116 passed, 2 skipped (314 assertions)**.
- Nota: `WebexLinkingTest` ejecutado aislado falla de forma preexistente por helper `pendingJobDelivery()` no cargado fuera de la suite Notification; no está relacionado con este sprint.
- `vendor/bin/pint --dirty --format agent` → OK.
- `git diff --check` → sin errores.

## 4. Riesgos y pendientes (deuda explícita — bloque F1-H)

- **R1 — Idempotencia concurrente (alta, D-08/D-10):** `lockForUpdate()` no sustituye un constraint único. Sin `UNIQUE(call_records.cisco_call_id)`, dos solicitudes concurrentes pueden intentar crear el mismo registro. La siguiente intervención debe incluir: migración con constraint único, identificación y resolución de duplicados históricos, manejo de violaciones de unicidad y prueba concurrente con dos solicitudes simultáneas. **No declarar idempotencia concurrente garantizada hasta cerrar esto.**
- **R2 — Contrato criptográfico Cisco (ADR-F0-07):** HMAC-SHA256 sobre cuerpo crudo es técnicamente razonable, pero falta ratificar que corresponde al protocolo real del producto Cisco integrado. Los tests propios no demuestran interoperabilidad con Cisco; ajustar si el protocolo oficial difiere.
- **R3 — Configuración operativa / pre-despliegue:** verificar `CISCO_WEBHOOK_IPS`, `CISCO_WEBHOOK_SECRET`, `CUIC_REPORT_*`, banderas `*_VERIFY_SSL` y certificados TLS. Una configuración incompleta no debe convertir la integración en permisiva (el código mantiene fail-closed; validar en despliegue).
- **ADR-F0-05:** 2FA obligatorio sigue como decisión operativa pendiente (fuera de este sprint).
- Varios componentes Livewire muestran `getMessage()` al usuario; no se tocaron por alcance. Los riesgos de logs/excepciones de integraciones críticas sí quedaron contenidos.
- El contenido de `storage/logs` y trazas de excepciones del framework no se exponen al cliente cuando `APP_DEBUG=false` (guardia añadida en producción).
