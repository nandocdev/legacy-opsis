<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Http\Requests;

use App\Modules\ConnectModule\Services\CiscoWebhookVerifier;
use App\Shared\Support\CallQueueCache;
use Illuminate\Foundation\Http\FormRequest;

class CreateCallRequest extends FormRequest
{
    public function authorize(CiscoWebhookVerifier $verifier): bool
    {
        return $verifier->authorize($this);
    }

    public function rules(): array
    {
        $queues = app(CallQueueCache::class)->names();

        $queueRule = ['required', 'string', 'max:255'];
        if (! empty($queues)) {
            $queueRule[] = 'in:'.implode(',', $queues);
        }

        return [
            'call_id' => ['required', 'string', 'max:255'],
            'queue_name' => $queueRule,
            'ani' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'timestamp' => ['required', 'date_format:Y-m-d\TH:i:s\Z'],
        ];
    }
}
