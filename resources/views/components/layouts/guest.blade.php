<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-dvh bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <flux:header container
        class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:brand href="{{ route('home') }}" logo="{{ asset('img/logo.png') }}"
            name="{{ config('app.name') }}" wire:navigate />

        <flux:navbar class="-mb-px max-lg:hidden">
            <flux:navbar.item icon="home" href="{{ route('home') }}" :current="request()->routeIs('home')"
                wire:navigate>
                {{ __('Inicio') }}
            </flux:navbar.item>
            @auth
                <flux:navbar.item icon="squares-2x2" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    {{ __('Ir a dashboard') }}
                </flux:navbar.item>
            @endauth
            <flux:navbar.item icon="rectangle-group" href="#">Recursos Operativos</flux:navbar.item>
            <flux:navbar.item icon="user-group" href="#">Centro del Empleado</flux:navbar.item>
            <flux:navbar.item icon="document-text" href="#">Noticias</flux:navbar.item>
            <flux:navbar.item icon="briefcase" href="#">Espacios de Trabajo</flux:navbar.item>
        </flux:navbar>

        <flux:spacer />

        @auth
            <flux:dropdown position="bottom" align="end">
                <flux:profile initials="{{ auth()->user()->initials() }}" icon-trailing="chevron-down"
                    name="{{ auth()->user()->name }}" />

                <flux:menu>
                    <flux:menu.item icon="squares-2x2" href="{{ route('dashboard') }}" wire:navigate>
                        {{ __('Ir a dashboard') }}
                    </flux:menu.item>

                    <flux:menu.item icon="user" href="{{ route('profile.edit') ?? '#' }}" wire:navigate>
                        {{ __('Mi Perfil') }}
                    </flux:menu.item>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer">
                            {{ __('Cerrar sesión') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        @endauth

        @guest
            <flux:button href="{{ route('login') }}" variant="primary" icon="arrow-right-end-on-rectangle"
                wire:navigate>
                {{ __('Iniciar sesión') }}
            </flux:button>
        @endguest
    </flux:header>

    <flux:sidebar sticky collapsible="mobile"
        class="lg:hidden border-e border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('home') }}" wire:navigate />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.item icon="home" href="{{ route('home') }}" :current="request()->routeIs('home')"
                wire:navigate>
                {{ __('Inicio') }}
            </flux:sidebar.item>
            @auth
                <flux:sidebar.item icon="squares-2x2" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    {{ __('Ir a dashboard') }}
                </flux:sidebar.item>
            @endauth
            <flux:sidebar.item icon="rectangle-group" href="#">Recursos Operativos</flux:sidebar.item>
            <flux:sidebar.item icon="user-group" href="#">Centro del Empleado</flux:sidebar.item>
            <flux:sidebar.item icon="document-text" href="#">Noticias</flux:sidebar.item>
            <flux:sidebar.item icon="briefcase" href="#">Espacios de Trabajo</flux:sidebar.item>
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:sidebar.nav>
            @auth
                <flux:sidebar.item icon="user" href="{{ route('profile.edit') ?? '#' }}" wire:navigate>
                    {{ __('Mi Perfil') }}
                </flux:sidebar.item>
            @endauth
        </flux:sidebar.nav>
    </flux:sidebar>

    <flux:main container>
        {{ $slot }}
    </flux:main>

    @fluxScripts
</body>

</html>
