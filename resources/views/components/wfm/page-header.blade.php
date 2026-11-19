@props([
    'title',
    'description' => null,
    'search' => false,
    'searchPlaceholder' => 'Buscar...',
    'searchWire' => null,
    'divider' => true,
    'tour' => null,
    'tourAuto' => false,
])

{{--
    Page header — DESIGN.md § Typography + Layout.
    Hanken headline · Work Sans description · 1px hairline divider.
--}}

<div @if($tourAuto && $tour) data-tour-auto="{{ $tour }}" @endif {{ $attributes->merge(['class' => '-mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-3 bg-white'.($divider ? ' border-b border-wfm-hairline' : '').' -mt-4 sm:-mt-6 lg:-mt-8']) }}>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 flex-1">
            <h1 class="type-headline-lg truncate text-slate-900">{{ $title }}</h1>
            @if($description)
                <p class="type-body-dense mt-0.5 text-slate-500">{{ $description }}</p>
            @endif
        </div>

        @if($search || isset($actions) || $tour)
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:flex-nowrap sm:shrink-0">
                @if($tour)
                    <x-wfm.tour-button :tour="$tour" />
                @endif
                @if($search)
                    <div class="relative w-full sm:w-64">
                        <flux:icon.magnifying-glass class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                        <input type="search"
                            @if($searchWire) wire:model.live.debounce.300ms="{{ $searchWire }}" @endif
                            placeholder="{{ $searchPlaceholder }}"
                            class="input-wfm pl-8" />
                    </div>
                @endif

                @if(isset($actions))
                    <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if(($filters ?? false) || !empty(trim((string) ($slot ?? ''))))
        <div class="mt-3 flex flex-wrap items-center gap-2">
            {{ $filters ?? '' }}
            {{ $slot }}
        </div>
    @endif
</div>
