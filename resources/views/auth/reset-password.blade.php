@extends('layouts.auth', [
    'cover' => 'images/hero_mirador_loma_panorama.webp',
    'coverIcon' => 'lucide-key-round',
    'coverTitle' => 'Nueva <span class="text-[#ff6b00]">Contraseña</span>',
    'coverHeight' => 'h-48 sm:h-56',
])

@section('title', 'Nueva contraseña · Servi-Go')

@section('panel')
    <a href="{{ route('home') }}" class="pointer-events-auto inline-flex items-center gap-3 self-start">
        <img src="{{ asset('uploads/servigo-icon.png') }}" alt="" class="h-11 w-11 object-contain drop-shadow-[0_4px_12px_rgba(255,0,0,0.35)]">
        <span class="text-2xl font-black tracking-tight text-white">Servi<span class="text-[#ff6b00]">-Go</span></span>
    </a>

    <div class="flex flex-1 flex-col justify-center py-10">
        <h1 class="text-4xl lg:text-5xl xl:text-6xl font-black leading-[1.05] tracking-tight text-white">Nueva<br><span class="text-[#ff6b00]">Contraseña</span></h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-zinc-300">Te ayudamos a volver a tu cuenta de Servi-Go en pocos pasos.</p>
    </div>
@endsection

@section('content')
    <div class="mt-10">
        <h2 class="text-4xl font-black tracking-tight text-white light:text-zinc-900">Crear nueva contraseña</h2>
        <p class="mt-3 text-[15px] text-zinc-400 light:text-zinc-500">Escribe y confirma tu nueva contraseña.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-6" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-auth.field name="email" type="email" label="Correo Electrónico" icon="lucide-mail" :value="old('email', $email)" autocomplete="email" required />

        <x-auth.password name="password" label="Nueva contraseña" placeholder="Mínimo 6 caracteres" autocomplete="new-password" minlength="6" required autofocus />

        <x-auth.password name="password_confirmation" label="Confirmar" confirms="password" placeholder="••••••••" autocomplete="new-password" minlength="6" required />

        <button type="submit" class="flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#ff6b00] text-lg font-bold text-white shadow-lg shadow-[#ff6b00]/25 transition hover:bg-[#ff7a1a] active:scale-[0.98]">
            Guardar contraseña
            <x-lucide-arrow-right class="h-5 w-5" />
        </button>
    </form>
@endsection
