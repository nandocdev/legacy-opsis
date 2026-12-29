<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Http\Requests;

use App\Modules\ConnectModule\Services\CiscoWebhookVerifier;
use Illuminate\Foundation\Http\FormRequest;

class CloseCallRequest extends FormRequest
{
    public function authorize(CiscoWebhookVerifier $verifier): bool
    {
        return $verifier->authorize($this);
    }

    public function rules(): array
    {
        return [
            'call_id' => ['required', 'string', 'max:255', 'exists:call_records,cisco_call_id'],
            'end_timestamp' => ['required', 'date_format:Y-m-d\TH:i:s\Z'],
            'call_status' => ['required', 'in:closed,transferred,abandoned'],
        ];
    }
}
