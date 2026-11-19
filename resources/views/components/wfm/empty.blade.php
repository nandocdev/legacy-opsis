@props([
    'icon' => 'inbox',
    'message' => 'Sin datos disponibles',
    'description' => null,
    'action' => null,
    'actionLabel' => null,
])

{{--
    Empty state — DESIGN.md § Empty, Loading & Error States.
    Explain what's missing + next action. Operational language.
--}}

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-12']) }}>
    <div class="mb-3 rounded bg-wfm-soft p-3 text-slate-400" style="border-radius:6px">
        <flux:icon :name="$icon" class="h-6 w-6" />
    </div>
    <p class="type-headline-md text-slate-900">{{ $message }}</p>
    @if($description)
        <p class="type-body-dense mt-1 max-w-xs text-center text-slate-500">{{ $description }}</p>
    @endif
    @if($action && $actionLabel)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endif
</div>
