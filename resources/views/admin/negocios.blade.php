@extends('layouts.admin')

@section('title', 'Gestión de Negocios · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <div class="bg-surface rounded-[2rem] p-8 shadow-2xl border border-white/5 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-[#ff6b00]/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
        <div class="relative z-10">
            <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Gestión de Negocios</h1>
            <p class="text-gray-400 font-medium">Verificación de documentos, aprobaciones y control de proveedores.</p>
        </div>
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-6">Aprobaciones Pendientes ({{ $verifications->count() }})</h2>
        @if ($verifications->isEmpty())
            <div class="text-center py-16 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-16 h-16 text-green-500 mx-auto mb-4" />
                <p class="text-slate-500 font-bold text-lg">No hay verificaciones pendientes.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($verifications as $v)
                    <x-admin.verification-card
                        :v="$v"
                        approve-label="Aprobar"
                        badge-class="bg-yellow-100 text-yellow-700"
                        card-class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200"
                        :show-notes="false"
                    />
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
