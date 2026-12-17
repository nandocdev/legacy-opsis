@props(['news'])

@php
    $cover = $news->getFirstMediaUrl('featured_image') ?: asset('img/news-placeholder.png');
    $category = $news->categories->first()->name ?? 'General';
    $commentsCount = $news->active_comments_count ?? $news->comments_count ?? $news->comments->count();
@endphp

<article class="group flex flex-col overflow-hidden rounded-md border border-slate-200 bg-white transition-shadow hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
    <div class="relative aspect-[16/10] w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
        <img
            src="{{ $cover }}"
            alt="{{ $news->title }}"
            loading="lazy"
            onerror="this.onerror=null;this.src='{{ asset('img/news-placeholder.png') }}'"
            class="h-full w-full object-cover transition duration-150 group-hover:scale-[1.03]" />
        <span class="absolute left-3 top-3 inline-flex items-center rounded border border-slate-200 bg-white/95 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200">
            {{ $category }}
        </span>
    </div>

    <div class="flex flex-1 flex-col gap-2 p-4">
        <p class="type-body-dense uppercase tracking-wider text-slate-500">
            {{ $news->published_at?->translatedFormat('d M, Y') }}
        </p>

        <button wire:click="viewNews({{ $news->id }})" class="text-left">
            <h3 class="line-clamp-2 text-[15px] font-semibold leading-snug text-slate-900 hover:text-sky-700 dark:text-white dark:hover:text-sky-400" style="font-family: var(--font-display)">
                {{ $news->title }}
            </h3>
        </button>

        <p class="line-clamp-3 flex-1 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
            {{ $news->excerpt ?: str($news->content)->limit(120) }}
        </p>

        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
            <div class="flex items-center gap-1">
                <flux:button wire:click="toggleComments({{ $news->id }})" variant="ghost" size="xs" icon="chat-bubble-left" :aria-label="'Ver comentarios de ' . $news->title">
                    {{ $commentsCount }}
                </flux:button>
                @if($canComment ?? $isAuthenticated ?? false)
                    <flux:button wire:click="selectNewsForComment({{ $news->id }})" variant="ghost" size="xs">
                        Comentar
                    </flux:button>
                @endif
            </div>
            <flux:button wire:click="viewNews({{ $news->id }})" variant="ghost" size="xs" icon-trailing="arrow-right">
                Leer más
            </flux:button>
        </div>

        @if(($commentForm['news_id'] ?? null) === $news->id && ($isAuthenticated ?? false))
            <form wire:submit="submitComment" class="mt-1 space-y-2">
                <flux:textarea wire:model="commentForm.content" placeholder="Escribe tu opinión..." rows="2" size="sm" required />
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary" size="xs">Enviar</flux:button>
                    <flux:button wire:click="$set('commentForm.news_id', null)" variant="ghost" size="xs">Cerrar</flux:button>
                </div>
            </form>
        @endif

        @if(($showComments ?? false) && ($selectedNewsId ?? null) === $news->id && isset($selectedNews) && $selectedNews)
            <div class="mt-1 space-y-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                @forelse($selectedNews->comments->where('is_active', true)->take(3) as $comment)
                    <div class="flex gap-2">
                        <flux:avatar src="{{ $comment->user->avatar_url }}" name="{{ $comment->user->name }}" size="xs" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $comment->user->name }}</p>
                            <p class="truncate-3 text-[13px] leading-snug text-slate-600 dark:text-slate-400">{{ $comment->content }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-[13px] italic text-slate-500">Sin comentarios aún.</p>
                @endforelse
            </div>
        @endif
    </div>
</article>
