@props([
    'headers' => [],
    'rows' => [],
    'paginate' => null,
    'striped' => false,
    'hover' => true,
    'compact' => false,
    'empty' => 'Sin datos disponibles',
    'loading' => false,
    'custom' => false,
    'sticky' => false,
])

{{--
    Data table — DESIGN.md § Data Tables.
    Wrap 1px/4px · th 32px #f8fafc Hanken caps · td 34px 12px Work Sans.
    Numeric cells right-aligned tabular. Sticky header for long tables.
    States: default / hover / selected / loading / empty / error.
--}}

@php
    if (! is_null($paginate)) {
        $rows = $paginate->items();
    }
@endphp

<div {{ $attributes->merge(['class' => 'table-wfm-wrap']) }}>
    <div class="touch-scroll overflow-x-auto">
        <table class="w-full border-collapse">
            @if(count($headers) > 0)
                <thead class="{{ $sticky ? 'sticky top-0 z-10' : '' }}">
                    <tr>
                        @foreach($headers as $header)
                            @php
                                $numeric = is_array($header) && ($header['numeric'] ?? false);
                            @endphp
                            <th scope="col" class="table-wfm-head-cell {{ $numeric ? 'text-right' : 'text-left' }}">
                                @if(is_array($header))
                                    {{ $header['label'] }}
                                @else
                                    {{ $header }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif

            @if($custom)
                {{ $slot }}
            @elseif($slot->isNotEmpty())
                <tbody class="divide-y divide-wfm-hairline bg-white">
                    {{ $slot }}
                </tbody>
            @else
                <tbody class="divide-y divide-wfm-hairline bg-white">
                    @if($loading)
                        <tr>
                            <td colspan="{{ count($headers) ?: 1 }}" class="p-3 text-center">
                                <div class="flex items-center justify-center gap-2 text-xs text-slate-500">
                                    <flux:icon.arrow-path class="h-4 w-4 motion-safe:animate-spin" aria-hidden="true" />
                                    Cargando…
                                </div>
                            </td>
                        </tr>
                    @elseif(count($rows) === 0)
                        <tr>
                            <td colspan="{{ count($headers) ?: 1 }}">
                                <x-wfm.empty :message="$empty" />
                            </td>
                        </tr>
                    @else
                        @foreach($rows as $index => $row)
                            <tr class="{{ $striped && $index % 2 === 1 ? 'bg-wfm-canvas/60' : '' }} {{ $hover ? 'table-wfm-row-hover' : '' }} transition-colors">
                                @if(is_array($row))
                                    @foreach($row as $cell)
                                        <td class="table-wfm-cell text-slate-900">
                                            {{ $cell }}
                                        </td>
                                    @endforeach
                                @else
                                    <td class="table-wfm-cell text-slate-900">
                                        {{ $row }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            @endif
        </table>
    </div>

    @if(($footer ?? false))
        <div class="border-t border-wfm-hairline bg-wfm-canvas px-3 py-2 text-xs text-slate-500">
            {{ $footer }}
        </div>
    @elseif(! is_null($paginate) && $paginate->hasPages())
        <div class="border-t border-wfm-hairline bg-wfm-canvas px-3 py-2">
            {{ $paginate->links() }}
        </div>
    @endif
</div>
