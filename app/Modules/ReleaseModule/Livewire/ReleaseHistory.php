<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Livewire;

use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Novedades de OPSIS')]
class ReleaseHistory extends Component
{
    use WithPagination;

    public function render(): View
    {
        $releases = ReleaseAnnouncement::query()
            ->published()
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('releases::livewire.release-history', [
            'releases' => $releases,
        ]);
    }
}
