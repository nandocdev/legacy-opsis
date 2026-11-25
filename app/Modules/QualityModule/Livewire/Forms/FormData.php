<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Livewire\Forms;

use Livewire\Form;

final class FormData extends Form
{
    public string $code = '';

    public string $name = '';

    public ?string $description = null;

    public ?string $channel_id = null;

    public bool $is_active = true;
}
