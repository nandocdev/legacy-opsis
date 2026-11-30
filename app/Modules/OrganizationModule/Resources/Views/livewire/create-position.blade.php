<div class="space-y-4">
    <x-wfm.page-header title="Crear Posición" description="Registra un nuevo cargo dentro de la estructura organizacional.">
        <x-slot:actions>
            <flux:button href="{{ route('organization.positions.index') }}" variant="ghost" size="sm" icon="arrow-left" wire:navigate>
                Volver
            </flux:button>
        </x-slot:actions>
    </x-wfm.page-header>

    <div class="max-w-3xl">
        <x-wfm.section title="Datos de la Posición">
            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <flux:field>
                        <flux:input wire:model="form.name" label="Nombre *" placeholder="Ingresa el nombre de la posición" required />
                        <flux:error name="form.name" />
                    </flux:field>

                    <flux:field>
                        <flux:input wire:model="form.position_code" label="Código de Posición *" placeholder="Ej. OP-001" required />
                        <flux:error name="form.position_code" />
                    </flux:field>

                    <flux:field>
                        <flux:select wire:model="form.organizational_unit_id" label="Unidad Organizacional *" required>
                            <option value="">Selecciona una unidad organizacional</option>
                            @foreach($this->organizationalUnits as $unit)
                                <option value="{{ $unit->id }}">
                                    {{ $unit->name }} ({{ $unit->code }})
                                </option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.organizational_unit_id" />
                    </flux:field>

                    <flux:field>
                        <flux:input wire:model="form.salary" label="Salario" placeholder="Ej. 1500.00" type="number" step="0.01" min="0" />
                        <flux:error name="form.salary" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:textarea wire:model="form.description" label="Descripción"
                        placeholder="Describe las responsabilidades de la posición" rows="4" />
                    <flux:error name="form.description" />
                </flux:field>

                <flux:field>
                    <flux:checkbox wire:model="form.is_active" label="Posición activa" />
                    <flux:error name="form.is_active" />
                </flux:field>

                <div class="flex justify-end gap-2 border-t border-wfm-hairline pt-4">
                    <flux:button href="{{ route('organization.positions.index') }}" variant="ghost" size="sm" wire:navigate>
                        Cancelar
                    </flux:button>
                    <flux:button type="submit" variant="primary" size="sm">
                        Crear Posición
                    </flux:button>
                </div>
            </form>
        </x-wfm.section>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('livewire:init', () => {
                Livewire.on('positionCreated', (event) => {
                    window.location.href = '{{ route("organization.positions.index") }}';
                });
            });
        </script>
    @endpush
</div>
