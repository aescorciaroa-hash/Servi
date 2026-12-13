@extends('layouts.auth', [
    'cover' => 'images/iglesia_yaguara.jpg',
    'coverIcon' => 'lucide-store',
    'coverTitle' => 'El Corazón de<br><span class="text-[#ff6b00]">Yaguará</span>',
    'coverHeight' => 'h-64 sm:h-72',
    'panelSide' => 'left',
])

@section('title', 'Iniciar sesión · Servi-Go')

@section('panel')
    <a href="{{ route('home') }}" class="pointer-events-auto inline-flex items-center gap-3 self-start">
        <img src="{{ asset('uploads/servigo-icon.png') }}" alt="" class="h-11 w-11 object-contain drop-shadow-[0_4px_12px_rgba(255,0,0,0.35)]">
        <span class="text-2xl font-black tracking-tight text-white">Servi<span class="text-[#ff6b00]">-Go</span></span>
    </a>

    <div class="flex flex-1 flex-col justify-center py-10">
        <h1 class="text-4xl lg:text-5xl xl:text-6xl font-black leading-[1.05] tracking-tight text-white">
            El Corazón de<br><span class="text-[#ff6b00]">Yaguará</span>
        </h1>
        <p class="mt-6 max-w-md text-lg leading-relaxed text-zinc-300">
            Encuentra comercios y servicios locales, haz tus pedidos y apoya el talento de tu pueblo, todo en un solo lugar.
        </p>
    </div>

    <div class="flex items-center gap-5 rounded-3xl border border-white/10 bg-white/[0.06] p-6 backdrop-blur-md">
        <div class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-full border border-[#ff6b00]/50 bg-[#ff6b00]/20 text-[#ff6b00]">
            <x-lucide-lock class="h-6 w-6" />
        </div>
        <div>
            <p class="text-lg font-bold text-white">Conexión Segura</p>
            <p class="mt-0.5 text-sm text-zinc-300">Tus datos y tus pedidos están protegidos.</p>
        </div>
    </div>
@endsection

@section('content')
    <div class="mt-10">
        <h2 class="text-4xl font-black tracking-tight text-white light:text-zinc-900">Iniciar Sesión</h2>
        <p class="mt-3 text-[15px] text-zinc-400 light:text-zinc-500">Ingresa tus credenciales para continuar</p>
    </div>

    <div class="mt-8 space-y-4">
        @if (session('auth_notice') === 'inactivity')
            <x-auth.alert type="warning" icon="lucide-shield-alert">
                Por tu seguridad, la sesión se cerró tras 10 minutos sin actividad. Ingresa de nuevo para continuar.
            </x-auth.alert>
        @endif
        @if (session('status'))
            <x-auth.alert type="success" icon="lucide-circle-check">{{ session('status') }}</x-auth.alert>
        @endif
    </div>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-7" novalidate>
        @csrf

        <x-auth.field
            name="email"
            type="email"
            label="Correo Electrónico"
            icon="lucide-mail"
            placeholder="ejemplo@correo.com"
            autocomplete="email"
            inputmode="email"
            required
            autofocus
        />

        <x-auth.password name="password" label="Contraseña" placeholder="••••••••" autocomplete="current-password" required>
            <x-slot:labelAside>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-[#ff6b00] transition-colors hover:text-[#ff8533]">¿Olvidaste tu contraseña?</a>
            </x-slot:labelAside>
        </x-auth.password>

        <label class="flex cursor-pointer select-none items-center gap-4 text-[15px] text-zinc-300 light:text-zinc-600">
            <input
                type="checkbox"
                name="remember"
                value="1"
                @checked(old('remember', true))
                class="h-6 w-6 flex-shrink-0 cursor-pointer appearance-none rounded-lg border border-white/15 light:border-zinc-300 bg-[#161618] light:bg-zinc-50 transition checked:border-[#ff6b00] checked:bg-[#ff6b00] auth-check focus:outline-none focus:ring-2 focus:ring-[#ff6b00]/40"
            >
            Recordar mi sesión en este equipo
        </label>

        <button
            type="submit"
            class="flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#ff6b00] text-lg font-bold text-white shadow-lg shadow-[#ff6b00]/25 transition hover:bg-[#ff7a1a] active:scale-[0.98]"
        >
            Entrar al Sistema
            <x-lucide-arrow-right class="h-5 w-5" />
        </button>
    </form>

    <div class="mt-12 text-center">
        <p class="text-[15px] text-zinc-400 light:text-zinc-500">¿Aún no tienes una cuenta?</p>
        <a href="{{ route('register') }}" class="mt-3 inline-flex items-center gap-3 text-[15px] font-bold text-white light:text-zinc-900 transition-colors hover:text-[#ff6b00]">
            Regístrate como cliente
            <x-lucide-arrow-right class="h-4 w-4" />
        </a>
    </div>
@endsection
