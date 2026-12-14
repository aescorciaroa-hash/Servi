@extends('layouts.admin')

@section('title', 'Ajustes del Sistema · Comercity')

@php
    $groups = [
        ['Destacar un negocio', 'lucide-star', 'tone-amber', ['price_featured_day', 'price_featured_week', 'price_featured_season']],
        ['Vitrina y sello', 'lucide-badge-check', 'tone-teal', ['price_promotion', 'price_seal']],
        ['Clasificados y empleo', 'lucide-briefcase', 'tone-violet', ['price_classified_feature', 'price_job']],
        ['Guía turística', 'lucide-ticket', 'tone-coral', ['price_referral']],
    ];
    // Cualquier precio nuevo que no esté en un grupo se muestra igual
    $grouped = collect($groups)->flatMap(fn ($g) => $g[3]);
    $others = collect(array_keys($prices))->diff($grouped)->values()->all();
    if ($others) {
        $groups[] = ['Otros precios', 'lucide-tag', 'tone-green', $others];
    }
@endphp

@section('content')
<form method="POST" action="{{ route('admin.ajustes.update') }}" class="space-y-6 font-sans pb-28"
      x-data="{ dirty: false, fmt(v) { return '$' + (Number(v) || 0).toLocaleString('es-CO') } }" @input="dirty = true">
    @csrf
    @method('PUT')

    <x-admin.page-header title="Ajustes del sistema" subtitle="Precios de lo que vende Comercity y los datos de contacto y de pago que ven los negocios." icon="lucide-settings" tone="tone-violet" eyebrow="Configuración" />

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @foreach ($groups as [$title, $icon, $tone, $keys])
                <x-admin.panel :title="$title" :icon="$icon" :tone="$tone">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($keys as $key)
                            @continue(! array_key_exists($key, $prices))
                            <label class="rounded-2xl border border-white/5 bg-raised p-4" x-data="{ value: @js((int) old("prices.$key", $prices[$key])) }">
                                <span class="block text-sm font-bold text-white">{{ $labels[$key] }}</span>
                                <div class="relative mt-3">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-black text-primary">$</span>
                                    <input type="number" name="prices[{{ $key }}]" min="0" step="500" x-model="value" class="admin-input !bg-surface !pl-7 !text-base !font-black" />
                                </div>
                                <span class="mt-1.5 block text-xs font-semibold text-gray-500">Se cobra: <b class="text-money" x-text="fmt(value)"></b></span>
                            </label>
                        @endforeach
                    </div>
                </x-admin.panel>
            @endforeach
        </div>

        <div class="space-y-6">
            <x-admin.panel title="Contacto de Comercity" icon="lucide-message-circle" tone="tone-teal">
                <label class="block"><span class="admin-label">WhatsApp</span>
                    <input name="whatsapp" value="{{ old('whatsapp', $whatsapp) }}" placeholder="300 123 4567" class="admin-input" /></label>
                <p class="mt-2 text-xs text-gray-500">Lo usan los negocios para pedir montaje de perfil, placas QR y patrocinios.</p>
            </x-admin.panel>

            <x-admin.panel title="Cuenta para recargas" icon="lucide-landmark" tone="tone-green">
                <div class="space-y-4">
                    <label class="block"><span class="admin-label">Número Nequi / Daviplata</span>
                        <input name="account_number" value="{{ old('account_number', $account['number']) }}" required class="admin-input" /></label>
                    <label class="block"><span class="admin-label">Titular de la cuenta</span>
                        <input name="account_holder" value="{{ old('account_holder', $account['holder']) }}" required class="admin-input" /></label>
                    <div class="tone-green rounded-2xl border border-primary/20 bg-brand/10 p-4 text-xs text-gray-400">
                        <p class="mb-1 flex items-center gap-1.5 font-bold text-primary"><x-lucide-info class="h-4 w-4" /> Así lo ven los negocios</p>
                        Envía tu recarga al <b class="text-white">{{ $account['number'] }}</b> a nombre de <b class="text-white">{{ $account['holder'] }}</b> y sube el comprobante.
                    </div>
                </div>
            </x-admin.panel>
        </div>
    </div>

    {{-- Barra fija para guardar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 lg:left-64">
        <div class="mx-4 mb-4 flex items-center justify-between gap-3 rounded-2xl border border-white/10 bg-surface/95 px-5 py-3 shadow-2xl backdrop-blur sm:mx-6 lg:mx-8">
            <p class="text-sm font-semibold" :class="dirty ? 'text-primary' : 'text-gray-500'">
                <span x-show="dirty">Tienes cambios sin guardar</span><span x-show="!dirty">Los cambios se aplican al instante en todo el sitio</span>
            </p>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand px-6 py-2.5 text-sm font-bold text-[#ffffff] shadow-lg shadow-brand/25">
                <x-lucide-save class="h-4 w-4" /> Guardar cambios
            </button>
        </div>
    </div>
</form>
@endsection
