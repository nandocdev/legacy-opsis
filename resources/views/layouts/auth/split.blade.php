<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div
        class="grid min-h-dvh grid-cols-1 items-center justify-center lg:max-w-none lg:grid-cols-2">
        {{-- Panel institucional --}}
        <div
            class="relative hidden h-dvh flex-col overflow-hidden border-e border-slate-200 bg-slate-100 p-8 text-slate-900 lg:flex dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <div class="absolute inset-0">
                <img src="{{ asset('img/login_banner_premium.png') }}"
                    alt="Antigravity Workforce Management"
                    class="h-full w-full object-cover opacity-60" />
                <div class="absolute inset-0 bg-slate-950/50"></div>
            </div>

            <a href="{{ route('home') }}" wire:navigate
                class="relative z-20 flex items-center gap-2 text-base font-semibold text-white">
                <span class="flex size-10 items-center justify-center rounded-md">
                    <x-app-logo-icon class="size-7" />
                </span>
                {{ config('app.name', 'Laravel') }}
            </a>

            @php
                [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
            @endphp

            <div class="relative z-20 mt-auto">
                <blockquote class="space-y-2 text-white">
                    <flux:heading size="lg" class="font-medium text-white dark:text-white">&ldquo;{{ trim($message) }}&rdquo;</flux:heading>
                    <footer>
                        <flux:text class="text-sm text-slate-200">{{ trim($author) }}</flux:text>
                    </footer>
                </blockquote>
            </div>
        </div>

        {{-- Panel del formulario --}}
        <div class="flex w-full flex-col items-center justify-center px-4 py-8 sm:px-8 lg:p-8">
            <a href="{{ route('home') }}" wire:navigate
                class="z-20 mb-6 flex flex-col items-center gap-2 font-medium lg:hidden">
                <span class="flex size-9 items-center justify-center rounded-md">
                    <x-app-logo-icon class="size-9" />
                </span>
                <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
            </a>

            <div class="mx-auto flex w-full max-w-[380px] flex-col gap-4">
                {{ $slot }}
            </div>
        </div>
    </div>

    @fluxScripts
</body>

</html>
