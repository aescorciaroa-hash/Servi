{{-- Historial de tratos cerrados y comisiones --}}
<h3 class="text-xl font-extrabold text-slate-900 mb-6">Historial de Tratos y Comisiones</h3>
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-600">
        <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-y border-slate-200">
            <tr>
                <th class="px-5 py-4 font-black">ID Trato</th>
                <th class="px-5 py-4 font-black">Fecha</th>
                <th class="px-5 py-4 font-black">Comercio / Proveedor</th>
                <th class="px-5 py-4 font-black">Cliente</th>
                <th class="px-5 py-4 font-black text-right">GMV (Total)</th>
                <th class="px-5 py-4 font-black text-right">Comisión</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($deals as $deal)
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-5 font-mono text-xs font-bold text-slate-400">{{ $deal->code }}</td>
                    <td class="px-5 py-5 font-medium">{{ $deal->created_at->format('j/n/Y') }}</td>
                    <td class="px-5 py-5 font-extrabold text-slate-900">{{ $deal->provider_name }}</td>
                    <td class="px-5 py-5 font-medium">{{ $deal->consumer_name }}</td>
                    <td class="px-5 py-5 text-right font-bold text-slate-900">${{ number_format($deal->amount, 0, ',', '.') }}</td>
                    <td class="px-5 py-5 text-right font-black text-[#00a859]">${{ number_format($deal->commission_amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
