@props([
    'value',
    'target' => 90,
    'size' => 'sm',
])

{{--
    Compliance / adherence badge — DESIGN.md § Status Badges + § Operational State vs Compliance State.
    Compliance ≠ operational state: never conflate. Pair color + text + icon.
    Adherente #ecfdf5/#047857/#a7f3d0 · No Adherente #fff1f2/#be123c/#fecdd3
    Warning #fffbeb/#b45309/#fde68a · Unknown #f1f5f9/#475569/#cbd5e1
    h:20px · pad 2px 8px · 11px/600 · radius 3px.
--}}

@php
    $pct = (float) $value;
    if ($pct >= $target) {
        $class = 'badge-wfm-adherente';
        $symbol = '●';
        $sr = 'Adherente';
    } elseif ($pct >= $target - 10) {
        $class = 'badge-wfm-pausa';
        $symbol = '▲';
        $sr = 'Advertencia de adherencia';
    } else {
        $class = 'badge-wfm-no-adherente';
        $symbol = '▼';
        $sr = 'No adherente';
    }
@endphp

<span {{ $attributes->merge(['class' => $class, 'role' => 'status']) }}>
    <span aria-hidden="true">{{ $symbol }}</span>
    <span>{{ number_format($pct, 1) }}%</span>
    <span class="sr-only">{{ $sr }}</span>
</span>
