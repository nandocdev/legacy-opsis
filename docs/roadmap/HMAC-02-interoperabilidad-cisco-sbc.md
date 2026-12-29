# HMAC-02 — Interoperabilidad con Cisco SBC (evidencia)

**Fecha:** 2026-12-29  
**Base:** `develop` @ `4b64ea6`  
**Estado:** especificación, ejemplos, validación local y script de aceptación completados. **Aceptación con el SBC real (HMAC-02-09/10) pendiente y bloqueada por acceso al emisor externo.**

## Tareas

- [x] **HMAC-02-01 — Especificación técnica de integración para el equipo SBC.** Documento `docs/integrations/cisco-sbc/README.md`: endpoints, payloads, reglas, respuestas, bytes firmados, errores, reintentos, TLS/IP y responsabilidades.
- [x] **HMAC-02-02 — Generación, almacenamiento y distribución del secreto.** Política documentada (aleatorio ≥32 bytes, gestor de secretos, por entorno, canal seguro, responsables sin exponer valor). Soporte operativo de secreto actual + anterior.
- [x] **HMAC-02-03 — Formato exacto del header y codificación.** `X-Cisco-Signature` (configurable), HMAC-SHA256 hexadecimal minúsculas de 64 caracteres sobre bytes crudos; OPSIS acepta además mayúsculas/prefijo `sha256=`; regla de no reserializar JSON.
- [x] **HMAC-02-04 — Ejemplos independientes.** `docs/integrations/cisco-sbc/examples/sign_hmac.{php,py,js,sh}` + `vectors.json`; validados entre sí contra firmas fijas de `start` y `close`. Si el SBC usa otro runtime, debe implementar HMAC-SHA256 estándar y validar con `vectors.json`.
- [x] **HMAC-02-05 — Validar solicitudes reales de `calls/start`.** Validado con emisor independiente Python contra servidor HTTP real local (`php artisan serve`) y contra ruta Laravel: `201`, replay `200` idempotente, alterado `403`.
- [x] **HMAC-02-06 — Validar solicitudes reales de `calls/close`.** Validado con emisor independiente Python contra servidor HTTP real local: `200`, replay `200` idempotente, alterado `403`, registro cerrado sin cambios en replay.
- [x] **HMAC-02-07 — Probar reintentos, duplicados y alteraciones.** Cubierto en `CiscoWebhookInteroperabilityTest`: replay start/close, alteración de cuerpo, cambio de un carácter/salto de línea, firma inválida/malformada, rotación de secreto.
- [x] **HMAC-02-08 — Documentar rotación de secretos y procedimiento de incidentes.** Sección 6 del README; implementado soporte `CISCO_WEBHOOK_SECRET_PREVIOUS` para rotación sin corte y fail-closed si el secreto actual está vacío.
- [ ] **HMAC-02-09 — Ejecutar pruebas de aceptación con el emisor.** **Bloqueada:** no hay acceso al SBC real, IP autorizada ni secreto de staging/producción en este entorno. Entregable listo: `examples/acceptance.py` y procedimiento en README.
- [ ] **HMAC-02-10 — Registrar evidencia y aprobar el contrato operativo.** Evidencia local registrada; **aprobación formal pendiente** de OPSIS/Seguridad/equipo SBC tras ejecutar HMAC-02-09.

## Cambios de código

- `config/contact-center.php`: `cisco_webhook_secret_previous` (`CISCO_WEBHOOK_SECRET_PREVIOUS`).
- `app/Modules/ConnectModule/Services/CiscoWebhookVerifier.php`:
  - valida formato hexadecimal de 64 caracteres;
  - acepta secreto actual o anterior no vacío;
  - si el secreto actual está vacío rechaza todo aunque exista anterior.
- `.env.example`: nueva variable documentada.
- `docs/architecture/predeployment-hardening-checklist.md`: variable de rotación añadida.
- `tests/Feature/Security/CiscoWebhookInteroperabilityTest.php`: ejecuta scripts independientes (PHP/Python/Node/OpenSSL) y pruebas de interoperabilidad/rotación.

## Pruebas y validación

- `php -d memory_limit=-1 ./vendor/bin/pest tests/Feature/Security/CiscoWebhookInteroperabilityTest.php tests/Feature/Security/CiscoWebhookSecurityTest.php --compact` → **11 passed (58 assertions)**.
- Aceptación local con servidor HTTP real (`php artisan serve` contra DB de pruebas):
  - `start firmado` `201`, `start replay idempotente` `200`, `start alterado rechazado` `403`.
  - `close firmado` `200`, `close replay idempotente` `200`, `close alterado rechazado` `403`.
  - `RESULTADO: PASS`; registro de prueba eliminado de `opsis_legacy_testing`.
- Scripts de firma independientes PHP/Python/Node/OpenSSL coinciden con `vectors.json` para `start` y `close`.
- Regresión Security/Auth/Connect/ContactCenter/UsersCrud/Notification/Quality/Reporting/Operations: **177 passed, 2 skipped (700 assertions)**.
- `vendor/bin/pint --dirty --format agent` → OK.
- `git diff --check` → sin errores.
- Suite completa no re-ejecutada; se mantiene baseline F0-S02.

## Bloqueo y propuesta de cierre

Para cerrar HMAC-02-09/10 se requiere del equipo SBC/Operaciones:

1. Confirmar runtime/lenguaje del SBC y URL de OPSIS (staging/preproducción).
2. Configurar IP del emisor en `CISCO_WEBHOOK_IPS` (o proxy en `TRUSTED_PROXIES`) y secreto coordinado en gestor de secretos.
3. Ejecutar `examples/acceptance.py` desde el emisor o implementar la firma en el SBC usando `vectors.json` como validación previa.
4. Adjuntar salida, fecha, versión de configuración y firmar la tabla de responsables del README.

No declarar el contrato operativo aprobado hasta completar esos pasos.
