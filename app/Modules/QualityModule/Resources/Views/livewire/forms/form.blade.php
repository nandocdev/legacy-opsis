<div class="space-y-6">
    <x-wfm.page-header :title="$record ? 'Editar Formulario' : 'Nuevo Formulario'" description="Metadatos del instrumento. La estructura se edita en el builder versionado.">
        <x-slot:actions>
            <flux:button href="{{ route('quality.forms.index') }}" variant="ghost" icon="arrow-left" wire:navigate>Volver</flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    <flux:card class="max-w-3xl">
        <form wire:submit="submit" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:input wire:model="form.name" label="Nombre *" maxlength="255" />
                <flux:input wire:model="form.code" label="Código *" maxlength="50" :disabled="$record !== null" description="Identificador estable del instrumento." />
            </div>

            <flux:textarea wire:model="form.description" label="Descripción" rows="3" maxlength="2000" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:select wire:model="form.channel_id" label="Canal" placeholder="Sin canal específico">
                    <option value="">Sin canal específico</option>
                    @foreach($channels as $channel)
                        <option value="{{ $channel->id }}">{{ $channel->name }}</option>
                    @endforeach
                </flux:select>
                <div class="flex items-end">
                    <flux:switch wire:model="form.is_active" label="Formulario activo" />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-wfm-surface-border">
                <flux:button href="{{ route('quality.forms.index') }}" variant="subtle" wire:navigate>Cancelar</flux:button>
                <flux:button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="submit">{{ $record ? 'Guardar cambios' : 'Crear y continuar' }}</flux:button>
            </div>
        </form>
    </flux:card>
</div>
