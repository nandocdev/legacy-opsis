# Checklist pre-despliegue — Hardening F1-H (OPSIS)

**Uso:** verificación obligatoria antes de desplegar cambios de integración/seguridad a producción.  
**Referencias:** `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`, `docs/adr/ADR-F0-05-politica-2fa.md`, `docs/roadmap/F1-S03-integraciones-configuracion-segura.md`.

## 1. Secretos y credenciales

- [ ] `.env` no está versionado y `APP_KEY` está definido y respaldado en gestor de secretos.
- [ ] `CISCO_WEBHOOK_SECRET` es aleatorio (recomendado ≥32 bytes), almacenado en gestor de secretos, distinto por entorno y **no vacío**.
- [ ] `WEBEX_WEBHOOK_SECRET` y `WEBEX_BOT_TOKEN` configurados y rotados si hubo exposición.
- [ ] Credenciales `UCCX_USERNAME/PASSWORD` y `CUIC_USERNAME/PASSWORD` son de servicio, con permisos mínimos y no son cuentas personales.
- [ ] `CUIC_REPORT_*` definidos para todos los reportes habilitados; IDs no están hardcodeados en el repositorio.
- [ ] No existen secretos en logs, artefactos de build, commits ni respuestas de error (`APP_DEBUG=false`).

## 2. Variables de entorno críticas

| Variable | Valor esperado en producción | Efecto si falta/está vacía |
|---|---|---|
| `APP_ENV` | `production` | Entorno incorrecto/posible debug o pruebas |
| `APP_DEBUG` | `false` | Riesgo de stack traces; además el código fuerza `false` en producción |
| `CISCO_WEBHOOK_IPS` | IPs del SBC separadas por comas | **Rechaza todo** (`403`, fail-closed) |
| `CISCO_WEBHOOK_SECRET` | Secreto HMAC compartido con el SBC | **Rechaza todo** (`403`, fail-closed) |
| `CISCO_WEBHOOK_SECRET_PREVIOUS` | Secreto anterior solo durante rotación sin corte | Sin efecto si está vacío; no se acepta si el secreto actual está vacío |
| `CISCO_WEBHOOK_SIGNATURE_HEADER` | `X-Cisco-Signature` (o el acordado con el SBC) | Si no coincide con el emisor, rechaza |
| `FORCE_TWO_FACTOR` | `true` tras completar enrolamiento | 2FA no obligatorio (solo permitido durante ventana de enrolamiento) |
| `UCCX_VERIFY_SSL` | `true` | Si `false`, desactiva verificación TLS (requiere aprobación de riesgo) |
| `CUIC_VERIFY_SSL` | `true` | Si `false`, desactiva verificación TLS (requiere aprobación de riesgo) |
| `VALIDACION_DERECHO_VERIFY_SSL` | `true` | Si `false`, desactiva verificación TLS |
| `CUIC_BASE_URL`, `CUIC_REPORT_*` | Valores del entorno | Si falta un reporte, el reporte falla explícitamente |
| `VALIDACION_DERECHO` | URL del servicio | Si falta, no se llama al servicio externo (retorna `null`) |

- [ ] `php artisan config:cache` ejecutado tras cargar las variables (sin usar `env()` en runtime en código nuevo).
- [ ] Configuración verificada en el proceso de aplicación/queues/Horizon (no solo en la shell del deploy).

## 3. TLS y certificados

- [ ] Certificados de Finesse, CUIC y Validación de Derecho son confiables desde el servidor OPSIS (cadena completa, sin auto-firmados sin CA instalada).
- [ ] Si los equipos usan CA interna, la CA está instalada en el trust store del contenedor/servidor y `*_VERIFY_SSL=true` se mantiene.
- [ ] Cualquier `*_VERIFY_SSL=false` tiene aprobación de riesgo documentada, justificación y fecha de remediación; nunca se usa como valor por defecto.
- [ ] Prueba de conectividad TLS (`openssl s_client`/`curl`) desde el host de OPSIS hacia cada endpoint.
- [ ] Webhooks Cisco reciben tráfico solo por HTTPS en el reverse proxy y provienen de las IPs configuradas.

## 4. Base de datos e idempotencia (R1)

- [ ] Antes de migrar, ejecutar diagnóstico de duplicados:
  ```sql
  SELECT cisco_call_id, COUNT(*) AS total
  FROM call_records
  GROUP BY cisco_call_id
  HAVING COUNT(*) > 1;
  ```
- [ ] Revisar si el resultado contiene duplicados legítimos de negocio; la migración conserva el canónico (`sequence_number=0`/menor `id`) y aísla los demás con sufijo `#dup-{id}` para no perder FKs ni trazabilidad.
- [ ] Ejecutar `php artisan migrate --force` y verificar que existe el índice `call_records_cisco_call_id_unique`.
- [ ] Confirmar que no quedan duplicados activos ni integraciones que esperen múltiples filas por `cisco_call_id` distinto de `sequence_number=0`.
- [ ] Verificar logs de migración/auditoría de duplicados aislados y comunicar a negocio si hubo renombres.

## 5. Autenticación / 2FA (ADR-F0-05)

- [ ] Inventario de usuarios activos sin `two_factor_secret`/`two_factor_confirmed_at` completado.
- [ ] Roles privilegiados enrolados y verificados.
- [ ] Ventana de comunicación a usuarios ejecutada.
- [ ] `FORCE_TWO_FACTOR=true` en producción (salvo ventana de enrolamiento aprobada).
- [ ] `/settings/security` accesible para configurar 2FA y login 2FA probado con una cuenta de prueba.

## 6. Verificación funcional de fail-closed

- [ ] `POST /api/contact-center/calls/start` sin firma ⇒ rechazado (`403`).
- [ ] `POST /api/contact-center/calls/start` con firma inválida ⇒ rechazado (`403`).
- [ ] `POST /api/contact-center/calls/start` con IP no autorizada ⇒ rechazado (`403`).
- [ ] Retirar temporalmente `CISCO_WEBHOOK_SECRET` en un entorno controlado ⇒ toda petición rechazada; restaurar secreto.
- [ ] Doble `POST` del mismo `call_id` ⇒ un solo registro y misma respuesta idempotente (`201`/`200`).
- [ ] `PUT /calls/{id}/close` repetido ⇒ estado/`closed_at` sin cambios en el segundo intento.
- [ ] Logs sin cuerpos HTTP sensibles, tokens, contraseñas ni identificadores ciudadanos completos.

## 7. Validaciones automáticas sugeridas

```bash
php -d memory_limit=-1 ./vendor/bin/pest \
  tests/Feature/Security/CallRecordIdempotencyTest.php \
  tests/Feature/Security/CiscoWebhookSecurityTest.php \
  tests/Feature/Security/ConfigurationHardeningTest.php \
  tests/Feature/Auth/SecurityMiddlewareTest.php --compact

vendor/bin/pint --dirty --format agent
git diff --check
```

## 8. Aprobación

- [ ] Responsable de seguridad/arquitectura: ____________________  Fecha: __________
- [ ] Responsable de operaciones/TLS: ________________________  Fecha: __________
- [ ] Responsable de integración Cisco/SBC: __________________  Fecha: __________
