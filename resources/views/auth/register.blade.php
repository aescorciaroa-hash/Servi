@extends('layouts.auth', [
    'cover' => 'images/hero_muelle_puerto_yaguara.webp',
    'coverIcon' => 'lucide-users',
    'coverTitle' => '¡Lo Local que <span class="text-primary">Conecta!</span>',
    'coverHeight' => 'h-48 sm:h-56',
    'panelSide' => 'right',
])

@section('title', 'Crear cuenta · Comercity')

@section('panel')
    <div class="flex flex-1 flex-col items-center justify-center text-center">
        <div class="flex h-20 w-20 items-center justify-center rounded-full border border-primary/60 bg-brand/25 text-primary backdrop-blur-sm">
            <x-lucide-users class="h-9 w-9" />
        </div>
        <h1 class="mt-8 text-4xl lg:text-5xl xl:text-6xl font-black leading-[1.05] tracking-tight text-white">
            ¡Lo Local que<br><span class="text-primary">Conecta!</span>
        </h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-zinc-300">
            Para buscar negocios y escribirles no necesitas cuenta. Créala para participar en la comunidad.
        </p>

        <ul class="mt-10 w-full max-w-md space-y-5 rounded-3xl border border-white/10 bg-white/[0.06] p-7 text-left backdrop-blur-md">
            @foreach (['Deja reseñas a los negocios', 'Publica clasificados gratis', 'Publica o encuentra empleos'] as $benefit)
                <li class="flex items-center gap-4 text-lg font-bold text-white">
                    <x-lucide-circle-check class="h-8 w-8 flex-shrink-0 text-primary" />
                    {{ $benefit }}
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('content')
    <div class="mt-10">
        <h2 class="text-4xl font-black tracking-tight text-white light:text-zinc-900">Crear cuenta</h2>
        <p class="mt-3 text-[15px] text-zinc-400 light:text-zinc-500">Gratis. Para dejar reseñas, publicar clasificados y empleos.</p>
    </div>

    {{-- Los negocios se registran en su propio formulario (también gratis) --}}
    <a href="{{ route('business.register') }}" class="mt-6 flex items-center gap-4 rounded-2xl border border-primary/30 bg-brand/10 p-4 transition hover:border-primary/60">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand text-white">
            <x-lucide-store class="h-5 w-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block font-bold text-white light:text-zinc-900">¿Tienes un negocio?</span>
            <span class="block text-sm text-zinc-400 light:text-zinc-500">Regístralo gratis aquí y crea tu cuenta al mismo tiempo.</span>
        </span>
        <x-lucide-arrow-right class="h-5 w-5 shrink-0 text-primary" />
    </a>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-6" novalidate>
        @csrf

        <x-auth.field name="name" label="Nombre completo" icon="lucide-user" placeholder="Ej: Laura Gutiérrez" autocomplete="name" maxlength="100" required autofocus />

        <div class="grid gap-6 lg:grid-cols-2">
            <x-auth.field name="email" type="email" label="Correo" icon="lucide-mail" placeholder="laura@ejemplo.com" autocomplete="email" inputmode="email" required />
            <x-auth.field name="phone" type="tel" label="Celular (opcional)" icon="lucide-phone" placeholder="312 000 0000" autocomplete="tel" inputmode="tel" maxlength="30" />
        </div>

        <x-auth.password name="password" label="Contraseña" placeholder="Mínimo 6 caracteres" autocomplete="new-password" minlength="6" required />

        <button
            type="submit"
            class="flex h-14 w-full items-center justify-center gap-3 rounded-full bg-brand text-lg font-bold text-white shadow-lg shadow-brand/25 transition hover:bg-brand-hover active:scale-[0.98]"
        >
            Crear mi cuenta
            <x-lucide-user-plus class="h-5 w-5" />
        </button>
    </form>

    <p class="mt-10 text-center text-[15px] text-zinc-400 light:text-zinc-500">
        ¿Ya tienes cuenta?
        <a href="{{ route('login') }}" class="font-bold text-white light:text-zinc-900 transition-colors hover:text-primary">Inicia sesión aquí</a>
    </p>
@endsection
