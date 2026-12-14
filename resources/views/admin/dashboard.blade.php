@extends('layouts.admin')

@section('title', 'Panel de Administración · Comercity')

@php($money = fn ($value) => '$'.number_format($value, 0, ',', '.'))

@section('content')
<div class="space-y-6 pb-12 font-sans">
    <x-admin.page-header title="Panel de Administración Comercity" subtitle="Ingresos sin comisiones: visibilidad pagada con saldo, patrocinios y reservas referidas." glow="bg-blue-500/10">
        <span class="px-5 py-2.5 bg-gold text-white font-extrabold text-sm rounded-full shadow-lg shadow-gold/20">{{ now()->translatedFormat('F Y') }}</span>
    </x-admin.page-header>

    {{-- KPI del mes --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Ventas de visibilidad</h3>
            <p class="text-3xl font-black text-[#00a859]">{{ $money($monthRevenue) }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">Destacados, pautas, sellos y empleos</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Patrocinios vigentes</h3>
            <p class="text-3xl font-black text-black">{{ $money($monthSponsors) }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">Valor mensual de contratos</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Contactos generados</h3>
            <p class="text-3xl font-black text-primary">{{ number_format($monthContacts, 0, ',', '.') }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">WhatsApp, llamadas y rutas este mes</p>
        </div>
        <div class="bg-white keep-colors rounded-3xl p-6 shadow-xl">
            <h3 class="text-gray-400 font-bold text-xs uppercase tracking-wider mb-2">Reservas referidas</h3>
            <p class="text-3xl font-black text-purple-600">{{ $monthReferrals }}</p>
            <p class="text-sm text-gray-400 font-medium mt-2">Desde la guía turística</p>
        </div>
    </div>

    {{-- Pendientes --}}
    <div class="grid lg:grid-cols-3 gap-4">
        <a href="{{ route('admin.negocios') }}" class="tone-amber bg-surface border border-white/5 rounded-3xl p-6 hover:border-primary/40 transition-colors">
            <x-lucide-store class="w-6 h-6 text-primary mb-3" />
            <p class="text-3xl font-black text-white">{{ $publishedCount }}</p>
            <p class="text-sm font-bold text-gray-400">Negocios en el directorio · {{ $newThisWeek }} nuevos esta semana</p>
        </a>
        <a href="{{ route('admin.negocios') }}#sellos" class="bg-surface border border-white/5 rounded-3xl p-6 hover:border-gold/40 transition-colors">
            <x-lucide-badge-check class="w-6 h-6 text-gold-ink mb-3" />
            <p class="text-3xl font-black text-white">{{ $seals->count() }}</p>
            <p class="text-sm font-bold text-gray-400">Sellos por revisar (ya pagados)</p>
        </a>
        <a href="{{ route('admin.recargas') }}" class="bg-surface border border-white/5 rounded-3xl p-6 hover:border-emerald-400/40 transition-colors">
            <x-lucide-wallet class="w-6 h-6 text-emerald-400 mb-3" />
            <p class="text-3xl font-black text-white">{{ $pendingRecharges->count() }}</p>
            <p class="text-sm font-bold text-gray-400">Recargas por verificar · {{ $money($pendingRecharges->sum('amount')) }}</p>
        </a>
    </div>

    {{-- Últimas ventas de visibilidad --}}
    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-4">Últimos ingresos</h2>
        @forelse ($latestCharges as $charge)
            <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 truncate">{{ $charge->description }}</p>
                    <p class="text-xs text-slate-400">{{ $charge->conceptLabel() }} · {{ $charge->user?->name }} · {{ $charge->created_at->format('d/m/Y h:i a') }}</p>
                </div>
                <span class="text-sm font-black text-[#00a859] shrink-0">{{ $money($charge->amount) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-400 py-6 text-center">Aún no hay ventas de visibilidad.</p>
        @endforelse
    </div>
</div>
@endsection
