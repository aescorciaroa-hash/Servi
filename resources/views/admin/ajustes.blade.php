@extends('layouts.admin')

@section('title', 'Ajustes del Sistema · Servi-Go')

@php($field = 'w-full bg-white keep-colors border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#ff6b00] focus:border-transparent')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Ajustes del Sistema" subtitle="Precios de lo que vende Servi-Go y datos de contacto y de pago." glow="bg-blue-500/10" />

    <form method="POST" action="{{ route('admin.ajustes.update') }}" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2"><x-lucide-tag class="w-4 h-4 text-slate-500" /> Precios (en pesos)</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach ($prices as $key => $value)
                    <label class="block text-sm font-medium text-slate-600">
                        {{ $labels[$key] }}
                        <input type="number" name="prices[{{ $key }}]" min="0" step="500" value="{{ old("prices.$key", $value) }}" class="{{ $field }} mt-1" />
                    </label>
                @endforeach
            </div>
        </div>

        <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2"><x-lucide-message-circle class="w-4 h-4 text-slate-500" /> Contacto y cuenta para recargas</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <label class="block text-sm font-medium text-slate-600 sm:col-span-2">
                    WhatsApp de Servi-Go (montaje de perfil, placas QR y patrocinios)
                    <input name="whatsapp" value="{{ old('whatsapp', $whatsapp) }}" placeholder="300 123 4567" class="{{ $field }} mt-1" />
                </label>
                <label class="block text-sm font-medium text-slate-600">
                    Número Nequi / Daviplata para recargas
                    <input name="account_number" value="{{ old('account_number', $account['number']) }}" required class="{{ $field }} mt-1" />
                </label>
                <label class="block text-sm font-medium text-slate-600">
                    Titular de la cuenta
                    <input name="account_holder" value="{{ old('account_holder', $account['holder']) }}" required class="{{ $field }} mt-1" />
                </label>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="flex items-center gap-2 px-6 py-3 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white rounded-full font-bold shadow-lg shadow-[#ff6b00]/20 transition-all">
                <x-lucide-save class="w-4 h-4" /> Guardar cambios
            </button>
        </div>
    </form>
</div>
@endsection
