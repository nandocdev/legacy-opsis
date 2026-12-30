<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Novedades de OPSIS</flux:heading>
            <flux:text class="text-sm text-slate-600 dark:text-slate-400">
                Historial de actualizaciones, nuevas funcionalidades y mejoras publicadas.
            </flux:text>
        </div>

        @can('admin.system')
            <flux:button size="sm" variant="ghost" :href="route('admin.releases')" wire:navigate>
                Gestionar novedades
            </flux:button>
        @endcan
    </div>

    @if($releases->isEmpty())
        <div class="rounded-md bg-white p-8 text-center shadow-sm dark:bg-slate-900">
            <flux:text class="text-sm text-slate-500 dark:text-slate-400">
                Aún no hay novedades publicadas.
            </flux:text>
        </div>
    @else
        <div class="space-y-4">
            @foreach($releases as $release)
                <article class="rounded-md bg-white p-5 shadow-sm dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:badge size="sm" color="blue">{{ $release->version }}</flux:badge>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                                {{ $release->title }}
                            </h2>
                        </div>
                        @if($release->published_at)
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $release->published_at->translatedFormat('d F Y') }}
                            </span>
                        @endif
                    </div>

                    @if($release->summary)
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                            {{ $release->summary }}
                        </p>
                    @endif

                    <div class="mt-4 space-y-3">
                        @foreach($release->groupedChanges(false) as $typeValue => $items)
                            @php($typeEnum = \App\Modules\ReleaseModule\Enums\ReleaseChangeType::from($typeValue))
                            <div class="space-y-1.5">
                                <flux:badge size="sm" :color="$typeEnum->badgeColor()">
                                    {{ $typeEnum->label() }}
                                </flux:badge>
                                <ul class="list-disc space-y-1 pl-5 text-sm text-slate-700 dark:text-slate-300">
                                    @foreach($items as $item)
                                        <li>
                                            <span class="font-medium">{{ $item['title'] }}</span>
                                            @if(!empty($item['description']))
                                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                                    — {{ $item['description'] }}
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>

        <div>
            {{ $releases->links() }}
        </div>
    @endif
</div>
