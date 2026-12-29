# F1-H — Bloque de hardening posterior al Sprint 1.3 (evidencia)

**Fecha:** 2026-12-29  
**Fase:** 1 — Contención de seguridad  
**Bloque:** F1-H — Cierre de R1/R2/R3 y ADR-F0-05  
**Base:** `develop` @ `8ad04bf`  
**Estado:** completado (deuda documentada de Sprint 1.3 cerrada; checklist pre-despliegue queda como gate operativo)

---

## 1. Cambios implementados

### 1.1 H-F1S03-01 / R1 — Idempotencia concurrente y unicidad

- Nueva migración `app/Modules/ConnectModule/Database/Migrations/2026_12_29_085551_add_unique_cisco_call_id_to_call_records_table.php`:
  - Detecta duplicados históricos por `cisco_call_id` antes de crear la restricción.
  - Conserva un registro canónico por llamada (prioriza `sequence_number = 0` y menor `id`).
  - Aísla las filas duplicadas restantes con sufijo determinista `#dup-{id}` (truncado a 255 caracteres con control de colisión) en lugar de eliminarlas, preservando trazabilidad y referencias de `quality_evaluations`, `quality_interactions` y `quality_calibration_sessions`.
  - Crea el constraint `UNIQUE (cisco_call_id)` con nombre `call_records_cisco_call_id_unique`.
  - `down()` elimina únicamente el constraint.
- `CreateCallRecordAction`:
  - Mantiene `firstOrCreate` (race-safe en Laravel mediante savepoint) y captura explícitamente `UniqueConstraintViolationException`, releyendo el registro existente; si no existe, relanza la excepción.
- `ImportUccxInboundAction`:
  - Ajustado a la nueva invariante: busca por `cisco_call_id` (ya no por `cisco_call_id + sequence_number`) y conserva el mayor `sequence_number` al actualizar, evitando violaciones del nuevo constraint en reimportaciones multi-secuencia.
- Diagnóstico local (`opsis_legacy`): `call_records` tenía 0 filas y 0 duplicados al ejecutar el sprint. La migración mantiene su lógica de resolución para entornos con datos históricos.
- Prueba de concurrencia real:
  - `tests/Support/concurrent_call_record_worker.php` (proceso aislado que arranca Laravel y ejecuta `CreateCallRecordAction` tras una barrera).
  - `tests/Feature/Security/CallRecordIdempotencyTest.php` lanza dos procesos simultáneos con el mismo `call_id`; ambos deben terminar correctamente, devolver el mismo `id` y dejar exactamente 1 fila (`created` suma 1).

### 1.2 H-F1S03-02 / R2 — Contrato criptográfico Cisco

- ADR aceptado: `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`.
- Decisión ratificada: el emisor de `/calls/start` y `/calls/{id}/close` es un SBC/middleware con payload propio, no un webhook nativo firmado de Finesse/UCCX ni una suscripción de Webex Contact Center.
  - Contrato OPSIS-SBC: IP allowlist fail-closed + `HMAC-SHA256(cuerpo_crudo, CISCO_WEBHOOK_SECRET)` hexadecimal en header configurable (`X-Cisco-Signature` por defecto) + `throttle:60,1` + idempotencia.
  - Documentado que Webex Contact Center oficial usa `X-WebexCC-Signature` (HMAC-SHA256 hex sobre bytes exactos) y V2 timestamps; si el producto cambia, requiere adaptador/endpoint separado.
  - Prohibido fallback permisivo si el SBC no puede firmar.
- `CiscoWebhookVerifier`: secreto con espacios se considera vacío (fail-closed); firma hexadecimal comparada sin distinguir mayúsculas/minúsculas; sigue aceptando prefijo `sha256=`.
- Prueba con vector fijo independiente del helper: `CiscoWebhookSecurityTest` valida una firma HMAC-SHA256 hexadecimal calculada externamente (`0481abf9...f974c3`) sobre un cuerpo exacto.

### 1.3 H-F1S03-03 — ADR-F0-05 Política de 2FA

- ADR aceptado: `docs/adr/ADR-F0-05-politica-2fa.md`.
- Decisión: 2FA obligatorio en producción para todo usuario autenticado; `FORCE_TWO_FACTOR=false` permanece por defecto en código/desarrollo; producción debe activar `FORCE_TWO_FACTOR=true` tras el plan de enrolamiento por fases (inventario → privilegiados → población general → activación → verificación).
- `.env.example` documenta `FORCE_TWO_FACTOR=false` y referencia el ADR; `config/fortify.php` enlaza la decisión.

### 1.4 H-F1S03-04 / R3 — Checklist pre-despliegue y fail-closed

- Nuevo checklist operativo: `docs/architecture/predeployment-hardening-checklist.md`:
  - Secretos/credenciales, variables críticas y efectos de configuración incompleta.
  - TLS/certificados (incluye CA interna, `*_VERIFY_SSL=true`, prohibición de defaults permisivos).
  - Diagnóstico y migración de duplicados, verificación de índice único.
  - Enrolamiento 2FA y verificación funcional de fail-closed.
- Pruebas adicionales:
  - Secreto con solo espacios ⇒ rechazo (`CiscoWebhookSecurityTest`).
  - Reporte CUIC sin ID ⇒ `RuntimeException` explícita y sin llamada HTTP (`ConfigurationHardeningTest`).
  - Validación ciudadana sin URL base ⇒ retorna `null` sin llamada HTTP (`ConfigurationHardeningTest`).
  - Ya existentes: IP allowlist vacía, IP no autorizada, firma inválida/ausente, secreto vacío.

## 2. Pruebas y validación

- Nuevas/actualizadas:
  - `tests/Feature/Security/CallRecordIdempotencyTest.php` (unicidad DB, resolución de duplicados históricos, compatibilidad import UCCX, concurrencia real).
  - `tests/Feature/Security/CiscoWebhookSecurityTest.php` (vector fijo HMAC, fail-closed ampliado).
  - `tests/Feature/Security/ConfigurationHardeningTest.php` (fallos explícitos de configuración incompleta).
- Resultados:
  - `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security/CallRecordIdempotencyTest.php tests/Feature/Security/CiscoWebhookSecurityTest.php tests/Feature/Security/ConfigurationHardeningTest.php --compact` → **19 passed (62 assertions)**.
  - Regresión Security + Auth + ConnectModule + ContactCenter + UsersCrud + Notification (`NotificationModuleSecurityTest`, `ManageWebexLinkTest`) + Quality/Reporting/Operations con `call_records` → **163 passed, 2 skipped (494 assertions)**.
  - `vendor/bin/pint --dirty --format agent` → OK.
  - `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02 de fallos preexistentes fuera del alcance.

## 3. Decisiones y riesgos residuales

- **Producción:** la migración resuelve duplicados de forma no destructiva, pero antes de aplicarla debe ejecutarse el diagnóstico del checklist y revisarse el resultado con negocio (posibles `#dup-{id}`).
- **Multi-secuencia UCCX:** con `UNIQUE(cisco_call_id)`, las secuencias de una misma llamada se consolidan en una sola fila (se conserva el mayor `sequence_number` y se hace merge de tiempos/estado en importación). Si negocio requiere filas separadas por secuencia, será necesario revisar la invariante en un ADR posterior.
- **Firma Cisco:** el contrato ratificado es OPSIS-SBC; el emisor real debe configurarse para firmar. Si se confirma que el producto es Webex Contact Center, se requiere adaptador específico con `X-WebexCC-Signature` y validación de timestamps V2.
- **2FA:** la decisión operativa queda tomada, pero la activación efectiva en producción depende de ejecutar el plan de enrolamiento y definir `FORCE_TWO_FACTOR=true`.
- **Checklist pre-despliegue:** pendiente de firma operativa antes de publicar a producción (no bloquea integración a `develop`).
