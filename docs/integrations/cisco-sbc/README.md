# Integración SBC ↔ OPSIS — Contrato HMAC-SHA256 (HMAC-02)

**Fecha:** 2026-12-29  
**Estado:** especificación y validación local completadas; aceptación con el SBC real pendiente de coordinación externa (HMAC-02-09/10).  
**Referencias:** `docs/adr/ADR-F0-07-contrato-webhooks-cisco.md`, `docs/architecture/cisco-webhook-security-flow.md`.

## 1. Especificación técnica (HMAC-02-01)

### Endpoints

| Operación | Método | Ruta | Content-Type |
|---|---|---|---|
| Inicio de llamada | `POST` | `/api/contact-center/calls/start` | `application/json` |
| Cierre de llamada | `PUT` | `/api/contact-center/calls/{id}/close` | `application/json` |

- El `{id}` de `close` es el `callRecordId` numérico devuelto por `start`.
- No requieren sesión, cookie ni CSRF; no enviar `Authorization`.
- Transporte obligatorio HTTPS en producción.

### Payload `start`

```json
{"call_id":"CISCO-SBC-DEMO-001","queue_name":"Cola Demo","ani":"6612-3456","timestamp":"2026-12-29T10:00:00Z"}
```

| Campo | Tipo | Regla |
|---|---|---|
| `call_id` | string | Obligatorio, máx. 255; identificador único de llamada |
| `queue_name` | string | Obligatorio, máx. 255; si hay colas activas debe existir |
| `ani` | string | Obligatorio, formato `^\d{4}-\d{4}$` |
| `timestamp` | string | Obligatorio, formato UTC `Y-m-d\TH:i:s\Z` |

### Payload `close`

```json
{"call_id":"CISCO-SBC-DEMO-001","end_timestamp":"2026-12-29T10:05:00Z","call_status":"closed"}
```

| Campo | Tipo | Regla |
|---|---|---|
| `call_id` | string | Obligatorio, debe corresponder al registro del `{id}` |
| `end_timestamp` | string | Obligatorio, formato UTC `Y-m-d\TH:i:s\Z` |
| `call_status` | string | Obligatorio: `closed`, `transferred` o `abandoned` |

### Respuestas

| Código | Significado |
|---|---|
| `201` | `start` creó el registro |
| `200` | `start` reintentado devolvió el registro existente; `close` aplicado o ya cerrado (idempotente) |
| `403` | IP no autorizada, secreto no configurado o firma inválida/ausente/malformada |
| `422` | Payload inválido o `call_id` no coincide con `{id}` |
| `429` | Límite `60` solicitudes/minuto superado |

Respuesta `start`: `{"callRecordId":123,"queueName":"Cola Demo","startedAt":"..."}`.  
Respuesta `close`: `{"id":123,"status":"closed","durationMinutes":5.0}`.

## 2. Secreto: generación, almacenamiento y distribución (HMAC-02-02)

- **Generación:** aleatorio criptográfico de al menos 32 bytes (recomendado 48-64 bytes). Ejemplos:
  - `openssl rand -hex 32`
  - `python3 -c "import secrets; print(secrets.token_urlsafe(48))"`
- **Almacenamiento:** gestor de secretos de la organización (no en repositorio, tickets, correo, chat ni logs). Un secreto distinto por entorno (dev/staging/producción).
- **Distribución:** canal seguro acordado entre Seguridad/OPSIS y el equipo SBC; entrega única o carga directa en el gestor de secretos del SBC; registrar responsable, fecha y versión del secreto, nunca el valor.
- **Uso en OPSIS:** `CISCO_WEBHOOK_SECRET` (actual); opcionalmente `CISCO_WEBHOOK_SECRET_PREVIOUS` durante rotación.
- **Rotación periódica recomendada:** cada 90 días o ante cambio de responsable/incidente.

## 3. Header, codificación y bytes firmados (HMAC-02-03)

- Header recomendado: `X-Cisco-Signature: <hex>` (configurable con `CISCO_WEBHOOK_SIGNATURE_HEADER`).
- Algoritmo: `HMAC-SHA256` con el secreto como clave y **los bytes exactos del cuerpo HTTP** como mensaje.
- Codificación de salida: **64 caracteres hexadecimales en minúsculas** (sin prefijo).
  - OPSIS acepta también mayúsculas y prefijo opcional `sha256=`, pero el emisor debe emitir el formato recomendado.
- El mensaje firmado es **solo el cuerpo HTTP** (no método, ruta, query, timestamp ni headers).
- Reglas de bytes:
  1. Serializar el JSON una sola vez a un buffer UTF-8 sin BOM.
  2. Firmar exactamente ese buffer.
  3. Enviar exactamente ese buffer como cuerpo (`Content-Type: application/json`).
  4. No re-serializar, reordenar claves, añadir espacios ni cambiar saltos de línea entre firma y envío.
  5. Si se envía salto de línea final, debe incluirse en el buffer firmado.
- La respuesta `403` es genérica y no revela si falló IP o firma.

## 4. Ejemplos independientes (HMAC-02-04)

Directorio `docs/integrations/cisco-sbc/examples/`:

| Archivo | Lenguaje/entorno | Uso |
|---|---|---|
| `sign_hmac.php` | PHP 8 CLI | `printf '%s' "$BODY" \| php sign_hmac.php "$SECRET"` |
| `sign_hmac.py` | Python 3 (stdlib) | `printf '%s' "$BODY" \| python3 sign_hmac.py "$SECRET"` |
| `sign_hmac.js` | Node.js (crypto) | `printf '%s' "$BODY" \| node sign_hmac.js "$SECRET"` |
| `sign_hmac.sh` | Bash + OpenSSL | `printf '%s' "$BODY" \| ./sign_hmac.sh "$SECRET"` |
| `vectors.json` | Vector fijo | Cuerpos exactos de `start`/`close` y firmas esperadas |
| `acceptance.py` | Python 3 (stdlib) | Prueba de aceptación HTTP contra un entorno OPSIS |

- Los scripts leen el cuerpo desde STDIN en modo binario y escriben únicamente la firma hex + salto de línea.
- Si el lenguaje del SBC es distinto (Java/C#/Go, etc.), implementar HMAC-SHA256 estándar y validar contra `vectors.json` antes de la integración.
- El vector fijo evita depender de un helper propio de OPSIS; las pruebas automatizadas ejecutan estos scripts y comparan la firma con `vectors.json`.

## 5. Reintentos, duplicados y alteraciones (HMAC-02-07)

- `start` es idempotente por `call_id`: un reintento devuelve `200` con el mismo `callRecordId`; no crea otra fila (`UNIQUE(call_records.cisco_call_id)`).
- `close` es idempotente: si el registro ya está cerrado, un reintento devuelve `200` sin modificar `closed_at`, `ivr_ended_at` ni `status`.
- Reintentos recomendados con backoff exponencial y jitter ante `5xx`, timeout o error de red (máx. 5 intentos). No reintentar `422`; rotar alerta si `403` persiste.
- Cualquier modificación del cuerpo invalida la firma (`403`); no reutilizar una firma con otro cuerpo ni otro payload.

## 6. Rotación de secretos y procedimiento de incidentes (HMAC-02-08)

### Rotación sin corte (soportada por OPSIS)

1. Generar secreto nuevo `S_new` en el gestor de secretos.
2. En OPSIS configurar: `CISCO_WEBHOOK_SECRET=S_new` y `CISCO_WEBHOOK_SECRET_PREVIOUS=S_old`; recargar configuración (`config:cache`/reinicio controlado).
3. Verificar que el SBC sigue autenticando con `S_old` (OPSIS acepta ambos).
4. Actualizar el SBC para firmar con `S_new` y validar con una solicitud de prueba.
5. En OPSIS eliminar `CISCO_WEBHOOK_SECRET_PREVIOUS`; recargar configuración.
6. Verificar que firmas con `S_old` son rechazadas (`403`) y con `S_new` aceptadas.
7. Registrar fecha, responsable y versión; purgar `S_old` del gestor.

> Si `CISCO_WEBHOOK_SECRET` está vacío, OPSIS rechaza todo aunque `CISCO_WEBHOOK_SECRET_PREVIOUS` tenga valor (fail-closed).

### Procedimiento de incidentes (secreto comprometido o tráfico anómalo)

1. **Contención:** revocar/omitir el secreto comprometido (dejar `CISCO_WEBHOOK_SECRET` vacío o rotar), restringir `CISCO_WEBHOOK_IPS`/firewall y no aceptar tráfico no autenticado.
2. **Rotación inmediata:** generar `S_new`, distribuirlo por canal seguro y actualizar SBC + OPSIS sin usar `PREVIOUS` con el secreto comprometido.
3. **Verificación:** confirmar `403` con secreto antiguo/alterado, `201`/`200` con nuevo; revisar logs de aplicación/reverse proxy sin exponer secretos.
4. **Evaluación de impacto:** revisar `call_records` creados/modificados en la ventana, idempotencia por `call_id` y alertas de throttle (`429`). No asumir integridad: conciliar con registros del SBC.
5. **Comunicación y cierre:** notificar a Seguridad/Operaciones, documentar causa, acciones y fecha de rotación; actualizar checklist si aplica.

## 7. Pruebas de aceptación (HMAC-02-05/06/09)

### Simulación local con emisor independiente

Las pruebas automatizadas `tests/Feature/Security/CiscoWebhookInteroperabilityTest.php` ejecutan los ejemplos independientes (PHP/Python/Node/OpenSSL) y envían `start` y `close` firmados contra las rutas reales de OPSIS, incluyendo reintentos, duplicados y alteraciones.

### Aceptación contra un entorno OPSIS (staging/preproducción)

Requisitos: URL base HTTPS, IP del emisor incluida en `CISCO_WEBHOOK_IPS` (o proxy confiable en `TRUSTED_PROXIES`), `CISCO_WEBHOOK_SECRET` coordinado y una cola válida si el entorno tiene colas activas.

```bash
python3 docs/integrations/cisco-sbc/examples/acceptance.py \
  --base-url https://opsis-staging.example \
  --secret "$CISCO_WEBHOOK_SECRET" \
  --queue-name "Cola Demo" \
  --call-id "CISCO-SBC-ACCEPT-$(date +%s)"
```

El script ejecuta:

1. `start` firmado ⇒ `201`/`200`.
2. Reintento idéntico de `start` ⇒ `200` e idéntico `callRecordId`.
3. `start` con cuerpo alterado y firma original ⇒ `403`.
4. `close` firmado ⇒ `200`.
5. Reintento `close` ⇒ `200` idempotente.
6. `close` alterado con firma original ⇒ `403`.

Para la aceptación formal con el SBC real, el equipo SBC debe ejecutar el mismo flujo desde el emisor real (o el script con su secreto/URL) y adjuntar salida, fecha, IP de origen, `call_id` de prueba y versión de configuración.

## 8. Contrato operativo — responsables

| Responsable | Entregable | Estado |
|---|---|---|
| OPSIS | Especificación, ejemplos, verificación, rotación e incidentes | Completo (local) |
| SBC | Implementación de firma sobre bytes exactos y configuración de secreto | Pendiente de confirmación del equipo SBC |
| SBC + OPSIS | Pruebas de aceptación con emisor real y aprobación del contrato | **Pendiente / bloqueado por acceso al SBC real** |

- Aprobación OPSIS/Arquitectura: ____________________  Fecha: __________
- Aprobación Seguridad: ____________________________  Fecha: __________
- Aprobación equipo SBC: ___________________________  Fecha: __________
