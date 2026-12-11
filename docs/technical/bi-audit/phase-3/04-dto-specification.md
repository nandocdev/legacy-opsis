# 04 — Especificación BiFilterDTO

Objetivo: `app/Modules/AnalyticsModule/DTOs/BiFilterDTO.php` (readonly, convención `ReportFilterDTO.php:9`).

```php
readonly class BiFilterDTO {
    public function __construct(
        public string $dateFrom,   // Y-m-d, America/Panama
        public string $dateTo,     // Y-m-d, >= dateFrom, rango máx 366 días
        public ?int $employeeId = null,
        public ?int $teamId = null,
        public ?int $organizationalUnitId = null,
        public ?int $queueId = null,
        public ?string $skillId = null,   // string: csq skill es varchar
        public string $granularity = 'day', // day|week|month|interval
        public string $interval = '15m',    // 15m|30m|60m (solo Q5)
        public bool $comparePrevious = false,
        public ?array $accessibleUnitIds = null, // inyectado por servidor
        public ?array $allowedEmployeeIds = null, // inyectado por servidor
    ) {}
}
```

## Validación (en Form/Action, nunca solo cliente)
- Fechas `Y-m-d`, `dateFrom<=dateTo`, rango ≤ 366 días (como `ReportGenerator::assertReasonableRange`, `ReportingModule/Livewire/ReportGenerator.php:447`).
- `granularity` ∈ {day,week,month,interval}; `interval` ∈ {15m,30m,60m}.
- Compatibilidad: `employeeId` exige detalle (Q2) y permiso; `queueId`+`skillId` solo Q3/Q5; `teamId`+`organizationalUnitId` excluyentes salvo que la unidad contenga al equipo (validar con descendientes).
- Inválidos → `ValidationException` con mensaje operativo; nunca silently ignorados.

## Seguridad
El DTO **no autoriza**. El flujo es: Livewire recibe filtros crudos → `BiPolicy::scopeFilters($user,$dto)` devuelve copia con `accessibleUnitIds/allowedEmployeeIds` intersectados y `teamId/employeeId` podados → Query ejecuta. Manipular `employeeId` fuera de alcance ⇒ 403. Ver `06-rbac-and-data-scope.md` y `ReportPolicy.php:139`.

## Zona horaria
Entradas en America/Panama; conversión a rango `[dateFrom 00:00, dateTo 23:59:59]` local para `dim_date_id` (YYYYMMDD) y `transition_time` (timestamp sin tz). Sin mezcla UTC/local sin regla explícita.
