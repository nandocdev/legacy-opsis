<form wire:submit="update" class="space-y-8  mx-auto">
    <flux:card class="space-y-4">
        <div>
            <flux:heading size="md">Información Personal</flux:heading>
        </div>

        <div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:input label="Número de empleado *" wire:model="form.employee_number" placeholder="EMP001" disabled />
                <flux:input label="Nombre de usuario *" wire:model="form.username" placeholder="j.perez" />

                <flux:select label="Usuario *" wire:model="form.user_id" placeholder="Seleccionar usuario">
                    @foreach($selectOptions['users'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input label="Nombre *" wire:model="form.first_name" placeholder="Juan" />
                <flux:input label="Apellido *" wire:model="form.last_name" placeholder="Pérez" />

                <flux:input label="Email *" wire:model="form.email" type="email" placeholder="juan.perez@empresa.com" />

                <flux:input label="Teléfono" wire:model="form.phone" placeholder="+56912345678" />
                <flux:input label="Teléfono móvil" wire:model="form.mobile_phone" placeholder="+56987654321" />

                <flux:input label="Fecha de nacimiento" wire:model="form.birth_date" type="date" />

                <flux:select label="Género" wire:model="form.gender" placeholder="Seleccionar género">
                    <flux:select.option value="M">Masculino</flux:select.option>
                    <flux:select.option value="F">Femenino</flux:select.option>
                    <flux:select.option value="O">Otro</flux:select.option>
                </flux:select>

                <flux:select label="Tipo de sangre" wire:model="form.blood_type" placeholder="Seleccionar tipo">
                    <flux:select.option value="A+">A+</flux:select.option>
                    <flux:select.option value="A-">A-</flux:select.option>
                    <flux:select.option value="B+">B+</flux:select.option>
                    <flux:select.option value="B-">B-</flux:select.option>
                    <flux:select.option value="AB+">AB+</flux:select.option>
                    <flux:select.option value="AB-">AB-</flux:select.option>
                    <flux:select.option value="O+">O+</flux:select.option>
                    <flux:select.option value="O-">O-</flux:select.option>
                </flux:select>
            </div>
        </div>
    </flux:card>

    <flux:card class="space-y-4">
        <div>
            <flux:heading size="md">Dirección</flux:heading>
        </div>

        <div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:select label="Provincia" wire:model.live="province_id" placeholder="Seleccionar provincia">
                    <flux:select.option value="">Seleccionar provincia</flux:select.option>
                    @foreach($selectOptions['provinces'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Distrito" wire:model.live="district_id" placeholder="Seleccionar distrito">
                    <flux:select.option value="">Seleccionar distrito</flux:select.option>
                    @foreach($selectOptions['districts'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Comuna *" wire:model="form.township_id" placeholder="Seleccionar comuna">
                    @foreach($selectOptions['townships'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:textarea label="Dirección" wire:model="form.address" rows="3" placeholder="Dirección completa" />
            </div>
        </div>
    </flux:card>

    <flux:card class="space-y-4">
        <div>
            <flux:heading size="md">Información Laboral</flux:heading>
        </div>

        <div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:select label="Unidad Organizacional" wire:model="form.organizational_unit_id" placeholder="Seleccionar unidad organizacional">
                    @foreach($selectOptions['organizational_units'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Cargo *" wire:model="form.position_id" placeholder="Seleccionar cargo">
                    @foreach($selectOptions['positions'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Estado laboral *" wire:model="form.employment_status_id"
                    placeholder="Seleccionar estado">
                    @foreach($selectOptions['employment_statuses'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select label="Reporta a" wire:model="form.parent_id" placeholder="Seleccionar supervisor">
                    <flux:select.option value="">Sin supervisor</flux:select.option>
                    @foreach($selectOptions['employees'] as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input label="Fecha de contratación *" wire:model="form.hire_date" type="date" />
                @can('salaryEdit', $employee)
                <flux:input label="Salario" wire:model="form.salary" type="number" step="0.01" placeholder="50000.00" />
                @endcan

                <flux:checkbox label="Es gerente" wire:model="form.is_manager" />
                <flux:checkbox label="Activo" wire:model="form.is_active" />
            </div>
        </div>
    </flux:card>

    <flux:card class="space-y-4">
        <div>
            <flux:heading size="md">Equipo</flux:heading>
        </div>

        @if($this->currentTeam)
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-medium">{{ $this->currentTeam->name }}</p>
                    <p class="text-xs text-slate-500">
                        Miembro desde {{ $this->currentTeamMembership?->joined_at?->format('Y-m-d') ?? '—' }}
                    </p>
                </div>

                @can('manageTeamAssignments', \App\Modules\PersonnelModule\Models\Employee::class)
                    <flux:button href="{{ route('employees.teams.manage') }}" variant="ghost" size="sm" wire:navigate>
                        Gestionar equipo
                    </flux:button>
                @endcan
            </div>
            <p class="text-xs text-slate-500">El equipo solo puede cambiarse desde «Gestionar equipo» para conservar el historial.</p>
        @else
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm text-slate-500">Sin equipo asignado.</p>

                @can('manageTeamAssignments', \App\Modules\PersonnelModule\Models\Employee::class)
                    <flux:button href="{{ route('employees.teams.manage') }}" variant="ghost" size="sm" wire:navigate>
                        Gestionar equipo
                    </flux:button>
                @endcan
            </div>
        @endif
    </flux:card>

    <div class="flex justify-end space-x-4">
        <flux:button href="{{ route('employees.show', $employee) }}" variant="ghost" wire:navigate>
            Cancelar
        </flux:button>

        <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
            <span wire:loading.remove>Actualizar Empleado</span>
            <span wire:loading>Actualizando...</span>
        </flux:button>
    </div>
</form>
