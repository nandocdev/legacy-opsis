<?php

declare(strict_types=1);

namespace App\Modules\ConnectModule\Livewire;

use App\Modules\ConnectModule\Actions\CreateManualCallRecordAction;
use App\Modules\ConnectModule\DTOs\ManualCallRecordDTO;
use App\Modules\ConnectModule\Models\CallQueue;
use App\Modules\ConnectModule\Models\Channel;
use Flux;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;
use Livewire\Component;

class CreateCallRecordPublic extends Component
{
    private const MAX_SAVE_ATTEMPTS_PER_MINUTE = 5;

    #[Url]
    public string $cola = '';

    #[Url]
    public string $telefono = '';

    /**
     * Honeypot anti-bot: debe permanecer vacío.
     */
    public string $website = '';

    public int $queueId = 0;

    public string $channelId = '';

    public bool $saved = false;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        if ($this->cola) {
            $queue = CallQueue::active()
                ->where(function ($query) {
                    $query->where('name', $this->cola)
                        ->orWhere('id', is_numeric($this->cola) ? (int) $this->cola : 0);
                })
                ->first();

            if ($queue) {
                $this->queueId = $queue->id;
                $this->channelId = (string) $queue->channel_id;
            }
        }

        if (empty($this->channelId)) {
            $firstChannel = Channel::active()->orderBy('name')->first();
            if ($firstChannel) {
                $this->channelId = $firstChannel->id;
                if (empty($this->queueId)) {
                    $this->queueId = CallQueue::where('channel_id', $firstChannel->id)->active()->orderBy('name')->value('id') ?? 0;
                }
            }
        }
    }

    public function save(CreateManualCallRecordAction $action): void
    {
        $this->errorMessage = null;

        if (trim($this->website) !== '') {
            $this->errorMessage = 'No se pudo procesar la solicitud.';

            return;
        }

        $validator = Validator::make(
            [
                'telefono' => $this->telefono,
                'queueId' => $this->queueId,
            ],
            [
                'telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'],
                'queueId' => ['required', 'integer', 'min:1'],
            ],
            [
                'telefono.required' => 'El parámetro teléfono es requerido.',
                'telefono.regex' => 'El teléfono debe tener entre 6 y 20 caracteres válidos.',
                'queueId.required' => 'El parámetro cola es requerido.',
            ],
        );

        if ($validator->fails()) {
            $this->errorMessage = $validator->errors()->first();

            return;
        }

        $queue = CallQueue::active()->find($this->queueId);

        if (! $queue) {
            $this->errorMessage = 'La cola seleccionada no es válida o está inactiva.';

            return;
        }

        // El límite de ruta no cubre las actualizaciones Livewire (/livewire/update),
        // por eso también se limita la operación de escritura por IP.
        $rateKey = 'public-call-record:'.(request()->ip() ?: 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_SAVE_ATTEMPTS_PER_MINUTE)) {
            $this->errorMessage = 'Demasiadas solicitudes. Intente nuevamente más tarde.';

            return;
        }

        RateLimiter::hit($rateKey, 60);

        // La atribución solo se toma de la sesión autenticada; nunca del input público.
        $employeeId = auth()->user()?->employee?->id;

        $dto = ManualCallRecordDTO::fromForm([
            'queue_id' => $queue->id,
            'phone_number' => trim($this->telefono),
            'citizen_identifier' => '0-000-000',
            'case_subtype_id' => 0,
            'description' => 'Registro manual desde portal público. Cola: '.$queue->name.($employeeId ? '' : ' (sin agente autenticado)'),
            'status' => 'open',
            'employee_id' => $employeeId,
        ]);

        $action->execute($dto);

        $this->saved = true;

        if (auth()->check()) {
            Flux::toast('Llamada registrada correctamente.', variant: 'success');
        }
    }

    public function render()
    {
        $isAuthenticated = auth()->check();

        $data = [
            'isAuthenticated' => $isAuthenticated,
            'queueName' => $this->queueId ? CallQueue::find($this->queueId)?->name : null,
        ];

        return view('connect::livewire.create-call-record-public', $data)
            ->layout($isAuthenticated ? 'layouts.app' : null, $isAuthenticated ? ['title' => 'Nuevo Registro de Llamada'] : []);
    }
}
