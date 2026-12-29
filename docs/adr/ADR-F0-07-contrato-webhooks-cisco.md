# ADR-F0-07: Autenticación y contrato de webhooks Cisco / endpoints públicos

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Seguridad / Integraciones
- **Relacionado con:** `docs/roadmap/F0-S03-decisiones-pendientes.md`, `docs/roadmap/F1-S03-integraciones-configuracion-segura.md`
- **Tarea:** H-F1S03-02

## Contexto

- OPSIS expone `/api/contact-center/calls/start` y `/api/contact-center/calls/{id}/close` para ingesta del ciclo de vida de llamadas.
- El payload es propio (`call_id`, `queue_name`, `ani`, `timestamp`, `end_timestamp`, `call_status`). No corresponde al envelope CloudEvents ni al esquema de eventos de Webex Contact Center Subscriptions.
- La revisión del repositorio y de la documentación de ConnectModule identifica como emisor un **SBC/middleware Cisco** que invoca URLs de OPSIS; no es una suscripción webhook nativa de Cisco Finesse/UCCX.
- Contraste con productos Cisco:
  - **Cisco Finesse:** las notificaciones son XMPP PubSub sobre BOSH/WebSocket (`https://...:7443/http-bind`), no webhooks HTTP firmados hacia OPSIS.
  - **Cisco UCCX:** el subsistema HTTP expone triggers entrantes hacia aplicaciones UCCX; no define un webhook saliente firmado para `calls/start`/`calls/close`.
  - **Cisco Webex Contact Center:** contrato oficial de Subscriptions con `X-WebexCC-Signature` = HMAC-SHA256 hexadecimal sobre los bytes exactos del cuerpo; V2 añade `X-WebexCC-Timestamp` y `X-WebexCC-Webhook-Version`. Es otro producto, otro esquema de payload y otra cabecera.
- El Sprint 1.3 implementó IP allowlist fail-closed + HMAC-SHA256 sobre cuerpo crudo en `X-Cisco-Signature`; faltaba ratificar que el contrato corresponde al emisor real y no depender sólo de tests propios.

## Decisión

1. **Contrato OPSIS-SBC ratificado:** para estos endpoints se adopta un contrato bilateral explícito con el emisor SBC/middleware:
   - IP de origen en `CISCO_WEBHOOK_IPS` (vacío = rechazo total).
   - Firma `HMAC-SHA256(cuerpo_crudo, CISCO_WEBHOOK_SECRET)` en hexadecimal, header configurable con default `X-Cisco-Signature`; se acepta prefijo opcional `sha256=` y hexadecimal en mayúsculas/minúsculas, comparación en tiempo constante.
   - Secreto vacío/espacios = rechazo total.
   - `throttle:60,1` en ambas rutas.
   - Reintentos idempotentes: `start` devuelve el registro existente; `close` aplica una sola vez y no sobrescribe si ya está cerrado. Un replay del mismo cuerpo no duplica ni altera datos.
2. **No se declara compatibilidad con Webex Contact Center:** si el producto integrado cambia a Webex Contact Center Subscriptions, se requiere un adaptador/endpoint separado que valide `X-WebexCC-Signature`, timestamps V2 y mapee el envelope oficial; no se reutiliza este contrato como si fuera la firma oficial de WebexCC.
3. **Interoperabilidad verificable:** el emisor SBC debe implementar exactamente el mismo cálculo sobre los bytes transmitidos (sin reserializar JSON). Se añade un vector de firma fijo en pruebas para demostrar que el algoritmo es HMAC-SHA256 estándar, no un acuerdo simétrico accidental entre helper y verificador.
4. **Fallback prohibido:** si el SBC no puede firmar o la configuración está incompleta, no se habilita un modo permisivo; la integración se rechaza y se resuelve con reverse proxy/mTLS, actualización del emisor o nuevo ADR.

## Alternativas consideradas

- **Solo allowlist IP:** insuficiente ante proxies compartidos, errores de red o movimiento de origen; se mantiene como defensa adicional.
- **Bearer token:** viable pero con rotación y almacenamiento equivalentes; HMAC-SHA256 sobre cuerpo aporta integridad y ya está implementado.
- **Usar `X-WebexCC-Signature` por defecto:** induciría a error porque el producto/payload real no es WebexCC y rompería el contrato con el SBC actual.
- **Validar timestamp/replay obligatorio ahora:** el payload trae `timestamp`/`end_timestamp` del flujo de llamada, no un timestamp de entrega del emisor; la idempotencia cubre el replay. Si el emisor incorpora un timestamp de entrega firmado, se evaluará añadir ventana de tolerancia en otro ADR.

## Consecuencias

- El contrato queda documentado y verificable con IP + HMAC + idempotencia; la configuración de despliegue debe coordinar `CISCO_WEBHOOK_IPS` y `CISCO_WEBHOOK_SECRET` con el emisor SBC.
- Cualquier cambio de producto Cisco o de cabecera/ algoritmo requiere actualizar este ADR y el verificador.
- Pruebas: `tests/Feature/Security/CiscoWebhookSecurityTest.php` (incluye vector fijo HMAC-SHA256 y fail-closed) y `tests/Feature/Security/CallRecordIdempotencyTest.php` (unicidad y concurrencia).

## Nota de implementación (HMAC-01, 2026-12-29)

- La validación se ejecuta en middleware dedicado `cisco.webhook` (`VerifyCiscoWebhook`) antes de `throttle:60,1`, FormRequest, controller y Action.
- Las rutas Cisco están fuera del grupo `web` para evitar CSRF/sesión en tráfico máquina-a-máquina.
- La IP de origen se resuelve con `config/trustedproxy.php` (`TRUSTED_PROXIES`); por defecto no se confía en proxies y se ignora `X-Forwarded-For`.
- Flujo definitivo documentado en `docs/architecture/cisco-webhook-security-flow.md`.
