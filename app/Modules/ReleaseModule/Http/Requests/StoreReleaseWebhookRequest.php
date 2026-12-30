<?php

declare(strict_types=1);

namespace App\Modules\ReleaseModule\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReleaseWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $configuredSecret = (string) config('services.releases.webhook_secret', '');

        if ($configuredSecret === '') {
            return false;
        }

        $providedToken = (string) ($this->bearerToken() ?? $this->header('X-Release-Webhook-Secret', ''));

        if ($providedToken === '') {
            return false;
        }

        return hash_equals($configuredSecret, $providedToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'commit_sha' => ['required', 'string', 'max:64'],
            'previous_sha' => ['nullable', 'string', 'max:64'],
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.type' => ['required', 'string', 'in:feature,improvement,fix,technical'],
            'changes.*.title' => ['required', 'string', 'max:250'],
            'changes.*.description' => ['nullable', 'string', 'max:1000'],
            'changes.*.module' => ['nullable', 'string', 'max:100'],
            'changes.*.pr_number' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
