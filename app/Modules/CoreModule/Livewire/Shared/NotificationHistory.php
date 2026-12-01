<?php

declare(strict_types=1);

namespace App\Modules\CoreModule\Livewire\Shared;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = 'all';

    public string $level = 'all';

    public ?string $selectedId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selectedId = null;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
        $this->selectedId = null;
    }

    public function updatedLevel(): void
    {
        $this->resetPage();
        $this->selectedId = null;
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'level', 'selectedId']);
        $this->resetPage();
    }

    public function selectNotification(string $id): void
    {
        Auth::user()->notifications()->findOrFail($id);
        $this->selectedId = $id;
    }

    public function getUnreadCountProperty(): int
    {
        $user = Auth::user();

        return $user ? (int) $user->unreadNotifications()->count() : 0;
    }

    public function getStatsProperty(): array
    {
        $user = Auth::user();

        if (! $user) {
            return ['total' => 0, 'unread' => 0, 'critical_unread' => 0];
        }

        return [
            'total' => (int) $user->notifications()->count(),
            'unread' => (int) $user->notifications()->whereNull('read_at')->count(),
            'critical_unread' => (int) $user->notifications()
                ->whereNull('read_at')
                ->where('data->level', 'critical')
                ->count(),
        ];
    }

    public function markAsRead(string $id): void
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function deleteNotification(string $id): void
    {
        Auth::user()->notifications()->findOrFail($id)->delete();

        if ($this->selectedId === $id) {
            $this->selectedId = null;
        }
    }

    public function deleteRead(): void
    {
        Auth::user()->notifications()->whereNotNull('read_at')->delete();
        $this->selectedId = null;

        \Flux::toast('Notificaciones leídas eliminadas.', variant: 'success');
    }

    protected function baseQuery()
    {
        $query = Auth::user()
            ->notifications()
            ->orderBy('created_at', 'desc');

        if ($this->status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($this->status === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($this->level !== 'all') {
            $query->where('data->level', $this->level);
        }

        $term = trim($this->search);

        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('data->title', 'ilike', $like)
                    ->orWhere('data->message', 'ilike', $like)
                    ->orWhere('type', 'ilike', $like);
            });
        }

        return $query;
    }

    public function render()
    {
        $notifications = $this->baseQuery()->simplePaginate(15);

        $selected = $this->selectedId
            ? Auth::user()->notifications()->find($this->selectedId)
            : null;

        if (! $selected && $notifications->count() > 0) {
            $selected = $notifications->first();
        }

        return view('core::livewire.shared.notification-history', [
            'notifications' => $notifications,
            'stats' => $this->stats,
            'selected' => $selected,
        ])->layout('layouts.app');
    }
}
