@props([
    'value',
    'label',
    'comparison' => null,
    'trend' => null,
    'trendDirection' => null,
    'target' => null,
    'color' => 'default',
    'icon' => null,
    'link' => null,
])

{{--
    KPI card — DESIGN.md § KPI Cards.
    bg #fff · 1px #e2e8f0 · 6px · pad 12px 14px.
    Label caps (Hanken 10px) · value 24px/700 tabular · 2px inset accent.
    Accent is supplementary — always pair with text/trend context.
--}}

@php
    $accents = [
        'default' => '',
        'success' => 'kpi-card-accent-healthy',
        'warning' => 'kpi-card-accent-warning',
        'danger' => 'kpi-card-accent-critical',
        'info' => 'kpi-card-accent-live',
    ];
    $accent = $accents[$color] ?? $accents['default'];
@endphp

<div class="kpi-card-wfm {{ $accent }} @if($link) cursor-pointer hover:shadow-md transition-shadow @endif"
    @if($link) onclick="window.location='{{ $link }}'" @endif>

    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="type-kpi-val truncate text-slate-900 dark:text-white">{{ $value }}</div>
            <div class="type-label-caps mt-1 truncate text-slate-500 dark:text-slate-400">{{ $label }}</div>

            @if($comparison || $trend)
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    @if($trend && $trendDirection)
                        @if($trendDirection === 'up')
                            <span class="kpi-trend-up text-[11px]">▲ {{ $trend }}</span>
                        @elseif($trendDirection === 'down')
                            <span class="kpi-trend-down text-[11px]">▼ {{ $trend }}</span>
                        @else
                            <span class="text-[11px] text-slate-500">— {{ $trend }}</span>
                        @endif
                    @endif
                    @if($comparison)
                        <span class="type-body-dense truncate text-slate-500">{{ $comparison }}</span>
                    @endif
                </div>
            @endif

            @if($target)
                <div class="type-body-dense mt-0.5 text-slate-500">Meta: {{ $target }}</div>
            @endif
        </div>

        @if($icon)
            <div class="flex-shrink-0 rounded bg-slate-100 p-1.5 text-slate-500 dark:bg-slate-800 dark:text-slate-300" style="border-radius:4px">
                <flux:icon :name="$icon" class="h-4 w-4" />
            </div>
        @endif
    </div>

    {{ $slot ?? '' }}
</div>
