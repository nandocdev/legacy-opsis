{{-- Alias para @extends('layouts.guest'); la interfaz vive en el componente compartido. --}}
<x-layouts.guest>
    {{ $slot ?? '' }}
    @yield('content')
</x-layouts.guest>
