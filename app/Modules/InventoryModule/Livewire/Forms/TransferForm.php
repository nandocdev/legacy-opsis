<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class TransferForm extends Form
{
    public ?int $asset_id = null;

    public ?int $destination_unit_id = null;

    public ?int $destination_location_id = null;

    public string $destination_custodian_type = 'employee';

    public ?int $destination_custodian_employee_id = null;

    public ?int $destination_custodian_unit_id = null;

    public string $reason = '';

    public ?string $observations = null;

    public ?string $document_file_ids = null;

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'destination_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            'destination_location_id' => ['required', 'integer', 'exists:asset_locations,id'],
            'destination_custodian_type' => ['required', 'string', 'in:employee,organizational_unit'],
            'destination_custodian_employee_id' => ['required_if:destination_custodian_type,employee', 'prohibited_if:destination_custodian_type,organizational_unit', 'nullable', 'integer', 'exists:employees,id'],
            'destination_custodian_unit_id' => ['required_if:destination_custodian_type,organizational_unit', 'nullable', 'prohibited_if:destination_custodian_type,employee', 'integer', 'exists:organizational_units,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'document_file_ids' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'asset_id' => 'bien',
            'destination_unit_id' => 'unidad destino',
            'destination_location_id' => 'ubicación destino',
            'destination_custodian_type' => 'tipo de custodio destino',
            'destination_custodian_employee_id' => 'empleado destino',
            'destination_custodian_unit_id' => 'unidad custodia destino',
            'reason' => 'motivo',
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
