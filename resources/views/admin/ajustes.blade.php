@extends('layouts.admin')

@section('title', 'Ajustes del Sistema · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <div class="bg-surface rounded-[2rem] p-8 shadow-2xl border border-white/5 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10">
            <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Ajustes del Sistema</h1>
            <p class="text-gray-400 font-medium">Configuración general de la plataforma y reglas de negocio.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.ajustes.update') }}" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl max-w-3xl">
        @csrf
        @method('PUT')

        <h2 class="text-xl font-extrabold text-slate-900 mb-6 flex items-center gap-2">
            <x-lucide-settings class="w-5 h-5 text-[#ff6b00]" /> Configuración General
        </h2>

        <div class="space-y-6">
            <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <x-lucide-shield class="w-4 h-4 text-slate-500" /> Tarifas de Comisión
                </h3>
                <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-slate-600 mb-1">Porcentaje de comisión base (%)</label>
                        <input
                            type="number"
                            name="commission"
                            step="0.1"
                            value="{{ old('commission', $commission) }}"
                            class="w-full bg-white keep-colors border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#ff6b00] focus:border-transparent transition-all"
                        />
                        @error('commission')
                            <p class="text-xs text-red-500 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="text-xs text-slate-500 flex-1">
                        Este porcentaje se aplicará automáticamente a todos los tratos confirmados en la plataforma.
                    </p>
                </div>
            </div>

            <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <x-lucide-bell class="w-4 h-4 text-slate-500" /> Alertas del Sistema
                </h3>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium text-slate-700">Notificaciones de Moderación</p>
                        <p class="text-xs text-slate-500 mt-1">Recibir alertas en tiempo real sobre intentos de evasión.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="notifications" value="0">
                        <input
                            type="checkbox"
                            name="notifications"
                            value="1"
                            class="sr-only peer"
                            @checked($notifications)
                        />
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#00a859]"></div>
                    </label>
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="flex items-center gap-2 px-6 py-3 bg-[#ff6b00] hover:bg-[#ff6b00]/90 text-white rounded-full font-bold shadow-lg shadow-[#ff6b00]/20 transition-all">
                    <x-lucide-save class="w-4 h-4" /> Guardar Cambios
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
