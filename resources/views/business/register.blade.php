@extends('layouts.app')

@section('title', 'Registra tu negocio gratis · Comercity')

@php
    $registered = session('business_registered');
    $input = 'w-full rounded-xl border border-white/10 bg-field p-3 text-sm text-white placeholder-zinc-500 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
    $label = 'mb-1.5 block text-sm font-bold text-zinc-300';
    $hint = 'mt-1 text-xs text-zinc-400';
    $benefits = [
        ['icon' => 'lucide-badge-dollar-sign', 'title' => 'Gratis, siempre', 'text' => 'Sin mensualidades ni comisiones por venta.'],
        ['icon' => 'lucide-message-circle', 'title' => 'Te escriben directo', 'text' => 'Los clientes te contactan por WhatsApp o te llaman.'],
        ['icon' => 'lucide-map-pin', 'title' => 'Te encuentran fácil', 'text' => 'Apareces en el directorio y en el mapa con "Cómo llegar".'],
        ['icon' => 'lucide-bar-chart-3', 'title' => 'Ves tus resultados', 'text' => 'Cuántas personas ven tu negocio y cuántas te contactan.'],
    ];
    $paymentOptions = ['efectivo' => 'Efectivo', 'nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'bancos' => 'Transferencia'];
@endphp

@section('content')
<div class="mx-auto max-w-5xl pb-16">

    {{-- Encabezado --}}
    <div class="relative mb-8 overflow-hidden rounded-3xl border border-white/10 bg-surface p-6 shadow-2xl sm:p-8">
        <div class="pointer-events-none absolute -right-20 -top-20 h-80 w-80 rounded-full bg-brand/10 blur-3xl"></div>
        <div class="relative">
            <span class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-black uppercase tracking-wider text-emerald-400">
                <x-lucide-gift class="h-4 w-4" /> Registro 100% gratis
            </span>
            <h1 class="mb-2 text-3xl font-black leading-tight tracking-tight text-white sm:text-4xl">
                Pon tu negocio en <span class="text-primary">Comercity</span>
            </h1>
            <p class="max-w-2xl text-sm leading-relaxed text-zinc-400 sm:text-base">
                Llena tus datos en 2 minutos. Las personas de Yaguará te van a encontrar y te escribirán directo a tu WhatsApp.
            </p>

            <div class="mt-6 grid gap-3 border-t border-white/5 pt-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($benefits as $benefit)
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-primary">
                            <x-dynamic-component :component="$benefit['icon']" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-white">{{ $benefit['title'] }}</p>
                            <p class="text-xs leading-snug text-zinc-400">{{ $benefit['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($registered)
        <div class="rounded-3xl border border-emerald-500/30 bg-surface p-8 text-center shadow-2xl">
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full border border-emerald-500/30 bg-emerald-500/15 text-emerald-400">
                <x-lucide-check-circle-2 class="h-10 w-10" />
            </div>
            <h2 class="mb-2 text-2xl font-bold text-white sm:text-3xl">¡Listo! Registraste {{ $registered['name'] }}</h2>
            <p class="mx-auto mb-6 max-w-lg text-sm leading-relaxed text-zinc-300">
                Vamos a revisar que los datos estén bien y en menos de 24 horas tu negocio aparecerá en el directorio.
            </p>

            <div class="mx-auto mb-8 max-w-md space-y-2 rounded-2xl border border-white/5 bg-field p-4 text-left text-sm text-zinc-300">
                <p class="flex items-start gap-2"><x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-emerald-400" /> Ya puedes entrar a tu panel y completar tu perfil: fotos, catálogo y precios.</p>
                <p class="flex items-start gap-2"><x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-emerald-400" /> Para entrar después usa tu correo y tu contraseña.</p>
                <p class="flex items-start gap-2"><x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0 text-emerald-400" /> Si quieres más visibilidad, puedes destacar tu negocio por días. Es opcional.</p>
            </div>

            <a href="{{ $registered['url'] }}" class="inline-flex items-center rounded-full bg-brand px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand/20 transition-all hover:bg-brand-deep">
                Ir a mi panel <x-lucide-arrow-right class="ml-2 h-4 w-4" />
            </a>
        </div>
    @else
        <form
            method="POST"
            action="{{ route('business.store') }}"
            enctype="multipart/form-data"
            x-data="{ submitting: false, category: @js(old('category', '')), type: @js(old('type', 'commerce')), photo: null }"
            @submit="submitting = true"
            class="grid gap-6 lg:grid-cols-[1fr_320px]"
        >
            @csrf

            <div class="space-y-6">
                @if ($errors->any())
                    <div class="space-y-1 rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-sm font-semibold text-red-400">
                        <p class="font-bold">Revisa estos datos:</p>
                        @foreach ($errors->all() as $error)
                            <p>• {{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- 1. Tu negocio --}}
                <section class="space-y-5 rounded-3xl border border-white/5 bg-surface p-6 shadow-xl sm:p-8">
                    <div class="flex items-center gap-3 border-b border-white/5 pb-4">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand text-sm font-black text-white">1</span>
                        <div>
                            <h2 class="text-lg font-bold text-white">Tu negocio</h2>
                            <p class="text-xs text-zinc-400">Esto es lo que verán las personas en el directorio.</p>
                        </div>
                    </div>

                    <div>
                        <label for="businessName" class="{{ $label }}">Nombre del negocio *</label>
                        <input id="businessName" type="text" name="businessName" required maxlength="150" value="{{ old('businessName') }}" placeholder="Ej: Asadero El Buen Sabor" class="{{ $input }}" />
                    </div>

                    <div>
                        <span class="{{ $label }}">¿Qué ofreces? *</span>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach (['commerce' => ['Vendo productos', 'Tienda, restaurante, droguería...', 'lucide-store'], 'service' => ['Hago trabajos', 'Electricista, peluquería, transporte...', 'lucide-wrench']] as $value => [$title, $sub, $icon])
                                <label :class="type === '{{ $value }}' ? 'border-primary bg-brand/10 ring-1 ring-primary' : 'border-white/10 bg-field hover:border-white/20'" class="flex cursor-pointer items-start gap-3 rounded-2xl border p-3 transition-all">
                                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only" />
                                    <x-dynamic-component :component="$icon" class="mt-0.5 h-5 w-5 shrink-0 text-primary" />
                                    <span>
                                        <span class="block text-sm font-bold text-white">{{ $title }}</span>
                                        <span class="block text-xs text-zinc-400">{{ $sub }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="category" class="{{ $label }}">Categoría *</label>
                            <select id="category" name="category" required x-model="category" class="{{ $input }}">
                                <option value="" disabled>Elige una categoría</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->label }}</option>
                                @endforeach
                                <option value="otra">Otra (la escribo yo)</option>
                            </select>
                        </div>
                        <div x-show="category === 'otra'" x-cloak>
                            <label for="category_other" class="{{ $label }}">¿Cuál categoría? *</label>
                            <input id="category_other" type="text" name="category_other" maxlength="60" value="{{ old('category_other') }}" placeholder="Ej: Papelería" x-bind:required="category === 'otra'" class="{{ $input }}" />
                        </div>
                    </div>

                    <div>
                        <label for="description" class="{{ $label }}">Cuéntale a la gente qué ofreces</label>
                        <textarea id="description" rows="3" name="description" maxlength="500" placeholder="Ej: Asados al carbón, almuerzos corrientes y jugos naturales. Hacemos domicilios en el pueblo." class="{{ $input }}">{{ old('description') }}</textarea>
                    </div>
                </section>

                {{-- 2. Cómo te contactan --}}
                <section class="space-y-5 rounded-3xl border border-white/5 bg-surface p-6 shadow-xl sm:p-8">
                    <div class="flex items-center gap-3 border-b border-white/5 pb-4">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand text-sm font-black text-white">2</span>
                        <div>
                            <h2 class="text-lg font-bold text-white">Cómo te contactan y te encuentran</h2>
                            <p class="text-xs text-zinc-400">Los clientes te escriben y te llaman directo, sin intermediarios.</p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="{{ $label }}">WhatsApp del negocio *</label>
                            <div class="relative">
                                <x-lucide-message-circle class="absolute left-3 top-3.5 h-4 w-4 text-emerald-400" />
                                <input id="phone" type="tel" name="phone" required maxlength="30" inputmode="tel" value="{{ old('phone') }}" placeholder="Ej: 315 123 4567" class="{{ $input }} pl-10" />
                            </div>
                            <p class="{{ $hint }}">A este número te escribirán y te llamarán.</p>
                        </div>
                        <div>
                            <label for="schedule" class="{{ $label }}">Horario de atención</label>
                            <div class="relative">
                                <x-lucide-clock class="absolute left-3 top-3.5 h-4 w-4 text-zinc-500" />
                                <input id="schedule" type="text" name="schedule" maxlength="150" value="{{ old('schedule') }}" placeholder="Ej: Lunes a sábado, 7 am a 7 pm" class="{{ $input }} pl-10" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="address" class="{{ $label }}">Dirección *</label>
                        <div class="relative">
                            <x-lucide-map-pin class="absolute left-3 top-3.5 h-4 w-4 text-zinc-500" />
                            <input id="address" type="text" name="address" required maxlength="200" value="{{ old('address') }}" placeholder="Ej: Carrera 5 # 4-20, frente al parque principal" class="{{ $input }} pl-10" />
                        </div>
                        <p class="{{ $hint }}">Con esto la gente llega a tu local con el botón "Cómo llegar".</p>
                    </div>

                    <div>
                        <span class="{{ $label }}">¿Cómo te pueden pagar en tu local?</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($paymentOptions as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="payment_methods[]" value="{{ $value }}" @checked(in_array($value, old('payment_methods', ['efectivo']), true)) class="peer sr-only" />
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-field px-4 py-2 text-sm font-semibold text-zinc-300 transition-all peer-checked:border-primary peer-checked:bg-brand/10 peer-checked:text-primary">
                                        {{ $text }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="{{ $hint }}">Solo es informativo: los pagos se hacen directo en tu negocio, no en Comercity.</p>
                    </div>

                    <div>
                        <span class="{{ $label }}">Foto o logo del negocio</span>
                        <label class="flex cursor-pointer items-center gap-4 rounded-2xl border border-dashed border-white/15 bg-field p-4 transition-colors hover:border-primary/50">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-primary">
                                <x-lucide-image-plus class="h-6 w-6" />
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-bold text-white" x-text="photo || 'Subir una foto (opcional)'">Subir una foto (opcional)</span>
                                <span class="block text-xs text-zinc-400">JPG o PNG, máximo 5 MB. Puedes agregar más fotos después.</span>
                            </span>
                            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden" @change="photo = $event.target.files[0]?.name || null" />
                        </label>
                    </div>
                </section>

                {{-- 3. Tu cuenta (solo si no tiene sesión) --}}
                @guest
                    <section class="space-y-5 rounded-3xl border border-white/5 bg-surface p-6 shadow-xl sm:p-8">
                        <div class="flex items-center gap-3 border-b border-white/5 pb-4">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand text-sm font-black text-white">3</span>
                            <div>
                                <h2 class="text-lg font-bold text-white">Tu cuenta</h2>
                                <p class="text-xs text-zinc-400">Con ella entras a tu panel para editar tu negocio y ver cuántos te contactan.</p>
                            </div>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="owner_name" class="{{ $label }}">Tu nombre *</label>
                                <input id="owner_name" type="text" name="owner_name" required maxlength="100" autocomplete="name" value="{{ old('owner_name') }}" placeholder="Ej: Laura Gutiérrez" class="{{ $input }}" />
                            </div>
                            <div>
                                <label for="email" class="{{ $label }}">Correo *</label>
                                <input id="email" type="email" name="email" required maxlength="100" autocomplete="email" inputmode="email" value="{{ old('email') }}" placeholder="laura@ejemplo.com" class="{{ $input }}" />
                            </div>
                            <div x-data="{ show: false }">
                                <label for="password" class="{{ $label }}">Contraseña *</label>
                                <div class="relative">
                                    <input id="password" x-bind:type="show ? 'text' : 'password'" name="password" required minlength="6" autocomplete="new-password" placeholder="Mínimo 6 caracteres" class="{{ $input }} pr-11" />
                                    <button type="button" @click="show = !show" class="absolute right-3 top-3 text-zinc-500 hover:text-white" x-bind:aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                                        <x-lucide-eye class="h-5 w-5" x-show="!show" />
                                        <x-lucide-eye-off class="h-5 w-5" x-show="show" x-cloak />
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm text-zinc-400">
                            ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="font-bold text-primary hover:underline">Inicia sesión</a> y registra tu negocio desde ahí.
                        </p>
                    </section>
                @endguest
            </div>

            {{-- Resumen y botón (a la derecha en computador) --}}
            <aside class="lg:sticky lg:top-32 lg:self-start">
                <div class="space-y-4 rounded-3xl border border-white/5 bg-surface p-6 shadow-xl">
                    <h3 class="text-base font-bold text-white">Así funciona</h3>
                    <ol class="space-y-3 text-sm text-zinc-300">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-primary">1</span> Llenas este formulario.</li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-primary">2</span> Revisamos los datos en menos de 24 horas.</li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand/10 text-xs font-black text-primary">3</span> Tu negocio aparece en el directorio y la gente te escribe.</li>
                    </ol>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="flex w-full items-center justify-center gap-2 rounded-full bg-brand px-6 py-3.5 text-sm font-extrabold text-white shadow-xl shadow-brand/25 transition-all hover:bg-brand-deep disabled:opacity-60"
                    >
                        <x-lucide-store class="h-4 w-4" />
                        <span x-text="submitting ? 'Registrando...' : 'Registrar mi negocio gratis'">Registrar mi negocio gratis</span>
                    </button>

                    <p class="text-center text-xs text-zinc-400">
                        No te pedimos documentos ni datos de tu cuenta bancaria.
                    </p>

                    <div class="rounded-2xl border border-white/5 bg-field p-4 text-xs leading-relaxed text-zinc-400">
                        <p class="mb-1 flex items-center gap-1.5 font-bold text-white"><x-lucide-badge-check class="h-4 w-4 text-gold-ink" /> ¿Quieres el sello de verificado?</p>
                        Es opcional y se paga una sola vez. Lo pides después desde tu panel enviando tu cédula.
                    </div>
                </div>
            </aside>
        </form>
    @endif
</div>
@endsection
