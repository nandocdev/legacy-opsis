<div class="space-y-6">
    <x-wfm.page-header :title="'Seguimiento — ' . ($session->employee?->full_name ?? 'Agente')" description="Registre avances, evidencia y verificación de compromisos.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.coaching.show', $session->id) }}" variant="ghost" icon="arrow-left" wire:navigate>Volver al detalle</flux:button>
            @can('close', $session)
                <flux:button wire:click="closeSession" variant="primary" icon="lock-closed" wire:confirm="¿Cerrar la sesión? No debe tener compromisos abiertos." wire:loading.attr="disabled" wire:target="closeSession">Cerrar sesión</flux:button>
            @endcan
        </x-slot:actions>
    </x-wfm.page-header>

    @if(session('message'))
        <flux:callout color="green" icon="check-circle">{{ session('message') }}</flux:callout>
    @endif
    @if($errors->any())
        <flux:callout color="red" icon="exclamation-circle">{{ $errors->first() }}</flux:callout>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <x-wfm.section title="Nuevo seguimiento de sesión">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2"><flux:textarea wire:model="followUpProgress" label="Avance *" rows="3" /></div>
                    <flux:textarea wire:model="observations" label="Observaciones" rows="2" />
                    <flux:textarea wire:model="evidence" label="Evidencia" rows="2" />
                    <flux:textarea wire:model="nextAction" label="Acción adicional" rows="2" />
                    <flux:input wire:model="followUpAt" type="datetime-local" label="Próximo seguimiento" />
                </div>
                <div class="flex justify-end mt-3">
                    <flux:button wire:click="recordFollowUp" variant="primary" icon="plus" wire:loading.attr="disabled" wire:target="recordFollowUp">Registrar seguimiento</flux:button>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Compromisos">
                <div class="space-y-4">
                    @forelse($session->commitments as $commitment)
                        <div class="p-3 rounded-md bg-slate-50 dark:bg-slate-900 space-y-3" wire:key="{{ $commitment->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium">{{ $commitment->description }}</p>
                                    <p class="text-xs text-slate-500">{{ $commitment->owner?->name }} · vence {{ $commitment->due_date?->format('d/m/Y') }}</p>
                                </div>
                                @if($commitment->isOverdue())
                                    <flux:badge size="sm" color="red">Vencido</flux:badge>
                                @else
                                    <flux:badge size="sm" color="{{ $commitment->status->value === 'completed' ? 'green' : 'slate' }}">{{ $commitment->status->label() }}</flux:badge>
                                @endif
                            </div>

                            <div class="p-2 rounded bg-wfm-surface text-xs space-y-1">
                                @forelse($commitment->progressEntries as $entry)
                                    <p>{{ $entry->progress }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $entry->user?->name }} · {{ $entry->created_at?->format('d/m/Y H:i') }}</p>
                                @empty
                                    <p class="text-slate-400">Sin avances registrados.</p>
                                @endforelse
                            </div>

                            @if($commitment->status->isOpen())
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                                    <flux:select wire:model="commitmentStatus.{{ $commitment->id }}" label="Nuevo estado">
                                        @foreach($statuses as $status)
                                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                        @endforeach
                                    </flux:select>
                                    <div class="md:col-span-2"><flux:input wire:model="commitmentProgress.{{ $commitment->id }}" label="Avance *" /></div>
                                    <flux:input wire:model="commitmentEvidence.{{ $commitment->id }}" label="Evidencia" />
                                </div>
                                <div class="flex justify-end">
                                    <flux:button wire:click="recordCommitmentProgress('{{ $commitment->id }}')" size="sm" icon="plus" wire:loading.attr="disabled">Registrar avance</flux:button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-wfm.empty icon="clipboard-document-check" message="La sesión no tiene compromisos." />
                    @endforelse
                </div>
            </x-wfm.section>
        </div>

        <div class="space-y-4">
            <x-wfm.section title="Sesión">
                <div class="space-y-2 text-xs">
                    <p><span class="text-slate-500">Estado:</span> {{ $session->status->label() }}</p>
                    <p><span class="text-slate-500">Responsable:</span> {{ $session->owner?->name }}</p>
                    <p><span class="text-slate-500">Programada:</span> {{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    <p><span class="text-slate-500">Realizada:</span> {{ $session->completed_at?->format('d/m/Y H:i') ?? '—' }}</p>
                </div>
            </x-wfm.section>

            <x-wfm.section title="Historial de seguimientos">
                @forelse($session->followUps as $followUp)
                    <div class="p-2 rounded bg-wfm-surface mb-2 last:mb-0">
                        <p class="text-xs">{{ $followUp->progress }}</p>
                        <p class="text-[10px] text-slate-400">{{ $followUp->user?->name }} · {{ $followUp->followed_up_at?->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <flux:text size="xs" class="text-slate-400">Sin seguimientos.</flux:text>
                @endforelse
            </x-wfm.section>
        </div>
    </div>
</div>
