@props([
    'seconds' => null,
])

{{-- AHT en minutos:segundos sin desbordamiento de horas. --}}
{{ $seconds === null ? '—' : sprintf('%02d:%02d', intdiv((int) $seconds, 60), (int) $seconds % 60) }}
