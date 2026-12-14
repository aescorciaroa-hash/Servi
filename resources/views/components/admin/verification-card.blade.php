{{-- Solicitud (registro del negocio o sello verificado) con botones de aprobar / rechazar --}}
@props(['v', 'approveLabel' => 'Aprobar', 'badgeClass' => 'bg-slate-200 text-slate-500', 'cardClass' => 'bg-white keep-colors rounded-[2rem] p-5 shadow-lg', 'showNotes' => true, 'action' => null, 'approveValue' => 'approved', 'badge' => 'Pendiente'])
@php($action = $action ?: route('admin.negocios.update', $v))

<div class="{{ $cardClass }} flex flex-col lg:flex-row gap-6 justify-between items-start lg:items-center">

    <div class="flex gap-4">
        {{-- Document Icon Container --}}
        <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center shrink-0 border border-slate-200">
            <x-lucide-file-text class="w-6 h-6 text-slate-500" />
        </div>

        {{-- Info --}}
        <div>
            <div class="flex items-center gap-3 mb-1">
                <h4 class="font-extrabold text-lg text-slate-900">{{ $v->name }}</h4>
                <span class="px-2 py-0.5 {{ $badgeClass }} text-[10px] rounded uppercase font-black tracking-widest">{{ $badge }}</span>
            </div>
            <p class="text-sm text-slate-500 font-medium mb-1">
                Solicitante: <span class="text-slate-700">{{ $v->owner_name ?? $v->user?->name ?? 'Propietario' }}</span> • {{ $v->location ?? 'Yaguará' }} ({{ $v->category_label ?? $v->category?->label ?? 'General' }})
            </p>
            <p class="text-sm text-slate-500 font-bold mb-1">
                WhatsApp: {{ $v->phone ?: 'Sin número' }} • {{ $v->address ?: 'Sin dirección' }}
            </p>
            @if ($v->document_number || $v->nit)
                <p class="text-sm text-slate-500 font-bold mb-1">
                    Doc: {{ $v->document_type ?? 'Cédula / NIT' }} (#{{ $v->document_number ?? $v->nit }})
                </p>
            @endif
            @if ($showNotes)
                <p class="text-xs text-slate-400 font-medium italic">
                    Nota auditoría: "{{ $v->admin_notes ?: 'Pendiente de revisión.' }}"
                </p>
            @endif
            @if ($v->id_front_url || $v->rut_doc_url)
                <p class="text-xs font-bold mt-1 space-x-3">
                    @if ($v->id_front_url)
                        <a href="{{ $v->id_front_url }}" target="_blank" class="text-primary hover:underline">Ver Cédula</a>
                    @endif
                    @if ($v->rut_doc_url)
                        <a href="{{ $v->rut_doc_url }}" target="_blank" class="text-primary hover:underline">Ver RUT</a>
                    @endif
                </p>
            @endif
        </div>
    </div>

    {{-- Buttons --}}
    <div class="flex gap-3 w-full lg:w-auto mt-2 lg:mt-0 pt-4 lg:pt-0 border-t border-slate-100 lg:border-0 pl-0 lg:pl-4">
        <form method="POST" action="{{ $action }}" class="contents">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="{{ $approveValue }}">
            <button
                type="submit"
                class="flex-1 lg:flex-none px-6 py-3 bg-[#00a859] hover:bg-[#00a859]/90 text-white rounded-full text-sm font-bold shadow-lg shadow-[#00a859]/20 transition-all flex items-center justify-center gap-2"
            >
                <x-lucide-check-circle-2 class="w-4 h-4" /> {{ $approveLabel }}
            </button>
        </form>
        <form method="POST" action="{{ $action }}" class="contents">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="rejected">
            <input type="hidden" name="notes" value="Rechazado manualmente">
            <button
                type="submit"
                class="flex-1 lg:flex-none px-6 py-3 bg-white keep-colors border-2 border-red-500 hover:bg-red-50 text-red-500 rounded-full text-sm font-bold transition-all flex items-center justify-center gap-2"
            >
                <x-lucide-x-circle class="w-4 h-4" /> Rechazar
            </button>
        </form>
    </div>

</div>
