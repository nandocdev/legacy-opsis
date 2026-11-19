@props([
    'level' => 'info',
    'title' => null,
    'context' => null,
    'timestamp' => null,
    'scope' => null,
])

{{--
    Operational alert — DESIGN.md § Operational Alerts.
    levels: info | warning | critical | success.
    Structure: STATUS / title / context / timestamp-scope / [view action].
    Critical is prominent without covering the UI.
--}}

@php
    $levels = [
        'info'     => ['wrap' => 'op-alert-info',     'badge' => 'badge-wfm-activo',       'status' => 'Info',     'icon' => 'information-circle'],
        'warning'  => ['wrap' => 'op-alert-warning',  'badge' => 'badge-wfm-pausa',        'status' => 'Alerta',   'icon' => 'exclamation-triangle'],
        'critical' => ['wrap' => 'op-alert-critical', 'badge' => 'badge-wfm-critical',    'status' => 'Crítica',  'icon' => 'exclamation-circle'],
        'success'  => ['wrap' => 'op-alert-success',  'badge' => 'badge-wfm-adherente',    'status' => 'OK',       'icon' => 'check-circle'],
    ];
    $s = $levels[$level] ?? $levels['info'];
@endphp

<div {{ $attributes->merge(['class' => "op-alert-wfm {$s['wrap']}", 'role' => $level === 'critical' ? 'alert' : 'status']) }}>
    <flux:icon :name="$s['icon']" class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-500" aria-hidden="true" />
    <div class="min-w-0 flex-1">
        <p class="type-label-caps text-slate-500">{{ $s['status'] }}</p>
        @if($title)
            <p class="type-body-dense mt-0.5 text-slate-900">{{ $title }}</p>
        @endif
        @if($context)
            <p class="mt-0.5 text-xs text-slate-600">{{ $context }}</p>
        @endif
        @if($timestamp || $scope)
            <p class="mt-1 text-[11px] text-slate-500 tabular-data">
                {{ $timestamp ?? '' }}@if($timestamp && $scope) · @endif{{ $scope ?? '' }}
            </p>
        @endif
        {{ $slot }}
    </div>
    @if(isset($action))
        <div class="flex-shrink-0">{{ $action }}</div>
    @endif
</div>
