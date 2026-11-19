@props([
    'dimension' => 'operational',
    'state' => 'available',
    'label' => null,
])

{{--
    Dual-dimension status badge — DESIGN.md § Operational State vs Compliance State.
    dimension="operational": available | active | break | offline | exception
    dimension="compliance": adherent | warning | non-adherent | unknown
    Never merge both dimensions into one badge — render two independent badges.
--}}

@php
    $operational = [
        'available' => ['class' => 'badge-wfm-adherente',    'symbol' => '●', 'default' => 'Disponible'],
        'active'    => ['class' => 'badge-wfm-activo',       'symbol' => '●', 'default' => 'En llamada'],
        'break'     => ['class' => 'badge-wfm-pausa',        'symbol' => '◐', 'default' => 'En pausa'],
        'offline'   => ['class' => 'badge-wfm-desconectado', 'symbol' => '○', 'default' => 'Desconectado'],
        'exception' => ['class' => 'badge-wfm-critical',     'symbol' => '◆', 'default' => 'Excepción'],
    ];
    $compliance = [
        'adherent'     => ['class' => 'badge-wfm-adherente',    'symbol' => '●', 'default' => 'Adherente'],
        'warning'      => ['class' => 'badge-wfm-pausa',        'symbol' => '▲', 'default' => 'Advertencia'],
        'non-adherent' => ['class' => 'badge-wfm-no-adherente', 'symbol' => '▼', 'default' => 'No adherente'],
        'unknown'      => ['class' => 'badge-wfm-desconectado', 'symbol' => '?', 'default' => 'Sin evaluar'],
    ];
    $map = $dimension === 'compliance' ? $compliance : $operational;
    $s = $map[$state] ?? ['class' => 'badge-wfm-neutral', 'symbol' => '•', 'default' => $state];
    $text = $label ?? $s['default'];
@endphp

<span {{ $attributes->merge(['class' => $s['class'], 'role' => 'status', 'aria-label' => ($dimension === 'compliance' ? 'Cumplimiento: ' : 'Estado operativo: ') . $text]) }}>
    <span aria-hidden="true">{{ $s['symbol'] }}</span>
    <span>{{ $text }}</span>
</span>
