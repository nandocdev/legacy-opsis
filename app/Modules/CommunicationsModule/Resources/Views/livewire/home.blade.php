<div class="flex w-full flex-col bg-slate-50 dark:bg-slate-950">
    {{-- Bienvenida compacta --}}
    <section aria-labelledby="bienvenida-titulo" class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex w-full max-w-[85rem] flex-col gap-3 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-4 lg:px-8">
            <div class="min-w-0">
                <h1 id="bienvenida-titulo" class="text-lg font-bold tracking-tight text-slate-900 dark:text-white sm:text-xl" style="font-family: var(--font-display)">
                    @auth
                        ¡Hola, {{ $userFirstName ?: auth()->user()->name }}!
                    @else
                        ¡Hola! Bienvenido al portal
                    @endauth
                </h1>
                <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                    Bienvenido al portal de nuestra comunidad operativa
                    <span class="text-slate-400" aria-hidden="true"> · </span>
                    <time class="font-medium capitalize text-slate-500">{{ $todayLabel }}</time>
                </p>
            </div>
            @if($canCreateShoutout)
                <flux:button wire:click="openShoutoutModal" variant="primary" size="sm" icon="plus" class="shrink-0">
                    Publicar reconocimiento
                </flux:button>
            @endif
        </div>
    </section>

    <div class="mx-auto w-full max-w-[85rem] space-y-8 px-4 py-6 sm:px-4 lg:px-8 lg:py-8">
        {{-- Comunicación oficial destacada --}}
        @include('communications::livewire.partials.hero-communication', ['featuredNews' => $featuredNews])

        {{-- Contenido principal + lateral --}}
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
            {{-- Columna principal --}}
            <div class="min-w-0 space-y-8">
                <section aria-labelledby="noticias-titulo" id="noticias" class="space-y-4">
                    <div class="flex flex-col gap-2 border-b border-slate-200 pb-3 dark:border-slate-800 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 id="noticias-titulo" class="text-lg font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Noticias Internas</h2>
                            <p class="text-[13px] text-slate-500">Actualizaciones y novedades de la operación.</p>
                        </div>
                        <flux:button href="{{ route('communications.news.index') }}" variant="ghost" icon-trailing="chevron-right" size="sm" wire:navigate>
                            Ver todas las noticias
                        </flux:button>
                    </div>

                    <div wire:loading.delay.class="opacity-60" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        @forelse ($newsItems->where('id', '!=', $featuredNews?->id)->take(8) as $news)
                            @include('communications::livewire.partials.news-card', ['news' => $news])
                        @empty
                            <div class="col-span-full overflow-hidden rounded-md border border-dashed border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
                                <x-wfm.empty icon="document-text" message="Sin noticias disponibles" description="Las novedades operativas aparecerán aquí cuando se publiquen." />
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Encuesta (se conserva funcionalidad existente) --}}
                @if($activePoll)
                    <section aria-labelledby="encuesta-titulo" class="overflow-hidden rounded-md border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 id="encuesta-titulo" class="text-[15px] font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Voz del Operador</h2>
                        <p class="mb-4 mt-0.5 text-sm text-slate-600 dark:text-slate-400">{{ $activePoll->question }}</p>
                        @if($isAuthenticated)
                            @if($hasVotedInActivePoll)
                                @php($totalVotes = collect($activePoll->options)->sum(fn($opt) => $opt['votes'] ?? 0))
                                <div class="space-y-3">
                                    @foreach($activePoll->options as $option)
                                        @php($votes = $option['votes'] ?? 0)
                                        @php($percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100) : 0)
                                        <div class="space-y-1">
                                            <div class="flex justify-between text-xs font-semibold text-slate-600 dark:text-slate-300">
                                                <span>{{ $option['text'] }}</span>
                                                <span class="tabular-nums">{{ $percentage }}%</span>
                                            </div>
                                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                <div class="h-full rounded-full bg-sky-600" style="width: {{ $percentage }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                    <p class="border-t border-slate-100 pt-3 text-center text-xs font-semibold text-emerald-700 dark:border-slate-800 dark:text-emerald-400">¡Voto registrado!</p>
                                </div>
                            @else
                                <form wire:submit="submitPoll" class="space-y-3">
                                    <flux:radio.group wire:model="pollForm.answer" class="flex-col gap-2">
                                        @foreach($activePoll->options as $option)
                                            <flux:radio value="{{ $option['text'] }}" :label="$option['text']" />
                                        @endforeach
                                    </flux:radio.group>
                                    <flux:button type="submit" variant="primary" size="sm" class="w-full sm:w-auto">
                                        Enviar voto
                                    </flux:button>
                                </form>
                            @endif
                        @else
                            <div class="space-y-3 py-1 text-center sm:text-left">
                                <p class="text-sm text-slate-500">Inicia sesión para participar en esta encuesta.</p>
                                <flux:button href="{{ route('login') }}" wire:navigate variant="outline" size="sm">
                                    Iniciar sesión
                                </flux:button>
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            {{-- Columna lateral --}}
            <aside class="min-w-0 space-y-6 lg:sticky lg:top-4">
                @include('communications::livewire.partials.sidebar-panels', [
                    'quickLinks' => $quickLinks,
                    'importantNotices' => $importantNotices,
                ])
            </aside>
        </div>

        {{-- Reconocimientos --}}
        <section aria-labelledby="shoutouts-titulo" class="space-y-4 rounded-md border-y border-slate-200 bg-white px-4 py-6 dark:border-slate-800 dark:bg-slate-900 sm:px-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="shoutouts-titulo" class="text-lg font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Shout-outs ⚡</h2>
                    <p class="text-[13px] text-slate-500">Reconocimientos rápidos que impulsan la cultura del equipo.</p>
                </div>
                @if($canCreateShoutout)
                    <flux:button wire:click="openShoutoutModal" icon="plus" variant="primary" size="sm" class="shrink-0">
                        Dar un Reconocimiento
                    </flux:button>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($shoutoutItems as $shoutout)
                    @include('communications::livewire.partials.shoutout-card', ['shoutout' => $shoutout, 'isAuthenticated' => $isAuthenticated])
                @empty
                    <div class="col-span-full rounded-md border-2 border-dashed border-slate-200 py-10 text-center dark:border-slate-800">
                        <x-wfm.empty icon="users" message="Aún no hay reconocimientos" description="Sé el primero en reconocer el buen trabajo de un compañero." />
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Próximos eventos --}}
        @include('communications::livewire.partials.events-strip')
    </div>

    {{-- Modal detalle noticia --}}
    <flux:modal name="news-detail-modal" wire:model="showNewsModal" class="md:min-w-[55rem] p-0 overflow-hidden">
        @if ($viewingNews)
            <div class="grid lg:grid-cols-[1fr_350px] lg:h-[85vh]">
                <div class="space-y-5 overflow-y-auto p-6 sm:p-8 lg:p-10">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="rounded bg-slate-100 px-2 py-1 text-[11px] font-bold uppercase tracking-widest text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ $viewingNews->categories->first()->name ?? 'Novedades' }}
                            </span>
                            <span class="text-xs font-medium text-slate-500">
                                {{ $viewingNews->published_at?->translatedFormat('d M, Y') }}
                            </span>
                        </div>
                        <h2 class="text-2xl font-bold leading-tight tracking-tight text-slate-900 dark:text-white sm:text-3xl" style="font-family: var(--font-display)">
                            {{ $viewingNews->title }}
                        </h2>
                        <div class="flex items-center gap-3 pt-1">
                            <flux:avatar src="{{ $viewingNews->author?->avatar_url }}" name="{{ $viewingNews->author?->name }}" size="sm" />
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $viewingNews->author?->name }}</p>
                                <p class="type-label-caps text-slate-500">Autor del artículo</p>
                            </div>
                        </div>
                    </div>

                    @if($viewingNews->getFirstMediaUrl('featured_image'))
                        <div class="overflow-hidden rounded-md border border-slate-200 dark:border-slate-800">
                            <img src="{{ $viewingNews->getFirstMediaUrl('featured_image') }}" alt="{{ $viewingNews->title }}" class="max-h-[400px] w-full object-cover" loading="lazy" />
                        </div>
                    @endif

                    <div class="prose prose-sm prose-slate max-w-none dark:prose-invert">
                        {!! $viewingNewsContent !!}
                    </div>

                    @if ($viewingNews->hasMedia('attachments'))
                        <div class="space-y-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                            <h3 class="type-label-caps text-slate-500">Archivos adjuntos</h3>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($viewingNews->getMedia('attachments') as $media)
                                    <a href="{{ $media->getUrl() }}" download
                                        class="flex items-center gap-3 rounded-md border border-slate-200 bg-slate-50 p-3 transition-colors hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800/50">
                                        <flux:icon name="paper-clip" class="size-5 shrink-0 text-slate-400" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $media->file_name }}</span>
                                            <span class="block text-[11px] text-slate-500">{{ $media->human_readable_size }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex h-full flex-col border-t border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900/50 lg:border-l lg:border-t-0">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Conversación</h3>
                        <flux:button wire:click="closeNewsModal" variant="ghost" icon="x-mark" size="xs" aria-label="Cerrar noticia" />
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto p-4">
                        @forelse($viewingNews->comments->where('is_active', true) as $comment)
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <flux:avatar src="{{ $comment->user->avatar_url }}" name="{{ $comment->user->name }}" size="xs" />
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $comment->user->name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $comment->created_at->diffForHumans(null, true) }}</span>
                                </div>
                                <div class="rounded-md rounded-tl-none border border-slate-100 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                    <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-300">{{ $comment->content }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="flex h-full flex-col items-center justify-center py-10 text-center opacity-60">
                                <flux:icon name="chat-bubble-left-right" class="mb-3 size-10 text-slate-400" />
                                <p class="type-label-caps text-slate-500">Sin comentarios aún</p>
                            </div>
                        @endforelse
                    </div>

                    @if($isAuthenticated)
                        <div class="border-t border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                            <form wire:submit="submitComment" class="space-y-3">
                                <flux:textarea wire:model="commentForm.content" placeholder="Escribe tu opinión..." rows="3" />
                                <flux:button type="submit" variant="primary" class="w-full rounded">Publicar comentario</flux:button>
                            </form>
                        </div>
                    @else
                        <div class="bg-slate-100 p-4 text-center dark:bg-slate-800/50">
                            <p class="mb-3 text-xs text-slate-500">Inicia sesión para participar.</p>
                            <flux:button href="{{ route('login') }}" wire:navigate variant="outline" size="sm" class="w-full">Entrar</flux:button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modal crear reconocimiento --}}
    <flux:modal name="shoutout-create-modal" wire:model="showShoutoutModal" class="md:min-w-[35rem]">
        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white" style="font-family: var(--font-display)">Publicar un Shout-out ⚡</h2>
                <p class="text-sm text-slate-500">Reconoce el excelente desempeño o actitud de un compañero.</p>
            </div>

            <form wire:submit="submitShoutout" class="space-y-4">
                <flux:select wire:model="shoutoutForm.employee_id" label="¿A quién quieres reconocer?" placeholder="Selecciona un compañero..." searchable>
                    @foreach($employees as $employee)
                        <flux:select.option value="{{ $employee->id }}">{{ $employee->full_name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:textarea wire:model="shoutoutForm.message" label="Tu mensaje" placeholder="Ej. Gracias por tu apoyo extra hoy en la campaña, ¡excelente trabajo en equipo!" rows="4" maxlength="200" description="Máximo 200 caracteres." />

                <div class="flex justify-end gap-2 pt-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancelar</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">Enviar reconocimiento</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>
</div>
