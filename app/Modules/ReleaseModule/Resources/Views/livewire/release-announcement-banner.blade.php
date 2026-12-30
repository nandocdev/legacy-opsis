<div>
    @if($release)
        @php($counts = $release->visibleChangeCounts())
        <div
            class="mb-4 flex flex-col gap-3 rounded-md border border-slate-200 bg-white px-4 py-3 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-900"
            role="region"
            aria-label="Nueva actualización disponible"
        >
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:badge size="sm" color="blue">Nueva actualización</flux:badge>
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                        {{ $release->version }}
                    </span>
                    @if($release->published_at)
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $release->published_at->translatedFormat('d M Y') }}
                        </span>
                    @endif
                </div>

                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                    {{ $release->title }}
                </h2>

                @if($release->summary)
                    <p class="max-w-3xl text-xs text-slate-600 dark:text-slate-400">
                        {{ $release->summary }}
                    </p>
                @endif

                @if(!empty($counts))
                    <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-slate-600 dark:text-slate-400">
                        @foreach($counts as $typeValue => $count)
                            @php($typeEnum = \App\Modules\ReleaseModule\Enums\ReleaseChangeType::from($typeValue))
                            <span class="inline-flex items-center gap-1 font-medium">
                                <span class="text-slate-900 dark:text-slate-100">{{ $count }}</span>
                                {{ $typeEnum->pluralLabel($count) }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <flux:button size="sm" variant="primary" wire:click="openModal">
                    Descubre las novedades
                </flux:button>
                <flux:button size="sm" variant="ghost" wire:click="dismiss" aria-label="Descartar aviso">
                    Cerrar
                </flux:button>
            </div>
        </div>

        <flux:modal wire:model.self="showModal" class="max-w-2xl">
            <div class="space-y-5">
                <div class="space-y-1 border-b border-slate-200 pb-4 dark:border-slate-700">
                    <div class="flex items-center gap-2">
                        <flux:badge size="sm" color="blue">Release Notes</flux:badge>
                        @if($release->published_at)
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $release->published_at->translatedFormat('d F Y') }}
                            </span>
                        @endif
                    </div>

                    <flux:heading size="lg">Novedades de OPSIS</flux:heading>
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        Actualización {{ $release->version }} — {{ $release->title }}
                    </p>

                    @if($release->summary)
                        <flux:text class="text-xs text-slate-600 dark:text-slate-400">
                            {{ $release->summary }}
                        </flux:text>
                    @endif
                </div>

                <div class="max-h-[55vh] space-y-4 overflow-y-auto pr-1">
                    @foreach($release->groupedChanges(false) as $typeValue => $items)
                        @php($typeEnum = \App\Modules\ReleaseModule\Enums\ReleaseChangeType::from($typeValue))
                        <section class="space-y-2">
                            <div class="flex items-center gap-2">
                                <flux:badge size="sm" :color="$typeEnum->badgeColor()">
                                    {{ $typeEnum->label() }}
                                </flux:badge>
                            </div>

                            <ul class="space-y-1.5 pl-1">
                                @foreach($items as $item)
                                    <li class="rounded-md border border-slate-100 bg-slate-50 px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-800/50">
                                        <div class="font-medium text-slate-900 dark:text-slate-100">
                                            {{ $item['title'] }}
                                        </div>
                                        @if(!empty($item['description']))
                                            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                                                {{ $item['description'] }}
                                            </p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
                    <a
                        href="{{ route('releases.history') }}"
                        wire:navigate
                        class="text-xs font-medium text-slate-600 underline-offset-2 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-slate-200"
                    >
                        Ver historial de novedades
                    </a>

                    <flux:button variant="primary" wire:click="dismiss">
                        Entendido, continuar
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
