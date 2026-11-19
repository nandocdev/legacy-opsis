@props([
    'title' => null,
    'description' => null,
    'collapsed' => false,
])

{{--
    Content section — DESIGN.md § Elevation & Shapes.
    Level 1: #fff + 1px hairline · 6px radius. No decorative shadows.
--}}

<div {{ $attributes->merge(['class' => 'rounded-md border border-wfm-hairline bg-white']) }} style="border-radius:6px">
    @if($title)
        <div class="flex items-center justify-between border-b border-wfm-hairline px-3.5 py-2.5">
            <div class="min-w-0">
                <h3 class="type-headline-md truncate text-slate-900">{{ $title }}</h3>
                @if($description)
                    <p class="type-body-dense mt-0.5 text-slate-500">{{ $description }}</p>
                @endif
            </div>
            <div class="flex items-center gap-2">
                {{ $actions ?? '' }}
            </div>
        </div>
    @endif

    <div class="p-3.5">
        {{ $slot }}
    </div>
</div>
