@props([
    'value',
    'label',
    'size' => 'sm',
])

{{--
    Metric — DESIGN.md § Data & Metric Displays.
    Tabular numerals in primary UI fonts. No monospace requirement.
--}}

@php
    $sizes = [
        'xs' => 'text-lg',
        'sm' => 'type-kpi-val',
        'md' => 'type-display-kpi',
        'lg' => 'type-display-kpi',
    ];
    $valueSize = $sizes[$size] ?? $sizes['sm'];
@endphp

<div {{ $attributes }}>
    <div class="{{ $valueSize }} tabular-data text-slate-900 dark:text-white">
        {{ $value }}
    </div>
    <div class="type-label-caps mt-1 text-slate-500">{{ $label }}</div>
</div>
