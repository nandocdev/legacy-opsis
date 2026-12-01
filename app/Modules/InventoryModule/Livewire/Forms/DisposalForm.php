<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class DisposalForm extends Form
{
    public ?int $asset_id = null;

    public string $reason = 'irreparable';

    public string $method = 'recycling';

    public string $justification = '';

    public ?int $source_maintenance_id = null;

    public ?int $source_finding_id = null;

    public ?string $observations = null;

    public ?string $document_file_ids = null;

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'reason' => ['required', 'string', 'in:irreparable,obsolete,surplus,lost,stolen,destroyed,damaged,other'],
            'method' => ['required', 'string', 'in:recycling,donation,sale,destruction,return_to_supplier,scrapping,not_applicable'],
            'justification' => ['required', 'string', 'min:10', 'max:5000'],
            'source_maintenance_id' => ['nullable', 'integer', 'exists:asset_maintenances,id'],
            'source_finding_id' => ['nullable', 'integer', 'exists:asset_audit_items,id'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'document_file_ids' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'asset_id' => 'bien',
            'reason' => 'motivo',
            'method' => 'método',
            'justification' => 'justificación',
            'source_maintenance_id' => 'mantenimiento origen',
            'source_finding_id' => 'hallazgo origen',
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
