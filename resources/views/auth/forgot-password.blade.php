@extends('layouts.auth', [
    'cover' => 'images/hero_mirador_loma_panorama.webp',
    'coverIcon' => 'lucide-key-round',
    'coverTitle' => 'Recupera tu <span class="text-[#ff6b00]">Acceso</span>',
    'coverHeight' => 'h-48 sm:h-56',
])

@section('title', 'Recuperar contraseña · Servi-Go')

@section('panel')
    <a href="{{ route('home') }}" class="pointer-events-auto inline-flex items-center gap-3 self-start">
        <img src="{{ asset('uploads/servigo-icon.png') }}" alt="" class="h-11 w-11 object-contain drop-shadow-[0_4px_12px_rgba(255,0,0,0.35)]">
        <span class="text-2xl font-black tracking-tight text-white">Servi<span class="text-[#ff6b00]">-Go</span></span>
    </a>

    <div class="flex flex-1 flex-col justify-center py-10">
        <h1 class="text-4xl lg:text-5xl xl:text-6xl font-black leading-[1.05] tracking-tight text-white">Recupera tu<br><span class="text-[#ff6b00]">Acceso</span></h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-zinc-300">Te ayudamos a volver a tu cuenta de Servi-Go en pocos pasos.</p>
    </div>
@endsection

@section('content')
    <div class="mt-10">
        <h2 class="text-3xl sm:text-4xl font-black tracking-tight text-white light:text-zinc-900">¿Olvidaste tu contraseña?</h2>
        <p class="mt-3 text-[15px] text-zinc-400 light:text-zinc-500">Escribe tu correo y te enviaremos un enlace para crear una nueva.</p>
    </div>

    @if (session('status'))
        <x-auth.alert type="success" icon="lucide-mail-check" class="mt-6">{{ session('status') }}</x-auth.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-7" novalidate>
        @csrf

        <x-auth.field name="email" type="email" label="Correo Electrónico" icon="lucide-mail" placeholder="ejemplo@correo.com" autocomplete="email" inputmode="email" required autofocus />

        <button type="submit" class="flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#ff6b00] text-lg font-bold text-white shadow-lg shadow-[#ff6b00]/25 transition hover:bg-[#ff7a1a] active:scale-[0.98]">
            Enviar enlace
            <x-lucide-arrow-right class="h-5 w-5" />
        </button>
    </form>

    <p class="mt-10 text-center text-[15px] text-zinc-400 light:text-zinc-500">
        ¿La recordaste?
        <a href="{{ route('login') }}" class="font-bold text-white light:text-zinc-900 transition-colors hover:text-[#ff6b00]">Inicia sesión aquí</a>
    </p>
@endsection
