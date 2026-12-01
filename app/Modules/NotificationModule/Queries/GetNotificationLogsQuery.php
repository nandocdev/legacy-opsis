<?php

declare(strict_types=1);

namespace App\Modules\NotificationModule\Queries;

use App\Modules\NotificationModule\DTOs\NotificationLogFiltersDTO;
use App\Modules\NotificationModule\Models\NotificationLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

// NTF-008: Listado paginado de notificaciones. Solo filtros con índice o utilidad
// demostrada; withCount evita N+1 en vistas de lista.
class GetNotificationLogsQuery
{
    public function execute(NotificationLogFiltersDTO $filters): LengthAwarePaginator
    {
        return NotificationLog::query()
            ->when($filters->type !== null, fn ($q) => $q->where('type', $filters->type))
            ->when($filters->eventType !== null, fn ($q) => $q->where('event_type', $filters->eventType))
            ->when($filters->severity !== null, fn ($q) => $q->where('severity', $filters->severity))
            ->when($filters->status !== null, fn ($q) => $q->where('status', $filters->status))
            ->when($filters->userId !== null, fn ($q) => $q->whereHas('recipients', fn ($r) => $r->where('user_id', $filters->userId)))
            ->when($filters->from !== null, fn ($q) => $q->where('created_at', '>=', $filters->from))
            ->when($filters->to !== null, fn ($q) => $q->where('created_at', '<=', $filters->to))
            ->withCount('recipients')
            ->orderByDesc('id')
            ->paginate($filters->perPage);
    }
}
