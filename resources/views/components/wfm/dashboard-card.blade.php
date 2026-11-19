@props([
    'title' => null,
    'icon' => null,
    'padding' => true,
])

{{--
    Dashboard card — DESIGN.md § Elevation (Level 1) + Shapes (6px).
    #fff + 1px hairline. Borders over shadows.
--}}

<div {{ $attributes->merge(['class' => 'rounded-md border border-wfm-hairline bg-white']) }} style="border-radius:6px">
    @if($title)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-wfm-hairline px-3.5 py-2.5">
            <div class="flex min-w-0 items-center gap-2">
                @if($icon)
                    <flux:icon :name="$icon" class="h-4 w-4 flex-shrink-0 text-slate-400" />
                @endif
                <h3 class="type-headline-md truncate text-slate-900">{{ $title }}</h3>
            </div>
            @if(isset($actions))
                <div class="flex flex-wrap items-center gap-1.5">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    @if($padding)
        <div class="p-3.5">
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</div>
