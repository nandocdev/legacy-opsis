<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Livewire\Admin;

use App\Modules\ReleaseModule\Actions\ArchiveReleaseAnnouncementAction;
use App\Modules\ReleaseModule\Actions\PublishReleaseAnnouncementAction;
use App\Modules\ReleaseModule\Actions\UpdateReleaseAnnouncementAction;
use App\Modules\ReleaseModule\Enums\ReleaseStatus;
use App\Modules\ReleaseModule\Livewire\Forms\ReleaseForm;
use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Gestión de Novedades')]
class ManageReleases extends Component
{
    use WithPagination;

    public ReleaseForm $form;

    public string $statusFilter = '';

    public ?int $editingId = null;

    public bool $showEditModal = false;

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function edit(int $releaseId): void
    {
        $release = ReleaseAnnouncement::query()->findOrFail($releaseId);
        $this->authorize('update', $release);

        $this->editingId = $release->id;
        $this->form->setFromModel($release);
        $this->showEditModal = true;
    }

    public function save(UpdateReleaseAnnouncementAction $action): void
    {
        if ($this->editingId === null) {
            return;
        }

        $release = ReleaseAnnouncement::query()->findOrFail($this->editingId);
        $this->authorize('update', $release);

        $this->form->validate();
        $action->execute($release, $this->form->payload());

        $this->showEditModal = false;
        $this->editingId = null;

        Flux::toast(variant: 'success', text: 'Novedad actualizada correctamente.');
    }

    public function publish(int $releaseId, PublishReleaseAnnouncementAction $action): void
    {
        $release = ReleaseAnnouncement::query()->findOrFail($releaseId);
        $this->authorize('publish', $release);

        $action->execute($release, (int) Auth::id());

        Flux::toast(variant: 'success', text: "Versión {$release->version} publicada para los usuarios.");
    }

    public function archive(int $releaseId, ArchiveReleaseAnnouncementAction $action): void
    {
        $release = ReleaseAnnouncement::query()->findOrFail($releaseId);
        $this->authorize('archive', $release);

        $action->execute($release);

        Flux::toast(variant: 'success', text: "Versión {$release->version} archivada.");
    }

    public function render(): View
    {
        $this->authorize('manage', ReleaseAnnouncement::class);

        $query = ReleaseAnnouncement::query()
            ->with('publisher:id,name')
            ->orderByDesc('created_at');

        if ($this->statusFilter !== '' && ReleaseStatus::tryFrom($this->statusFilter) !== null) {
            $query->where('status', $this->statusFilter);
        }

        return view('releases::livewire.admin.manage-releases', [
            'releases' => $query->paginate(15),
            'statuses' => ReleaseStatus::cases(),
        ]);
    }
}
