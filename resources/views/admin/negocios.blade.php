@extends('layouts.admin')

@section('title', 'Negocios y sellos · Servi-Go')

@section('content')
<div class="space-y-6 font-sans pb-12">
    <x-admin.page-header title="Negocios y sellos" subtitle="Aprobar un registro es gratis; el sello verificado se paga con saldo y se otorga al revisar los documentos." />

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Registros por aprobar ({{ $verifications->count() }})</h2>
        <p class="text-sm text-slate-500 mb-6">Al aprobarlos aparecen en el directorio.</p>
        @if ($verifications->isEmpty())
            <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-12 h-12 text-green-500 mx-auto mb-3" />
                <p class="text-slate-500 font-bold">No hay registros pendientes.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($verifications as $v)
                    <x-admin.verification-card :v="$v" badge-class="bg-yellow-100 text-yellow-700" card-class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200" :show-notes="false" />
                @endforeach
            </div>
        @endif
    </div>

    <div id="sellos" class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl scroll-mt-28">
        <h2 class="text-xl font-extrabold text-slate-900 mb-1">Sellos por revisar ({{ $seals->count() }})</h2>
        <p class="text-sm text-slate-500 mb-6">Ya pagados. Revisa la cédula y el RUT; si rechazas, el valor vuelve al saldo del negocio.</p>
        @if ($seals->isEmpty())
            <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-100">
                <x-lucide-check-circle-2 class="w-12 h-12 text-green-500 mx-auto mb-3" />
                <p class="text-slate-500 font-bold">No hay sellos por revisar.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($seals as $v)
                    <x-admin.verification-card :v="$v" :action="route('admin.sellos.update', $v)" approve-value="granted" approve-label="Otorgar sello" badge="Sello pagado" badge-class="bg-amber-100 text-amber-700" card-class="bg-white keep-colors rounded-3xl p-5 shadow-sm border border-slate-200" :show-notes="false" />
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white keep-colors rounded-[2rem] p-6 shadow-xl overflow-x-auto">
        <h2 class="text-xl font-extrabold text-slate-900 mb-4">Negocios en el directorio ({{ $approved->count() }})</h2>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wider text-slate-400 border-b border-slate-100">
                    <th class="py-2 pr-4">Negocio</th><th class="py-2 pr-4">Categoría</th><th class="py-2 pr-4">Sello</th><th class="py-2">Destacado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($approved as $business)
                    <tr class="border-b border-slate-50">
                        <td class="py-2.5 pr-4 font-bold text-slate-800"><a href="{{ route('provider.show', $business) }}" target="_blank" class="hover:text-[#ff6b00]">{{ $business->name }}</a></td>
                        <td class="py-2.5 pr-4 text-slate-500">{{ $business->category_label ?? $business->category?->label }}</td>
                        <td class="py-2.5 pr-4">{!! $business->verified ? '<span class="text-green-600 font-bold">Verificado</span>' : '<span class="text-slate-400">—</span>' !!}</td>
                        <td class="py-2.5">{!! $business->isFeatured() ? '<span class="text-[#ff6b00] font-bold">Hasta '.e($business->featured_until->format('d/m h:i a')).'</span>' : '<span class="text-slate-400">—</span>' !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
