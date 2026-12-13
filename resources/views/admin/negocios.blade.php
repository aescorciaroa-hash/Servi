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

    {{-- Pautas pagadas por Nequi/Daviplata: se publican solo cuando se verifica el comprobante --}}
    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Pautas por Verificar ({{ $pendingPromotions->count() }})</h2>
        <p class="text-sm text-slate-500 mb-6">Revisa que el comprobante de la transferencia ($10.000) haya llegado a la cuenta de Servi-Go antes de publicar.</p>
        @if ($pendingPromotions->isEmpty())
            <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-12 h-12 text-green-500 mx-auto mb-3" />
                <p class="text-slate-500 font-bold">No hay pagos de pautas por verificar.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($pendingPromotions as $promo)
                    <div class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200 flex flex-col sm:flex-row gap-5 sm:items-center">
                        @if ($promo->payment_voucher)
                            <a href="{{ $promo->payment_voucher }}" target="_blank" rel="noopener" class="shrink-0 block">
                                <img src="{{ $promo->payment_voucher }}" alt="Comprobante de pago" class="w-24 h-24 rounded-2xl object-cover border border-slate-200" />
                            </a>
                        @endif
                        <div class="flex-1 min-w-0">
                            <span class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-full bg-yellow-100 text-yellow-700">{{ ucfirst($promo->payment_method) }}</span>
                            <h3 class="font-extrabold text-slate-900 text-lg mt-2 truncate">{{ $promo->title }}</h3>
                            <p class="text-sm text-slate-500">{{ $promo->business?->name ?? $promo->display_name }} · ${{ number_format($promo->amount, 0, ',', '.') }} · {{ $promo->created_at->format('d/m/Y h:i a') }}</p>
                            <p class="text-xs font-mono text-slate-400 mt-1">{{ $promo->payment_reference }}</p>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.pautas.update', $promo) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="rejected" />
                                <button class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 font-bold text-sm hover:bg-red-50 transition-colors">Rechazar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.pautas.update', $promo) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="approved" />
                                <button class="px-4 py-2.5 rounded-xl bg-green-600 text-white font-bold text-sm hover:bg-green-700 transition-colors">Verificar y publicar</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
