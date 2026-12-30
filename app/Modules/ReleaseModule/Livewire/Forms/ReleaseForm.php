<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Livewire\Forms;

use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Livewire\Attributes\Validate;
use Livewire\Form;

class ReleaseForm extends Form
{
    #[Validate('required|string|max:40')]
    public string $version = '';

    #[Validate('required|string|max:200')]
    public string $title = '';

    #[Validate('nullable|string|max:2000')]
    public string $summary = '';

    public function setFromModel(ReleaseAnnouncement $release): void
    {
        $this->version = $release->version;
        $this->title = $release->title;
        $this->summary = $release->summary ?? '';
    }

    /**
     * @return array{version: string, title: string, summary: ?string}
     */
    public function payload(): array
    {
        return [
            'version' => $this->version,
            'title' => $this->title,
            'summary' => $this->summary !== '' ? $this->summary : null,
        ];
    }
}
