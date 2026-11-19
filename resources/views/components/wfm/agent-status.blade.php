@props([
    'status',
    'label' => null,
    'pulse' => false,
    'size' => 'sm',
])

{{--
    Operational-state indicator — DESIGN.md § Colors (Operational State).
    Active #0284c7 · Available #10b981 · Break #f59e0b · Offline #64748b · Exception #f43f5e.
    Operational ≠ compliance: do NOT encode adherence here. Use <x-wfm.adherence-badge> separately.
    Always dot + text (+ icon context). Never color-only.
--}}

@php
    $states = [
        'active'    => ['dot' => 'dot-wfm-active',    'badge' => 'badge-wfm-activo',       'label' => 'En llamada',   'icon' => 'phone'],
        'available' => ['dot' => 'dot-wfm-available', 'badge' => 'badge-wfm-adherente',    'label' => 'Disponible',   'icon' => 'check-circle'],
        'break'     => ['dot' => 'dot-wfm-break',     'badge' => 'badge-wfm-pausa',        'label' => 'En pausa',     'icon' => 'pause-circle'],
        'offline'   => ['dot' => 'dot-wfm-offline',   'badge' => 'badge-wfm-desconectado', 'label' => 'Desconectado', 'icon' => 'x-circle'],
        'exception' => ['dot' => 'dot-wfm-exception', 'badge' => 'badge-wfm-critical',     'label' => 'Excepción',    'icon' => 'exclamation-triangle'],
        // Aliases operativos habituales → dimensión operacional
        'busy'      => ['dot' => 'dot-wfm-active',    'badge' => 'badge-wfm-activo',       'label' => 'En llamada',   'icon' => 'phone'],
        'lunch'     => ['dot' => 'dot-wfm-break',     'badge' => 'badge-wfm-pausa',        'label' => 'Almuerzo',     'icon' => 'cake'],
        'meeting'   => ['dot' => 'dot-wfm-active',    'badge' => 'badge-wfm-info',         'label' => 'Reunión',      'icon' => 'users'],
        'training'  => ['dot' => 'dot-wfm-active',    'badge' => 'badge-wfm-info',         'label' => 'Capacitación', 'icon' => 'academic-cap'],
        'wrapup'    => ['dot' => 'dot-wfm-break',     'badge' => 'badge-wfm-pausa',        'label' => 'Post-llamada', 'icon' => 'document-text'],
    ];
    $s = $states[$status] ?? ['dot' => 'dot-wfm-offline', 'badge' => 'badge-wfm-neutral', 'label' => $label ?? $status, 'icon' => 'question-mark-circle'];
    $displayLabel = $label ?? $s['label'];
    $sizeClass = $size === 'xs' ? 'text-[11px]' : 'text-xs';
@endphp

<span {{ $attributes->merge(['class' => $s['badge'], 'role' => 'status']) }}>
    @if($pulse)
        <span class="live-pulse" aria-hidden="true">
            <span class="live-pulse-dot"></span>
            <span class="live-pulse-ring"></span>
        </span>
    @else
        <span class="{{ $s['dot'] }}" aria-hidden="true"></span>
    @endif
    <span class="{{ $sizeClass }}">{{ $displayLabel }}</span>
    {{ $slot ?? '' }}
</span>
