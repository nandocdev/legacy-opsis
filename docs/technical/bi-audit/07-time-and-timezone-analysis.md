# 07 — Tiempo, unidades y zona horaria

- App TZ: `America/Panama` (`php artisan config:show app.timezone`). Sin horario de verano; UTC-5 todo el año.
- Columnas: `timestamp` sin tz (`transition_time`, `start/end_time`) + `timestamps()`. Sin conversión explícita localizada en los writers (`CarbonImmutable::parse` del CSV, `now()` del poll).
- Precisión: segundo (polling 5–6 s; secuencias `gaflores/vimoran`).
- **Unidades de duración: NO confirmadas.** `duration`, `total/talk/hold/work_time` son `unsignedInteger` con cast `(int)` y sin documentación de unidad en CSV/CUIC (`ImportUccxTransitionsAction.php:97`, `ImportUccxPerformanceAction.php:96-99`). Asunción operativa "segundos" pendiente de validar contra catálogo UCCX.
- Medianoche: 0 eventos 23:30–00:30 en muestra; regla de corte por día pendiente (decisión 10).
- Redondeo: promedios a 2 decimales en `daily_kpis`; `diffInSeconds` entero en intervalos.
