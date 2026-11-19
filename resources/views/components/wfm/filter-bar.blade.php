@props([
    'label' => 'Filtrar por',
    'clear' => false,
    'clearWire' => null,
])

{{--
    Filter bar — DESIGN.md § Inputs & Filters.
    Visible on desktop for central workflows; drawer on mobile.
    date-range · search · select · multi-select · status · queue/team · reset.
--}}

<div {{ $attributes->merge(['class' => 'filter-bar-wfm']) }}>
    <span class="type-label-caps flex-shrink-0 text-slate-500">{{ $label }}</span>

    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
        {{ $slot }}
    </div>

    @if($clear && $clearWire)
        <button type="button" wire:click="{{ $clearWire }}"
            class="btn-wfm-ghost flex-shrink-0" style="min-height:28px">
            Limpiar
        </button>
    @endif
</div>
