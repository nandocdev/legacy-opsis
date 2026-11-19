<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <main class="mx-auto w-full max-w-[960px] px-4 py-8 sm:px-6 lg:px-8">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @fluxScripts
</body>

</html>
