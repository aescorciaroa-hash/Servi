@extends('layouts.admin')

@section('title', 'Reportes y Finanzas · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <div class="bg-surface rounded-[2rem] p-8 shadow-2xl border border-white/5 relative overflow-hidden flex flex-col md:flex-row justify-between md:items-center">
        <div class="absolute top-0 left-0 w-64 h-64 bg-green-500/10 rounded-full blur-3xl -ml-20 -mt-20"></div>
        <div class="relative z-10 mb-6 md:mb-0">
            <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Reportes y Finanzas</h1>
            <p class="text-gray-400 font-medium">Transacciones, GMV y control de comisiones de la plataforma.</p>
        </div>
        <div class="relative z-10 flex gap-4">
            <div class="bg-white/10 px-6 py-3 rounded-2xl border border-white/10 text-center">
                <p class="text-gray-400 text-xs font-bold uppercase mb-1">GMV Total</p>
                <p class="text-2xl font-black text-white">${{ number_format($totalGMV, 0, ',', '.') }}</p>
            </div>
            <div class="bg-[#00a859]/20 px-6 py-3 rounded-2xl border border-[#00a859]/30 text-center">
                <p class="text-[#00a859] text-xs font-bold uppercase mb-1">Comisiones</p>
                <p class="text-2xl font-black text-[#00a859]">${{ number_format($totalCommissions, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-hidden">
        @include('admin.partials.deals-table')
    </div>
</div>
@endsection
