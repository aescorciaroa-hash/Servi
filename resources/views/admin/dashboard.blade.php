@extends('layouts.admin')

@section('title', 'Panel de Administración · Servi-Go')

@section('content')
<div class="space-y-6 pb-12 font-sans" x-data="{ activeTab: @js($activeTab) }">
    {{-- Banner / Header --}}
    <div class="bg-surface rounded-[2rem] p-8 flex flex-col md:flex-row items-center justify-between shadow-2xl relative overflow-hidden border border-white/5">
        <div class="absolute top-0 right-0 w-64 h-64 bg-blue-500/10 rounded-full blur-3xl -mr-20 -mt-20"></div>

        <div class="flex items-center gap-6 relative z-10">
            <div class="w-16 h-16 rounded-full bg-field border-2 border-[#ffb020] flex items-center justify-center shrink-0 shadow-lg">
                <x-lucide-shield-check class="w-8 h-8 text-[#ffb020]" />
            </div>
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">Panel de Administración Servi-Go</h1>
                <p class="text-sm md:text-base text-gray-400 mt-1 font-medium">Validación de Prestadores • Moderación de Chats • Control de Comisiones</p>
            </div>
        </div>

        <div class="mt-6 md:mt-0 relative z-10">
            <span class="px-5 py-2.5 bg-[#ffb020] hover:bg-[#ffb020]/90 transition-colors cursor-pointer text-black font-extrabold text-sm rounded-full shadow-lg shadow-[#ffb020]/20">
                SuperAdmin Colombia
            </span>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-8">
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Verificaciones Pendientes</h3>
            <p class="text-4xl font-black text-[#ff6b00]">{{ $verifications->count() }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">En cola de revisión</p>
        </div>

        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Chats Moderados</h3>
            <p class="text-4xl font-black text-red-600">{{ $flaggedChats->count() }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">Riesgo fuera de app</p>
        </div>

        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Ventas Plataforma (GMV)</h3>
            <p class="text-4xl font-black text-black">${{ number_format($totalGMV, 0, ',', '.') }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">Total transaccionado</p>
        </div>

        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Comisiones Recaudadas</h3>
            <p class="text-4xl font-black text-[#00a859]">${{ number_format($totalCommissions, 0, ',', '.') }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">5% tarifa de servicio</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex overflow-x-auto space-x-8 border-b border-white/10 mt-10 no-scrollbar">
        <button
            @click="activeTab = 'kyc'"
            :class="activeTab === 'kyc' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-gray-300'"
            class="pb-4 text-sm font-bold transition-all border-b-2 flex items-center gap-2 whitespace-nowrap"
        >
            <x-lucide-shield-check class="w-4 h-4" />
            Aprobaciones de Proveedores ({{ $verifications->count() }})
        </button>
        <button
            @click="activeTab = 'audit'"
            :class="activeTab === 'audit' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-gray-300'"
            class="pb-4 text-sm font-bold transition-all border-b-2 flex items-center gap-2 whitespace-nowrap"
        >
            <x-lucide-shield class="w-4 h-4" />
            Moderación de Chats ({{ $flaggedChats->count() }})
        </button>
        <button
            @click="activeTab = 'finance'"
            :class="activeTab === 'finance' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-gray-300'"
            class="pb-4 text-sm font-bold transition-all border-b-2 flex items-center gap-2 whitespace-nowrap"
        >
            <x-lucide-trending-up class="w-4 h-4" />
            Métricas Globales
        </button>
    </div>

    {{-- Tab Contents --}}
    <div class="mt-6">

        {{-- Tab: KYC Aprobaciones --}}
        <div x-show="activeTab === 'kyc'" class="animate-in fade-in duration-300">
            <p class="text-gray-400 text-sm mb-6 font-medium">Revisa la documentación adjuntada (Cédula / RUT / RETIE / Invima) para otorgar el sello verde de verificación.</p>

            @if ($verifications->isEmpty())
                <div class="text-center py-16 bg-white/5 rounded-3xl border border-white/10">
                    <x-lucide-check-circle-2 class="w-16 h-16 text-gray-600 mx-auto mb-4" />
                    <p class="text-gray-400 font-bold text-lg">No hay verificaciones pendientes.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($verifications as $v)
                        <x-admin.verification-card :v="$v" />
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Tab: Auditoría --}}
        <div x-show="activeTab === 'audit'" x-cloak class="animate-in fade-in duration-300">
            <p class="text-gray-400 text-sm mb-6 font-medium">Revisa las conversaciones marcadas automáticamente por evasión de comisiones.</p>

            @if ($flaggedChats->isEmpty())
                <div class="text-center py-16 bg-white/5 rounded-3xl border border-white/10">
                    <x-lucide-check-circle-2 class="w-16 h-16 text-gray-600 mx-auto mb-4" />
                    <p class="text-gray-400 font-bold text-lg">No hay alertas de chat pendientes.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($flaggedChats as $chat)
                        <x-admin.flagged-chat-card :chat="$chat" />
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Tab: Finanzas --}}
        <div x-show="activeTab === 'finance'" x-cloak class="animate-in fade-in duration-300 bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-hidden">
            @include('admin.partials.deals-table')
        </div>

    </div>
</div>
@endsection
