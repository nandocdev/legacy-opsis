# HMAC-01 — Auditoría e integración segura (evidencia)

**Fecha:** 2026-12-29  
**Base:** `develop` @ `ede9b09`  
**Estado:** completado

## Tareas

- [x] **HMAC-01-01 — Trazar flujo completo de rutas Cisco.** Rutas `contact-center.call-start` y `contact-center.call-close` movidas fuera del grupo `web` a un grupo propio `['cisco.webhook', 'throttle:60,1']`; se documenta el flujo en `docs/architecture/cisco-webhook-security-flow.md`.
- [x] **HMAC-01-02 — Confirmar registro y ejecución de `CiscoWebhookVerifier`.** Singleton registrado en `ConnectModule/Providers/ModuleServiceProvider`; alias `cisco.webhook` → `VerifyCiscoWebhook` en `bootstrap/app.php`; middleware inyecta y ejecuta `CiscoWebhookVerifier`; FormRequests mantienen verificación defensiva.
- [x] **HMAC-01-03 — Validación antes de Requests, Controllers y Actions.** `VerifyCiscoWebhook` se ejecuta como primer middleware de ruta antes de throttle, FormRequest, controller y Action. Rechazo devuelve `403` JSON sin avanzar.
- [x] **HMAC-01-04 — TrustProxies e IP de origen.** Nuevo `config/trustedproxy.php` con `TRUSTED_PROXIES` (default: ningún proxy confiable). Documentado en `.env.example` y arquitectura; pruebas de spoof y proxy confiable.
- [x] **HMAC-01-05 — Configuración fail-closed y caché.** Verificador lee solo `config()`; sin `env()` en runtime. `php artisan config:cache` y `config:clear` ejecutados correctamente. Pruebas adicionales de CUIC sin ID y validación sin URL.
- [x] **HMAC-01-06 — Secretos y exposición en logs.** Respuesta de rechazo genérica; sin registro de secreto/firma/cuerpo; prueba de no exposición en respuesta y ausencia de `Log::error`.
- [x] **HMAC-01-07 — Pruebas de firmas.** Añadidas firmas ausentes, incorrectas, alteradas, largos inválidos, prefijos inválidos y no hexadecimales en `CiscoWebhookFlowTest`.
- [x] **HMAC-01-08 — Rechazos sin escrituras.** Verificado para start/close inválidos y payload firmado inválido: sin altas ni cambios de estado/`closed_at`/`ivr_ended_at`.
- [x] **HMAC-01-09 — Idempotencia y throttle tras autenticación.** Orden `VerifyCiscoWebhook` → `ThrottleRequests`; peticiones no autenticadas no consumen cuota; peticiones autenticadas mantienen throttle 60/min e idempotencia existente.
- [x] **HMAC-01-10 — Documentación definitiva.** `docs/architecture/cisco-webhook-security-flow.md` + nota de implementación en `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`.

## Archivos modificados / creados

- `app/Modules/ConnectModule/Http/Middleware/VerifyCiscoWebhook.php` (nuevo)
- `app/Modules/ConnectModule/Routes/web.php`
- `app/Modules/ConnectModule/Providers/ModuleServiceProvider.php`
- `bootstrap/app.php`
- `config/trustedproxy.php` (nuevo)
- `.env.example`
- `tests/Feature/Security/CiscoWebhookFlowTest.php` (nuevo)
- `docs/architecture/cisco-webhook-security-flow.md` (nuevo)
- `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md` (nota HMAC-01)
- `docs/RoadmapEstabilizaciónAuditoría.md` (nota de seguimiento)

## Pruebas y validación

- `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security/CiscoWebhookFlowTest.php tests/Feature/Security/CiscoWebhookSecurityTest.php --compact` → **17 passed (204 assertions)**.
- Regresión Security + Auth + ConnectModule + ContactCenter + UsersCrud + Notification + Quality/Reporting/Operations con `call_records` → **173 passed, 2 skipped (670 assertions)**.
- `php artisan config:cache && php artisan config:clear` → OK.
- `php artisan route:list --path=api/contact-center/calls/start -vv` → `VerifyCiscoWebhook` antes de `ThrottleRequests:60,1`; sin `web`/CSRF/sesión.
- `vendor/bin/pint --dirty --format agent` → OK.
- `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02.

## Riesgos / pendientes operativos

- En despliegue real detrás de reverse proxy configurar `TRUSTED_PROXIES` con las IPs/CIDR del proxy; sin ello, las IPs de `CISCO_WEBHOOK_IPS` deben ser las del proxy o se rechazará el tráfico (fail-closed).
- Verificar en producción que el emisor SBC firma exactamente los bytes transmitidos; coordinar con `CISCO_WEBHOOK_SECRET` y `CISCO_WEBHOOK_SIGNATURE_HEADER`.
- Mantener el checklist pre-despliegue (`docs/architecture/predeployment-hardening-checklist.md`) como gate operativo.
