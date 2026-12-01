<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class MaintenanceForm extends Form
{
    public ?int $asset_id = null;

    public string $maintenance_type = 'corrective';

    public string $priority = 'medium';

    public string $problem_description = '';

    public ?string $scheduled_at = null;

    public ?string $estimated_cost = null;

    public ?string $currency = null;

    public ?string $observations = null;

    public ?string $document_file_ids = null;

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'maintenance_type' => ['required', 'string', 'in:preventive,corrective'],
            'priority' => ['required', 'string', 'in:low,medium,high,urgent'],
            'problem_description' => ['required', 'string', 'min:10', 'max:5000'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:today'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'document_file_ids' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'asset_id' => 'bien',
            'maintenance_type' => 'tipo',
            'priority' => 'prioridad',
            'problem_description' => 'descripción del problema',
            'scheduled_at' => 'fecha programada',
            'estimated_cost' => 'costo estimado',
            'currency' => 'moneda',
            'observations' => 'observaciones',
            'document_file_ids' => 'documentos',
        ];
    }

    /** @return array<int>|null */
    public function parsedDocumentFileIds(): ?array
    {
        if ($this->document_file_ids === null || trim($this->document_file_ids) === '') {
            return null;
        }

        $ids = [];
        foreach (explode(',', $this->document_file_ids) as $part) {
            $part = trim($part);
            if ($part !== '' && ctype_digit($part)) {
                $ids[] = (int) $part;
            }
        }

        $ids = array_values(array_unique($ids));

        return $ids === [] ? null : $ids;
    }
}
