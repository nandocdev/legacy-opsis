<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Livewire;

use App\Modules\ReleaseModule\Actions\MarkReleaseAsViewedAction;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ReleaseAnnouncementBanner extends Component
{
    public bool $showModal = false;

    public ?int $pendingReleaseId = null;

    public function mount(): void
    {
        $userId = Auth::id();

        if ($userId === null) {
            return;
        }

        $latest = ReleaseAnnouncement::query()
            ->published()
            ->unviewedBy((int) $userId)
            ->orderByDesc('published_at')
            ->first(['id']);

        $this->pendingReleaseId = $latest?->id;
    }

    public function openModal(): void
    {
        if ($this->pendingReleaseId === null) {
            return;
        }

        $this->showModal = true;
    }

    public function dismiss(MarkReleaseAsViewedAction $action): void
    {
        $userId = Auth::id();

        if ($userId === null || $this->pendingReleaseId === null) {
            $this->showModal = false;

            return;
        }

        $release = ReleaseAnnouncement::query()
            ->published()
            ->find($this->pendingReleaseId);

        if ($release !== null) {
            $action->execute($release, (int) $userId);
        }

        $this->showModal = false;
        $this->pendingReleaseId = null;
    }

    public function render(): View
    {
        $release = $this->pendingReleaseId !== null
            ? ReleaseAnnouncement::query()->published()->find($this->pendingReleaseId)
            : null;

        return view('releases::livewire.release-announcement-banner', [
            'release' => $release,
        ]);
    }
}
