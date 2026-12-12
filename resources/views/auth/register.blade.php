@extends('layouts.auth', [
    'cover' => 'images/hero_muelle_puerto_yaguara.webp',
    'coverIcon' => 'lucide-users',
    'coverTitle' => '¡Lo Local que <span class="text-[#ff6b00]">Conecta!</span>',
    'coverHeight' => 'h-48 sm:h-56',
])

@section('title', 'Crear cuenta · Servi-Go')

@section('content')
    <div class="mt-10">
        <h2 class="text-4xl font-black tracking-tight text-white light:text-zinc-900">Crear Cuenta</h2>
        <p class="mt-3 text-[15px] text-zinc-400 light:text-zinc-500">Regístrate para pedir en Servi-Go.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-6" novalidate>
        @csrf

        <x-auth.field name="first_name" label="Nombres" icon="lucide-user" placeholder="Ej. Juan Carlos" autocomplete="given-name" maxlength="50" required autofocus />

        <x-auth.field name="last_name" label="Apellidos" placeholder="Ej. Pérez Rodríguez" autocomplete="family-name" maxlength="50" required />

        <x-auth.field name="email" type="email" label="Correo Electrónico" icon="lucide-mail" placeholder="correo@ejemplo.com" autocomplete="email" inputmode="email" required />

        <x-auth.field name="phone" type="tel" label="Teléfono" icon="lucide-phone" placeholder="Ej. 300 123 4567" autocomplete="tel" inputmode="tel" maxlength="30" required />

        {{-- Fecha de nacimiento: selector nativo del navegador con el ícono a la derecha --}}
        <div x-data="{ hasValue: @js((bool) old('birth_date')) }">
            <label for="birth_date" class="mb-2.5 block text-sm font-semibold text-zinc-100 light:text-zinc-800">Fecha de Nacimiento</label>
            <div class="relative">
                <span x-show="! hasValue" class="pointer-events-none absolute inset-y-0 left-6 flex items-center text-[15px] text-zinc-500 light:text-zinc-400">Seleccionar fecha</span>
                <input
                    id="birth_date"
                    name="birth_date"
                    type="date"
                    value="{{ old('birth_date') }}"
                    max="{{ now()->subDay()->format('Y-m-d') }}"
                    min="1900-01-02"
                    required
                    autocomplete="bday"
                    @input="hasValue = $event.target.value !== ''"
                    @class([
                        'auth-date block h-14 w-full rounded-full border bg-[#1d1d1d] light:bg-zinc-50 px-6 pr-14 text-[15px] text-white light:text-zinc-900 outline-none transition focus:border-[#ff6b00] focus:ring-2 focus:ring-[#ff6b00]/25 [color-scheme:dark] light:[color-scheme:light]',
                        'border-red-500/60' => $errors->has('birth_date'),
                        'border-white/[0.08] light:border-zinc-200' => ! $errors->has('birth_date'),
                    ])
                    x-bind:class="! hasValue && 'text-transparent! focus:text-white! light:focus:text-zinc-900!'"
                >
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-5 text-zinc-400 light:text-zinc-500">
                    <x-lucide-calendar class="h-5 w-5" />
                </div>
            </div>
            @error('birth_date')
                <p class="mt-2 pl-4 text-xs font-medium text-red-400 light:text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-auth.password name="password" label="Contraseña" autocomplete="new-password" minlength="6" required />

        <x-auth.password name="password_confirmation" label="Confirmar" confirms="password" autocomplete="new-password" minlength="6" required />

        <div>
            <label class="flex cursor-pointer select-none items-start gap-4 text-[15px] leading-relaxed text-zinc-400 light:text-zinc-500">
                <input
                    type="checkbox"
                    name="terms"
                    value="1"
                    @checked(old('terms'))
                    required
                    class="mt-0.5 h-6 w-6 flex-shrink-0 cursor-pointer appearance-none rounded-lg border border-white/15 light:border-zinc-300 bg-[#1d1d1d] light:bg-zinc-50 transition checked:border-[#ff6b00] checked:bg-[#ff6b00] checked:[background-image:url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22white%22 stroke-width=%223%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22><path d=%22M20 6 9 17l-5-5%22/></svg>')] bg-center bg-no-repeat [background-size:70%] focus:outline-none focus:ring-2 focus:ring-[#ff6b00]/40"
                >
                <span>Acepto los <strong class="font-bold text-white light:text-zinc-900">términos de servicio</strong> y la <strong class="font-bold text-white light:text-zinc-900">política de tratamiento de datos</strong>.</span>
            </label>
            @error('terms')
                <p class="mt-2 pl-10 text-xs font-medium text-red-400 light:text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#ff6b00] text-lg font-bold text-white shadow-lg shadow-[#ff6b00]/25 transition hover:bg-[#ff7a1a] active:scale-[0.98]"
        >
            Completar Registro
            <x-lucide-user-plus class="h-5 w-5" />
        </button>
    </form>

    <p class="mt-10 text-center text-[15px] text-zinc-400 light:text-zinc-500">
        ¿Ya tienes una cuenta registrada?
        <a href="{{ route('login') }}" class="font-bold text-white light:text-zinc-900 transition-colors hover:text-[#ff6b00]">Inicia sesión aquí</a>
    </p>
@endsection
