@props(['featuredNews'])

@php
    $cover = $featuredNews?->getFirstMediaUrl('featured_image')
        ?: asset('img/institutional_wfm_hero.png');
    $category = $featuredNews?->categories->first()->name ?? 'General';
@endphp

<article aria-labelledby="hero-comunicacion-titulo" class="overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="grid md:grid-cols-2">
        <div class="flex flex-col justify-center gap-3 p-5 sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded bg-sky-700 px-2 py-1 text-[10px] font-bold uppercase tracking-[0.08em] text-white">
                    <flux:icon name="megaphone" class="size-3.5" />
                    Comunicación oficial
                </span>
                @if($featuredNews)
                    <span class="type-label-caps text-slate-500">{{ $category }}</span>
                @endif
            </div>

            @if($featuredNews)
                <h2 id="hero-comunicacion-titulo" class="text-xl font-bold leading-tight tracking-tight text-slate-900 dark:text-white sm:text-2xl" style="font-family: var(--font-display)">
                    {{ $featuredNews->title }}
                </h2>
                <p class="type-body-base line-clamp-3 text-slate-600 dark:text-slate-400">
                    {{ $featuredNews->excerpt ?: str($featuredNews->content)->limit(160) }}
                </p>
                <p class="type-body-dense text-slate-500">
                    {{ $featuredNews->published_at?->translatedFormat('d \\d\\e F, Y') }}
                    <span aria-hidden="true"> · </span>
                    {{ $featuredNews->author?->name ?? 'Equipo de Comunicaciones' }}
                </p>
                <div class="pt-1">
                    <flux:button wire:click="viewNews({{ $featuredNews->id }})" variant="primary" size="sm" icon-trailing="arrow-right">
                        Leer más
                    </flux:button>
                </div>
            @else
                <h2 id="hero-comunicacion-titulo" class="text-xl font-bold leading-tight tracking-tight text-slate-900 dark:text-white sm:text-2xl" style="font-family: var(--font-display)">
                    Portal de nuestra comunidad operativa
                </h2>
                <p class="type-body-base text-slate-600 dark:text-slate-400">
                    Noticias internas, reconocimientos, avisos y accesos a las herramientas que usas cada día.
                </p>
            @endif
        </div>

        <div class="relative min-h-52 bg-slate-100 dark:bg-slate-800 md:min-h-full">
            <img
                src="{{ $cover }}"
                alt="{{ $featuredNews ? $featuredNews->title : 'Comunidad operativa OPSIS' }}"
                class="absolute inset-0 h-full w-full object-cover"
                loading="eager"
                onerror="this.onerror=null;this.src='{{ asset('img/news-placeholder.png') }}'" />
            <div class="absolute inset-0 bg-slate-900/10" aria-hidden="true"></div>
        </div>
    </div>
</article>
