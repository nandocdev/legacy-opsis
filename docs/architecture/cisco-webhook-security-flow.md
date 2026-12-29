# Flujo de seguridad de webhooks Cisco (HMAC-01)

**Fecha:** 2026-12-29  
**Rutas:** `POST /api/contact-center/calls/start`, `PUT /api/contact-center/calls/{id}/close`  
**Referencias:** `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`, `docs/roadmap/HMAC-01-auditoria-integracion-segura.md`

## 1. Flujo HTTP definitivo

```text
Request externo (SBC/middleware Cisco)
  │
  ▼
Middleware global Laravel
  ├─ TrustProxies (config/trustedproxy.php ← TRUSTED_PROXIES; default: ningún proxy)
  ├─ HandleCors / PreventRequestsDuringMaintenance / ValidatePostSize
  └─ TrimStrings / ConvertEmptyStringsToNull
  │
  ▼
Middleware de ruta (fuera del grupo web: sin sesión, cookies ni CSRF)
  ├─ 1) cisco.webhook → VerifyCiscoWebhook → CiscoWebhookVerifier
  │       ├─ IP de origen en CISCO_WEBHOOK_IPS (vacío ⇒ rechazo)
  │       └─ HMAC-SHA256(cuerpo crudo, CISCO_WEBHOOK_SECRET) en header configurable
  │       └─ Falla ⇒ 403 JSON «No autorizado.» (sin Request/Controller/Action)
  ├─ 2) throttle:60,1 (solo tras superar HMAC)
  └─ 3) SubstituteBindings
  │
  ▼
FormRequest (autorización defensiva con el mismo verificador + reglas de validación)
  ├─ Falla autorización ⇒ 403
  └─ Falla validación ⇒ 422
  │
  ▼
CallRecordController → Action de dominio
  ├─ start: CreateCallRecordAction (transacción + firstOrCreate + captura de unicidad)
  ├─ close: CloseCallRecordAction (transacción + lockForUpdate + no-op si ya cerrado)
  └─ PostgreSQL: UNIQUE(call_records.cisco_call_id) como última defensa
```

## 2. Por qué fuera del grupo `web`

- El grupo `web` incluye `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession` y `PreventRequestForgery` (CSRF).
- Un webhook máquina-a-máquina no dispone de token CSRF ni sesión; dejarlo en `web` provocaba que `PreventRequestForgery` pudiera responder `419` antes de verificar la firma.
- Los endpoints Cisco ahora se registran en un grupo propio con `['cisco.webhook', 'throttle:60,1']`; no requieren sesión ni CSRF y no ejecutan middleware de menú/mantenimiento de UI.
- El resto de rutas de ConnectModule (Livewire, `complete`, `subtypes`, etc.) permanecen en `web` con `auth`.

## 3. Orden de middleware y garantías

| Orden | Middleware | Función | Respuesta en fallo |
|---|---|---|---|
| 1 | `cisco.webhook` | Validación IP + firma HMAC | `403` JSON genérico |
| 2 | `throttle:60,1` | Límite por IP | `429` |
| 3 | `SubstituteBindings` | Resolución de parámetros | — |
| 4 | FormRequest authorize/rules | Defensa en profundidad + validación | `403` / `422` |

- Las peticiones rechazadas por HMAC **no** alcanzan `throttle`, validación, controller ni Action; no consumen cuota ni escriben en base de datos.
- Las peticiones autenticadas mantienen `throttle:60,1` y la idempotencia de `start` (`201`/`200` mismo registro) y `close` (sin sobrescribir si ya cerrado).
- Registrar y ejecutar `CiscoWebhookVerifier` está garantizado por: binding singleton en `ConnectModule/Providers/ModuleServiceProvider`, alias `cisco.webhook` en `bootstrap/app.php`, middleware de ruta y autorización defensiva en ambos FormRequests.

## 4. TrustProxies e IP de origen

- `config/trustedproxy.php` lee `TRUSTED_PROXIES` (IPs/CIDR separados por coma). Default vacío/null: **no se confía en ningún proxy** y se ignora `X-Forwarded-For`.
- Si OPSIS está detrás de un reverse proxy/balanceador, configurar únicamente sus IPs/CIDR en `TRUSTED_PROXIES`; el proxy debe sobrescribir `X-Forwarded-For`.
- No usar `TRUSTED_PROXIES=*` en internet: permitiría suplantar la IP de origen.
- Pruebas cubren: spoof de `X-Forwarded-For` sin proxy confiable (rechazado) y resolución de IP real a través de proxy confiable configurado (aceptado).

## 5. Configuración fail-closed y caché

| Situación | Comportamiento |
|---|---|
| `CISCO_WEBHOOK_IPS` vacío o sin coincidencia | `403`, sin escrituras |
| `CISCO_WEBHOOK_SECRET` vacío o solo espacios | `403`, sin escrituras |
| Header de firma ausente/vacío | `403` |
| Firma no hexadecimal/longitud incorrecta/prefijo inválido | `403` |
| Cuerpo alterado tras firmar | `403` |
| Secreto correcto pero payload inválido | `422`, sin escrituras |
| `CUIC_REPORT_*` sin ID | `RuntimeException` explícita, sin llamada HTTP |
| `VALIDACION_DERECHO` vacío | `null`, sin llamada HTTP |
| `verify_ssl` no definido | `true` en config/fallbacks |

- `CiscoWebhookVerifier` lee exclusivamente `config('contact-center.*')`; no usa `env()` en runtime, por lo que es compatible con `php artisan config:cache`.
- `config/contact-center.php` y `config/trustedproxy.php` resuelven `env()` en tiempo de carga de configuración.
- Verificado con `php artisan config:cache` y `php artisan config:clear` durante la validación.

## 6. Secretos y observabilidad

- El secreto y la firma nunca se registran en logs ni se devuelven en la respuesta `403`.
- La respuesta de rechazo es genérica (`{"message":"No autorizado."}`), sin distinguir IP vs firma.
- No se registra el cuerpo del webhook en logs de aplicación.
- `start`/`close` conservan errores de validación estándar (`422`) y conflicto de `call_id` (`422`) sin exponer datos sensibles.

## 7. Cobertura de pruebas

- `tests/Feature/Security/CiscoWebhookFlowTest.php`:
  - rutas fuera de `web`/CSRF/sesión y orden HMAC → throttle;
  - firmas ausentes, incorrectas, malformadas y cuerpo alterado;
  - payload firmado inválido sin escrituras;
  - cierre con firma inválida sin modificar registro;
  - no exposición de secreto/firma en respuesta ni logs de error;
  - `X-Forwarded-For` no confiable vs proxy confiable configurado;
  - peticiones no autenticadas no consumen cuota; throttle sigue activo tras HMAC.
- `tests/Feature/Security/CiscoWebhookSecurityTest.php`: vector fijo HMAC-SHA256, fail-closed de IP/secreto/header, idempotencia y cierre.
- `tests/Feature/Security/CallRecordIdempotencyTest.php`: unicidad DB, resolución de duplicados, importación UCCX y concurrencia real.
