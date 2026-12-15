@props(['quickLinks' => [], 'importantNotices'])

{{-- Accesos rápidos: panel oscuro institucional --}}
<section aria-labelledby="accesos-rapidos-titulo" class="overflow-hidden rounded-md bg-slate-900 text-white">
    <div class="p-4 pb-2">
        <h2 id="accesos-rapidos-titulo" class="text-[15px] font-bold" style="font-family: var(--font-display)">Accesos Rápidos</h2>
        <p class="text-xs text-slate-400">Herramientas esenciales de operación.</p>
    </div>
    <div class="grid grid-cols-2 gap-2 p-4 pt-2">
        @forelse($quickLinks as $link)
            <a
                href="{{ $link['url'] }}"
                wire:navigate
                class="flex flex-col items-center gap-2 rounded bg-white/5 px-2 py-4 text-center transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-sky-400">
                <span class="flex size-9 items-center justify-center rounded bg-sky-600/20 text-sky-300">
                    <flux:icon name="{{ $link['icon'] }}" class="size-5" />
                </span>
                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-200">{{ $link['label'] }}</span>
            </a>
        @empty
            <p class="col-span-2 py-4 text-center text-xs text-slate-400">Sin accesos disponibles para tu perfil.</p>
        @endforelse
    </div>
</section>

{{-- Avisos importantes: reutiliza comunicaciones publicadas --}}
<section aria-labelledby="avisos-titulo" class="overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="border-b border-slate-100 p-4 pb-3 dark:border-slate-800">
        <h2 id="avisos-titulo" class="text-[15px] font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Avisos Importantes</h2>
        <p class="text-xs text-slate-500">Comunicaciones prioritarias recientes.</p>
    </div>
    <ul class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($importantNotices as $notice)
            <li>
                <button wire:click="viewNews({{ $notice->id }})" class="flex w-full items-start gap-3 p-4 text-left transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/60">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $loop->first ? 'bg-amber-500' : 'bg-sky-600' }}" aria-hidden="true"></span>
                    <span class="min-w-0 flex-1">
                        <span class="line-clamp-1 block text-sm font-semibold text-slate-900 dark:text-white">{{ $notice->title }}</span>
                        <span class="line-clamp-2 mt-0.5 block text-[13px] leading-snug text-slate-600 dark:text-slate-400">{{ $notice->excerpt ?: str($notice->content)->limit(90) }}</span>
                        <span class="mt-1 block text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $notice->published_at?->translatedFormat('d M, Y') }}</span>
                    </span>
                </button>
            </li>
        @empty
            <li class="p-4">
                <x-wfm.empty icon="megaphone" message="Sin avisos importantes" description="Las comunicaciones prioritarias aparecerán aquí." />
            </li>
        @endforelse
    </ul>
</section>
