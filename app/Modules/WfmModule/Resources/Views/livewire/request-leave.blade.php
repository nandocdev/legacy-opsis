<div class="max-w-2xl mx-auto space-y-8 flex-1 flex flex-col">
    <div>
        @php
            $cuatriMonth = (int) now()->month;
            $cuatriStart = (int) (floor(($cuatriMonth - 1) / 4) * 4 + 1);
            $cuatriLabelStart = now()->startOfYear()->addMonths($cuatriStart - 1);
            $cuatriLabelEnd = $cuatriLabelStart->copy()->addMonths(4)->subDay();
        @endphp
        <flux:heading size="xl">Solicitar Permiso {{ $this->typeLabel() }}</flux:heading>
        @if($form->type === 'cuatrimestral')
            <flux:subheading>Puedes solicitar hasta 8 horas por cuatrimestre (Ene-Abr, May-Ago, Sep-Dic).</flux:subheading>
        @elseif(in_array($form->type, ['vacation', 'vacaciones'], true))
            <flux:subheading>Vacaciones RIP: inicio día hábil 1 o 16, fracciones ≥7 días, aviso ≥30 días.</flux:subheading>
        @else
            <flux:subheading>Permisos y licencias RIP: la validación normativa se aplica al enviar.</flux:subheading>
        @endif
    </div>

    @if($form->type === 'cuatrimestral')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <flux:card class="flex flex-col items-center justify-center p-4 text-center">
                <span class="text-xs text-slate-500 uppercase font-bold mb-1">Saldo Disponible</span>
                <span class="text-3xl font-black text-primary-600">{{ round($availableMinutes / 60, 1) }}h</span>
                <span class="text-[10px] text-slate-400">de 8.0h totales</span>
            </flux:card>

            <flux:card class="flex flex-col items-center justify-center p-4 text-center">
                <span class="text-xs text-slate-500 uppercase font-bold mb-1">Uso en el Cuatrimestre</span>
                <span class="text-3xl font-black text-slate-400">{{ round($usedMinutes / 60, 1) }}h</span>
                <span class="text-[10px] text-slate-400">{{ $cuatriLabelStart->format('M') }} - {{ $cuatriLabelEnd->format('M Y') }}</span>
            </flux:card>
        </div>
    @endif

    <flux:card>
        @if($showConfirmation)
            <flux:callout variant="warning" icon="question-mark-circle" class="mb-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-sm font-medium">{{ $this->confirmationMessage() }}</span>
                    <div class="flex gap-2 shrink-0">
                        <flux:button wire:click="submit" variant="primary">Confirmar</flux:button>
                        <flux:button wire:click="cancelSubmission" variant="subtle">Cancelar</flux:button>
                    </div>
                </div>
            </flux:callout>
        @endif

        <form wire:submit="requestConfirmation" class="space-y-4">
            @php
                $remaining = $this->remainingAfterRequest();
                $exceeds = $form->type === 'cuatrimestral' && $remaining < 0;
            @endphp

            @if($exceeds)
                <flux:callout variant="danger" icon="exclamation-triangle">
                    La solicitud excede el saldo disponible de {{ round($availableMinutes / 60, 1) }} horas. Reduce la duración o elige otra fecha.
                </flux:callout>
            @elseif($errors->has('general'))
                <flux:callout variant="danger">
                    {{ $errors->first('general') }}
                </flux:callout>
            @endif

            <flux:field>
                <flux:label>Tipo de Permiso</flux:label>
                <flux:select wire:model.live="form.type">
                    <flux:select.option value="cuatrimestral">Permiso Cuatrimestral (8h)</flux:select.option>
                    <flux:select.option value="compensatorio">Permiso Compensatorio</flux:select.option>
                    <flux:select.option value="vacaciones">Vacaciones (RIP)</flux:select.option>
                    <flux:select.option value="enfermedad_no_profesional">Enfermedad no profesional</flux:select.option>
                    <flux:select.option value="duelo">Duelo</flux:select.option>
                    <flux:select.option value="matrimonio">Matrimonio</flux:select.option>
                    <flux:select.option value="paternidad">Paternidad</flux:select.option>
                    <flux:select.option value="cita_medica">Cita médica / Citación</flux:select.option>
                    <flux:select.option value="gremial">Permiso gremial</flux:select.option>
                    <flux:select.option value="extraordinaria">Licencia extraordinaria</flux:select.option>
                    <flux:select.option value="estudio">Licencia por estudio / Tesis</flux:select.option>
                </flux:select>
                <flux:error name="form.type" />
            </flux:field>

            <flux:field>
                <flux:label>Fecha del Permiso</flux:label>
                <flux:input type="date" wire:model.live="form.date" />
                <flux:error name="form.date" />
            </flux:field>

            <div class="flex items-center gap-4 py-2">
                <flux:checkbox wire:model.live="form.isFullDay" label="Permiso por jornada completa" />
            </div>

            @if(!$form->isFullDay)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <flux:field>
                        <flux:label>Hora Inicio</flux:label>
                        <flux:input type="time" wire:model="form.startTime" />
                        <flux:error name="form.startTime" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Hora Fin</flux:label>
                        <flux:input type="time" wire:model="form.endTime" />
                        <flux:error name="form.endTime" />
                    </flux:field>
                </div>
            @endif

            <flux:field>
                <flux:label>Motivo</flux:label>
                <flux:textarea wire:model="form.reason" placeholder="Justifica brevemente tu solicitud..." />
                <flux:error name="form.reason" />
            </flux:field>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-4 border-t dark:border-slate-700">
                <flux:button type="submit" variant="primary">Enviar Solicitud</flux:button>
                <flux:button href="{{ route('schedules.my-schedule') }}" wire:navigate variant="subtle">Cancelar</flux:button>
            </div>
        </form>
    </flux:card>

    <flux:callout variant="secondary" class="mt-4">
        <flux:heading>Proceso de Aprobación</flux:heading>
        Esta solicitud será enviada a tu jefe inmediato para su revisión. Una vez aprobada, se reflejará en tu horario.
    </flux:callout>

    @php
        $ripArticles = match ($form->type) {
            'cuatrimestral' => 'Art. 18 — Permiso de jefe hasta 8h cada 4 meses.',
            'compensatorio', 'compensatory' => 'Arts. 96-100 — Tiempo extraordinario y compensatorio.',
            'vacaciones', 'vacation' => 'Arts. 42-44 — Vacaciones: inicio hábil día 1/16, fracciones ≥7 días, aviso ≥30 días.',
            'enfermedad_no_profesional' => 'Arts. 14.1, 16, 55 — Enfermedad no profesional: fondo 1 día/24 trabajados, tope 15/año.',
            'duelo' => 'Art. 14.4-6 — Duelo: 5/3/1 días hábiles según parentesco.',
            'matrimonio' => 'Art. 14.7 — Matrimonio: 5 días hábiles por una vez, aviso 15 días hábiles.',
            'paternidad' => 'Art. 14.8 — Paternidad: 3 días hábiles.',
            'cita_medica' => 'Arts. 17, 20 — Citas médicas y citaciones: constancia al reincorporarse.',
            'gremial' => 'Art. 19 — Permiso gremial: preaviso 5 días hábiles + constancia.',
            'extraordinaria' => 'Art. 65 — Extraordinaria: hasta 30 días, tras agotar vacaciones y compensatorio.',
            'estudio', 'tesis' => 'Arts. 62-63 — Estudio/Tesis: preaviso 30 días; tesis 30 días + título en 6 meses.',
            default => 'Reglamento Interno de Personal CSS (Res. 58,568-2026-J.D.).',
        };
    @endphp
    <flux:callout variant="secondary" class="mt-2">
        <flux:heading>Base normativa</flux:heading>
        {{ $ripArticles }}
    </flux:callout>
</div>
