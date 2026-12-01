<?php

declare(strict_types=1);

namespace App\Modules\InventoryModule\Livewire\Forms;

use Livewire\Form;

class FindingForm extends Form
{
    public string $finding_type = 'unidentified';

    public ?string $observed_code = null;

    public ?string $observed_serial_number = null;

    public ?string $observed_description = null;

    public ?int $observed_location_id = null;

    public ?int $observed_custodian_employee_id = null;

    public ?int $observed_custodian_unit_id = null;

    public ?string $observed_condition = null;

    public ?string $observations = null;

    public ?string $document_file_ids = null;

    public function rules(): array
    {
        return [
            'finding_type' => ['required', 'string', 'in:out_of_scope_identified,unidentified,unknown_identification,possible_duplicate'],
            'observed_code' => ['nullable', 'string', 'max:30'],
            'observed_serial_number' => ['nullable', 'string', 'max:150'],
            'observed_description' => ['nullable', 'string', 'max:255'],
            'observed_location_id' => ['nullable', 'integer', 'exists:asset_locations,id'],
            'observed_custodian_employee_id' => ['nullable', 'prohibits:observed_custodian_unit_id', 'integer', 'exists:employees,id'],
            'observed_custodian_unit_id' => ['nullable', 'prohibits:observed_custodian_employee_id', 'integer', 'exists:organizational_units,id'],
            'observed_condition' => ['nullable', 'string', 'in:new,good,fair,poor,unserviceable'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'document_file_ids' => ['nullable', 'string', 'max:500'],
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
