# ADR-F0-05: Política de contraseñas y 2FA obligatorio

- **Estado:** Aceptado
- **Fecha:** 2026-12-29
- **Área:** Autenticación / Operación
- **Relacionado con:** `docs/roadmap/F0-S03-decisiones-pendientes.md`, `docs/roadmap/F1-S02-autenticacion-autorizacion.md`, `docs/roadmap/F1-S03-integraciones-configuracion-segura.md`
- **Tarea:** H-F1S03-03

## Contexto

- `Password::defaults()` quedó alineado a `Password::min(8)` en el Sprint 1.3.
- OPSIS ya dispone de 2FA TOTP + códigos de recuperación mediante Fortify y de la página de seguridad (`security.edit`).
- `EnsureTwoFactor` está registrado en el grupo `web` y en el alias `ensure.2fa`; su activación depende de `fortify.enforce_two_factor` (`FORCE_TWO_FACTOR`).
- Por defecto el flag permanece en `false` para no bloquear instalaciones existentes durante una migración gradual.
- El flag bloquea peticiones Livewire ajenas a configuración de seguridad/2FA, respuestas JSON y navegación normal, redirigiendo a `security.edit`.

## Decisión

1. **2FA obligatorio en producción para todo usuario autenticado**, con TOTP y códigos de recuperación de Fortify. No se implementa una excepción permanente por rol; los roles privilegiados (`admin`, `wfm`, supervisión) se enrolan primero durante la transición.
2. **Control de activación:** `FORCE_TWO_FACTOR=false` se mantiene como valor por defecto en el repositorio para desarrollo y pruebas. En producción se exige `FORCE_TWO_FACTOR=true` una vez completado el plan de enrolamiento y como condición del checklist pre-despliegue.
3. **Plan de enrolamiento:**
   - **Fase A — Preparación:** inventariar usuarios activos sin 2FA (`two_factor_secret IS NULL` o `two_factor_confirmed_at IS NULL`), comunicar el cambio y habilitar soporte para códigos de recuperación.
   - **Fase B — Roles privilegiados:** enrolar primero a administradores de sistema, `wfm` y supervisores; validar acceso a `security.edit` y login con TOTP.
   - **Fase C — Población general:** enrolar al resto de usuarios durante la ventana acordada con `FORCE_TWO_FACTOR=false`; los usuarios que accedan pueden configurar 2FA voluntariamente.
   - **Fase D — Activación obligatoria:** definir `FORCE_TWO_FACTOR=true` en el entorno de producción, reiniciar workers/servidores según operación y verificar que usuarios sin 2FA son redirigidos a `security.edit`.
   - **Fase E — Verificación:** revisar usuarios bloqueados/redirigidos, incidencias de recuperación y métricas de acceso; mantener `security.edit`, logout, login 2FA y confirmación de contraseña en la allowlist.
4. **Contraseñas:** mínimo 8 caracteres a través de `Password::defaults()` y `PasswordValidationRules`; cualquier endurecimiento adicional (complejidad, expiración) requiere nuevo ADR.

## Alternativas consideradas

- **Dejar 2FA opcional indefinidamente:** no aceptable para un sistema con datos operativos y PII.
- **Activar el flag desde el repositorio por defecto:** rompería instalaciones existentes y pruebas; se prefiere valor seguro por defecto + gate operativo en producción.
- **Aplicar 2FA solo a `admin`:** reduce riesgo de cuentas privilegiadas, pero deja cuentas operativas expuestas; se usa como fase de despliegue, no como política final.

## Consecuencias

- En producción, un usuario sin 2FA no podrá operar hasta configurarlo; el flujo queda contenido en la pantalla de seguridad.
- El despliegue debe incluir la variable `FORCE_TWO_FACTOR=true` y la evidencia de enrolamiento en el checklist pre-despliegue.
- La recuperación de cuentas depende de códigos de recuperación de Fortify; si se requiere reseteo administrativo de 2FA, deberá implementarse y auditarse en un sprint posterior.
- Pruebas existentes en `tests/Feature/Auth/SecurityMiddlewareTest.php` cubren activación, bloqueo de Livewire y allowlist.
