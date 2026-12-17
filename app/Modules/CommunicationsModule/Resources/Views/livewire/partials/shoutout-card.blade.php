@props(['shoutout', 'isAuthenticated' => false])

@php
    $userReacted = $shoutout->user_reactions ?? [];
    $reactionTypes = ['like' => '👍', 'love' => '❤️', 'celebrate' => '🎉', 'support' => '🤝'];
    $area = $shoutout->employee->position->name ?? $shoutout->employee->team->name ?? 'Colaborador';
@endphp

<article class="flex gap-3 rounded-md border border-slate-200 bg-white p-4 transition-shadow hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
    <flux:avatar
        src="{{ $shoutout->employee->user?->avatar_url }}"
        name="{{ $shoutout->employee->full_name }}"
        size="md"
        class="shrink-0" />

    <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate text-sm font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">
                    {{ $shoutout->employee->full_name }}
                </h3>
                <p class="type-label-caps text-slate-500">{{ $area }}</p>
            </div>
            <flux:icon name="sparkles" class="size-4 shrink-0 text-amber-500" />
        </div>

        <p class="mt-2 text-sm italic leading-relaxed text-slate-700 dark:text-slate-300">
            “{{ $shoutout->message }}”
        </p>

        @if($shoutout->tags->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach($shoutout->tags->take(3) as $tag)
                    <span class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">#{{ $tag->name }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Reacciones al reconocimiento">
                @foreach($reactionTypes as $type => $emoji)
                    @php($count = $shoutout->reactions->where('type', $type)->count())
                    <button
                        wire:click="toggleReaction({{ $shoutout->id }}, '{{ $type }}')"
                        @disabled(!$isAuthenticated)
                        aria-pressed="{{ in_array($type, $userReacted) ? 'true' : 'false' }}"
                        aria-label="Reaccionar con {{ $type }} ({{ $count }})"
                        class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold transition-colors {{ in_array($type, $userReacted) ? 'bg-sky-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                        <span aria-hidden="true">{{ $emoji }}</span>
                        <span class="tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
            <time class="type-body-dense shrink-0 text-slate-400" datetime="{{ $shoutout->created_at?->toIso8601String() }}">
                {{ $shoutout->created_at?->diffForHumans(null, true) }}
            </time>
        </div>
    </div>
</article>
