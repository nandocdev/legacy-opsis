<?php

declare(strict_types=1);

namespace App\Modules\ReportingModule\Actions\Concerns;

use App\Modules\CoreModule\Models\User;
use App\Modules\ReportingModule\DTOs\ReportFilterDTO;
use App\Modules\ReportingModule\Policies\ReportPolicy;
use Illuminate\Support\Facades\Gate;

/**
 * Autorización común para exportaciones invocadas directamente.
 *
 * Las rutas Livewire ya validan permiso y scope antes de llamar a las
 * Export*Actions; este guard cubre la invocación directa con el mismo
 * criterio (permiso `reports.export` + `ReportPolicy::scopeFilters`).
 */
trait AuthorizesReportExport
{
    protected function scopedFilters(ReportFilterDTO $filters): ReportFilterDTO
    {
        Gate::authorize('reports.export', User::class);

        return app(ReportPolicy::class)->scopeFilters(auth()->user(), $filters);
    }
}
