@props([
    'alerts' => [],
    'title' => 'Alertas',
    'empty' => 'Sin alertas activas',
])

{{--
    Alert list — DESIGN.md § Operational Alerts. Info/Warning/Critical/Success.
    Critical prominent without covering UI. Timestamp + scope + view action.
--}}

<div {{ $attributes->merge(['class' => 'rounded-md border border-wfm-hairline bg-white']) }} style="border-radius:6px">
    @if($title)
        <div class="flex items-center justify-between border-b border-wfm-hairline px-3.5 py-2.5">
            <h3 class="type-headline-md flex items-center gap-2 text-slate-900">
                <flux:icon.exclamation-triangle class="h-4 w-4 text-wfm-warning" />
                {{ $title }}
                @if(count($alerts) > 0)
                    <span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-rose-50 px-1.5 text-[10px] font-bold text-rose-700">
                        {{ count($alerts) }}
                    </span>
                @endif
            </h3>
            {{ $actions ?? '' }}
        </div>
    @endif

    <div class="divide-y divide-wfm-hairline">
        @forelse($alerts as $alert)
            @php
                $level = $alert['level'] ?? 'info';
                $styles = [
                    'critical' => ['bg' => 'bg-rose-50/50', 'dot' => 'bg-wfm-exception', 'text' => 'text-rose-700'],
                    'warning'  => ['bg' => 'bg-amber-50/50', 'dot' => 'bg-wfm-break', 'text' => 'text-amber-700'],
                    'info'     => ['bg' => 'bg-sky-50/50', 'dot' => 'bg-wfm-active', 'text' => 'text-sky-700'],
                    'success'  => ['bg' => 'bg-emerald-50/50', 'dot' => 'bg-wfm-available', 'text' => 'text-emerald-700'],
                ];
                $s = $styles[$level] ?? $styles['info'];
            @endphp
            <div class="{{ $s['bg'] }} flex items-start gap-2.5 px-3.5 py-2.5">
                <span class="mt-1 h-2 w-2 flex-shrink-0 rounded-full {{ $s['dot'] }}" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <p class="type-body-dense {{ $s['text'] }}">{{ $alert['message'] ?? $alert }}</p>
                    @if(isset($alert['time']))
                        <p class="mt-0.5 text-[11px] tabular-data text-slate-500">{{ $alert['time'] }}</p>
                    @endif
                </div>
                @if(isset($alert['action']))
                    <button type="button" class="flex-shrink-0 text-[11px] font-semibold text-slate-600 hover:text-slate-900" {{ isset($alert['actionWire']) ? "wire:click=\"{$alert['actionWire']}\"" : '' }}>
                        {{ $alert['action'] }}
                    </button>
                @endif
            </div>
        @empty
            <div class="px-3 py-6 text-center">
                <flux:icon.check-circle class="mx-auto mb-1 h-4 w-4 text-emerald-500" />
                <p class="type-body-dense text-slate-500">{{ $empty }}</p>
            </div>
        @endforelse
    </div>

    {{ $slot ?? '' }}
</div>
