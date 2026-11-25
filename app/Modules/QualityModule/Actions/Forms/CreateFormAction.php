<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Models\Form;
use Illuminate\Support\Facades\DB;

final class CreateFormAction
{
    /**
     * @param  array{code: string, name: string, description?: string|null, channel_id?: string|null, legacy_source?: string|null, legacy_reference?: string|null}  $data
     */
    public function execute(array $data): Form
    {
        return DB::transaction(fn (): Form => Form::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'channel_id' => $data['channel_id'] ?? null,
            'is_active' => true,
            'legacy_source' => $data['legacy_source'] ?? null,
            'legacy_reference' => $data['legacy_reference'] ?? null,
        ]));
    }
}
