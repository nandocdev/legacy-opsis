<?php

declare(strict_types=1);

namespace App\Modules\QualityModule\Actions\Forms;

use App\Modules\QualityModule\Models\Form;
use Illuminate\Support\Facades\DB;

final class UpdateFormAction
{
    /**
     * @param  array{name: string, description?: string|null, channel_id?: string|null, is_active?: bool}  $data
     */
    public function execute(Form $form, array $data): Form
    {
        return DB::transaction(function () use ($form, $data) {
            $form->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'channel_id' => $data['channel_id'] ?? null,
                'is_active' => $data['is_active'] ?? $form->is_active,
            ]);

            return $form->refresh();
        });
    }
}
