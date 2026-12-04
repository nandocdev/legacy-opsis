@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'tag' => 'section',
    'bodyClass' => 'p-3.5',
    'flush' => false,
])

<{{ $tag }} {{ $attributes->merge(['class' => 'rounded-md border border-wfm-hairline bg-white flex flex-col min-w-0']) }} style="border-radius:6px">
    @if($title || isset($actions) || isset($meta))
        <div class="flex items-start justify-between gap-3 border-b border-wfm-hairline px-3.5 py-2.5">
            <div class="min-w-0 flex-1">
                @if($title)
                    <div class="flex items-center gap-2 min-w-0">
                        @if($icon)
                            <flux:icon :name="$icon" class="h-4 w-4 text-slate-500 shrink-0" aria-hidden="true" />
                        @endif
                        <h3 class="type-label-caps text-slate-600 truncate">{{ $title }}</h3>
                    </div>
                @endif
                @if($description)
                    <p class="type-body-dense mt-0.5 text-slate-500">{{ $description }}</p>
                @endif
                @isset($meta)
                    <div class="mt-1">{{ $meta }}</div>
                @endisset
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $flush ? '' : $bodyClass }} {{ $flush ? 'flex-1 min-h-0' : 'flex-1' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-wfm-hairline px-3.5 py-2 bg-wfm-canvas/60">
            {{ $footer }}
        </div>
    @endisset
</{{ $tag }}>
