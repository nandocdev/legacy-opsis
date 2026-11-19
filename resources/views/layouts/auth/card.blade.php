<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex min-h-dvh flex-col items-center justify-center gap-4 p-4 sm:p-8">
        <div class="flex w-full max-w-sm flex-col gap-4">
            <a href="{{ route('home') }}" wire:navigate class="flex flex-col items-center gap-2 font-medium">
                <span class="flex size-9 items-center justify-center rounded-md">
                    <x-app-logo-icon class="size-9" />
                </span>
                <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
            </a>

            <div class="rounded-md bg-white p-8 shadow-sm dark:bg-slate-900">
                {{ $slot }}
            </div>
        </div>
    </div>

    @fluxScripts
</body>

</html>
