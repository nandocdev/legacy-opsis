<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Gestión de Novedades</flux:heading>
            <flux:text class="text-sm text-slate-600 dark:text-slate-400">
                Revisa, edita y aprueba las novedades generadas automáticamente desde GitHub Actions antes de publicarlas.
            </flux:text>
        </div>

        <div class="w-full sm:w-52">
            <flux:select wire:model.live="statusFilter" placeholder="Todos los estados">
                <flux:select.option value="">Todos los estados</flux:select.option>
                @foreach($statuses as $status)
                    <flux:select.option :value="$status->value">{{ $status->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="overflow-x-auto rounded-md bg-white shadow-sm dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">
                <tr>
                    <th class="px-4 py-2.5">Versión</th>
                    <th class="px-4 py-2.5">Título</th>
                    <th class="px-4 py-2.5">Cambios</th>
                    <th class="px-4 py-2.5">Estado</th>
                    <th class="px-4 py-2.5">Commit</th>
                    <th class="px-4 py-2.5">Publicación</th>
                    <th class="px-4 py-2.5 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($releases as $release)
                    <tr class="h-11 hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="whitespace-nowrap px-4 py-2 font-semibold text-slate-900 dark:text-slate-100">
                            {{ $release->version }}
                        </td>
                        <td class="max-w-xs truncate px-4 py-2 text-slate-700 dark:text-slate-300">
                            {{ $release->title }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2 text-slate-600 dark:text-slate-400">
                            {{ count($release->changes ?? []) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2">
                            <flux:badge size="sm" :color="$release->status->badgeColor()">
                                {{ $release->status->label() }}
                            </flux:badge>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2 font-mono text-[11px] text-slate-500">
                            {{ substr($release->commit_sha, 0, 7) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2 text-slate-500 dark:text-slate-400">
                            {{ $release->published_at?->format('d/m/Y H:i') ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2 text-right">
                            <div class="inline-flex items-center gap-1">
                                <flux:button size="xs" variant="ghost" wire:click="edit({{ $release->id }})">
                                    Editar
                                </flux:button>
                                @if($release->status->value === 'draft')
                                    <flux:button
                                        size="xs"
                                        variant="primary"
                                        wire:click="publish({{ $release->id }})"
                                    >
                                        Publicar
                                    </flux:button>
                                @elseif($release->status->value === 'published')
                                    <flux:button
                                        size="xs"
                                        variant="ghost"
                                        wire:click="archive({{ $release->id }})"
                                    >
                                        Archivar
                                    </flux:button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                            No hay registros de novedades para el filtro seleccionado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $releases->links() }}
    </div>

    <flux:modal wire:model.self="showEditModal" class="max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">Editar novedad</flux:heading>

            <flux:input wire:model="form.version" label="Versión" required />
            <flux:input wire:model="form.title" label="Título" required />
            <flux:textarea wire:model="form.summary" label="Resumen" rows="3" />

            <div class="flex justify-end gap-2 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showEditModal', false)">
                    Cancelar
                </flux:button>
                <flux:button type="submit" variant="primary">
                    Guardar cambios
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
