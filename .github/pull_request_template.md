## Resumen

<!-- Qué cambia y por qué (incluir UC/ADR si aplica). -->

## Checklist de aprobación (condiciones mínimas)

- [ ] El PR está sincronizado con `develop` y sin conflictos.
- [ ] `linter / quality` en verde (`composer validate`, `composer lint:check`, `composer analyse`).
- [ ] `tests / architecture` en verde (`composer test:arch`, ratchet R1–R8 sin infracciones nuevas).
- [ ] `tests / ci (8.4)` y `tests / ci (8.5)` en verde (PostgreSQL 16, migraciones validadas, prueba completa sin fallos nuevos vs. baseline).
- [ ] Si se resolvió un fallo histórico o deuda arquitectónica, se actualizó el baseline correspondiente hacia abajo.
- [ ] Si se añadió una excepción arquitectónica o de dependencias, existe ADR aprobado.
- [ ] Cambios de UI/UX verificados o pruebas de regresión añadidas.
- [ ] Sin `TODO` nuevos, sin secretos ni datos reales en el diff.
