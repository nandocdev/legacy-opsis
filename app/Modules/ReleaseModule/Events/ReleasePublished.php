<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Events;

use App\Modules\ReleaseModule\Models\ReleaseAnnouncement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReleasePublished
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ReleaseAnnouncement $release,
    ) {}
}
