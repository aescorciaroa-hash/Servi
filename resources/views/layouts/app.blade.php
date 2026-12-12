<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="antialiased">
        @php($role = auth()->user()?->roleName())

        {{-- El modal de login se mantiene en la raíz para sobreponerse a cualquier página --}}
        <x-auth-modal />

        <div class="min-h-screen bg-[#0a0a0a]">
            <x-header />

            @unless (in_array($role, ['delivery', 'admin'], true))
                <x-cart-drawer />
                <x-chat-bubble />
            @endunless

            <main class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                @yield('content')
            </main>
        </div>

        @unless (in_array($role, ['delivery', 'admin'], true))
            <x-promotion-checkout-modal />
        @endunless

        <x-logout-form />
    </body>
</html>
